<?php

namespace app\admin\controller\dy;

use Throwable;
use think\facade\Db;
use app\admin\model\dy\Drama as DramaModel;
use app\common\controller\Backend;
use app\common\library\DramaShard;

/**
 * 短剧管理（短剧数据按 5000 部/表分表）
 */
class Drama extends Backend
{
    /**
     * @var object
     * @phpstan-var DramaModel
     */
    protected object $model;

    protected string|array $quickSearchField = ['title', 'subtitle'];

    protected string|array $defaultSortField = 'id';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new DramaModel();
    }

    /**
     * 列表（跨分表查询，附加分类名称）
     * @throws Throwable
     */
    public function index(): void
    {
        $limit  = max(1, min(1000, (int)$this->request->get('limit', 10)));
        $page   = max(1, (int)$this->request->get('page', 1));
        $offset = ($page - 1) * $limit;

        [$where, $order] = $this->buildQuery();

        $rows  = DramaShard::select(
            $where,
            $order,
            $offset,
            $limit,
            'd.*, c.name AS category_name',
            'LEFT JOIN `dj_category` c ON c.id = d.category_id'
        );
        $total = DramaShard::count($where);

        $this->success('', [
            'list'   => $rows,
            'total'  => $total,
            'remark' => get_route_remark(),
        ]);
    }

    /**
     * 解析列表筛选与排序
     * @return array{0: array<string, mixed>, 1: string}
     */
    protected function buildQuery(): array
    {
        $where = [];
        $kw    = trim((string)$this->request->get('quickSearch', ''));
        if ($kw !== '') {
            $where['kw'] = $kw;
        }
        if ($this->request->has('category_id')) {
            $cid = (int)$this->request->get('category_id');
            if ($cid > 0) {
                $where['category_id'] = $cid;
            }
        }
        if ($this->request->has('is_vip')) {
            $where['is_vip'] = (int)$this->request->get('is_vip');
        }
        if ($this->request->has('status')) {
            $where['status'] = (int)$this->request->get('status');
        }

        // search 参数：[{field, operator, val}]
        $search = $this->request->get('search', '');
        if (is_string($search) && $search !== '') {
            $search = json_decode($search, true) ?: [];
        }
        foreach ((array)$search as $item) {
            $field = (string)($item['field'] ?? '');
            $val   = $item['val'] ?? '';
            if ($field === 'title' && $val !== '') {
                $where['kw'] = (string)$val;
            } elseif ($field === 'category_id' && $val !== '') {
                $where['category_id'] = (int)$val;
            } elseif ($field === 'is_vip' && $val !== '') {
                $where['is_vip'] = (int)$val;
            } elseif ($field === 'status' && $val !== '') {
                $where['status'] = (int)$val;
            }
        }

        // 排序白名单
        $order = 'd.id DESC';
        $raw   = (string)$this->request->get('order', '');
        if ($raw !== '') {
            [$field, $dir] = explode(',', $raw, 2) + [1 => 'desc'];
            $field = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$field);
            $allow = ['id', 'sort', 'views', 'total_ep', 'is_vip', 'status', 'updated_at', 'created_at'];
            if (in_array($field, $allow, true)) {
                $order = 'd.' . $field . ' ' . (strtolower((string)$dir) === 'asc' ? 'ASC' : 'DESC') . ', d.id DESC';
            }
        }

        return [$where, $order];
    }

    /**
     * 添加剧集（苹果CMS 式：剧集表单里一次性维护全部分集）
     * @throws Throwable
     */
    public function add(): void
    {
        if (!$this->request->isPost()) {
            $this->error(__('Parameter error'));
        }

        $data = $this->request->post();
        $eps  = $this->parsePlaylist((string)($data['playlist'] ?? ''));
        unset($data['playlist'], $data['id']);
        if (!$data) {
            $this->error(__('Parameter %s can not be empty', ['']));
        }

        Db::startTrans();
        try {
            $id = DramaShard::insert($data);
            $this->syncEpisodes($id, $eps);
            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }

        $this->success(__('Added successfully'));
    }

    /**
     * 编辑剧集（同时保存分集列表）
     * @throws Throwable
     */
    public function edit(): void
    {
        $id  = (int)$this->request->param('id');
        $row = DramaShard::find($id);
        if (!$row) {
            $this->error(__('Record not found'));
        }

        if (!$this->request->isPost()) {
            $this->success('', ['row' => $row]);
        }

        $data        = $this->request->post();
        $hasPlaylist = array_key_exists('playlist', $data);
        $eps         = $this->parsePlaylist((string)($data['playlist'] ?? ''));
        unset($data['playlist'], $data['id']);

        Db::startTrans();
        try {
            DramaShard::update($id, $data);
            if ($hasPlaylist) {
                $this->syncEpisodes($id, $eps);
            } else {
                // 没带分集文本（例如回填未完成就保存）时只刷新时间，不动已存在分集
                DramaShard::update($id, ['updated_at' => time()]);
            }
            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }

        $this->success(__('Update successful'));
    }

    /**
     * 批量删除（跨分表）
     * @throws Throwable
     */
    public function del(): void
    {
        $ids = $this->request->post('ids/a');
        $ids = array_values(array_filter(array_map('intval', (array)$ids)));
        if (!$ids) {
            $this->error(__('Parameter error'));
        }

        Db::startTrans();
        try {
            foreach ($ids as $id) {
                DramaShard::delete($id);
                Db::table('dj_episode')->where('drama_id', $id)->delete();
                Db::table('dj_favorite')->where('drama_id', $id)->delete();
                Db::table('dj_follow')->where('drama_id', $id)->delete();
                Db::table('dj_history')->where('drama_id', $id)->delete();
            }
            Db::commit();
        } catch (Throwable $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }

        $this->success(__('Delete successful'));
    }

    /**
     * 读取某部剧的分集播放地址（编辑表单回填用）
     */
    public function episodes(): void
    {
        $id   = (int)$this->request->param('id');
        $rows = Db::table('dj_episode')
            ->where('drama_id', $id)
            ->order('ep_no', 'asc')
            ->field('ep_no,title,play_url')
            ->select()
            ->toArray();

        $this->success('', [
            'playlist' => implode("\n", array_column($rows, 'play_url')),
            'count'    => count($rows),
        ]);
    }

    /**
     * 解析分集文本：每行一个播放地址，支持「标题|地址」
     */
    private function parsePlaylist(string $raw): array
    {
        $eps = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_contains($line, '|')) {
                [$title, $url] = explode('|', $line, 2);
                $eps[] = ['title' => trim($title), 'url' => trim($url)];
            } else {
                $eps[] = ['title' => '', 'url' => $line];
            }
        }
        return $eps;
    }

    /**
     * 用分集文本全量重建该剧分集（按顺序编号，前 free_ep 集自动免费）
     */
    private function syncEpisodes(int $dramaId, array $eps): void
    {
        $row  = DramaShard::find($dramaId, 'd.id,d.free_ep');
        $free = $row ? (int)$row['free_ep'] : 0;

        Db::table('dj_episode')->where('drama_id', $dramaId)->delete();

        $rows = [];
        foreach ($eps as $i => $ep) {
            $no    = $i + 1;
            $rows[] = [
                'drama_id' => $dramaId,
                'ep_no'    => $no,
                'title'    => $ep['title'] !== '' ? mb_substr($ep['title'], 0, 50) : '第' . $no . '集',
                'play_url' => $ep['url'],
                'is_free'  => $no <= $free ? 1 : 0,
            ];
        }
        if ($rows) {
            Db::table('dj_episode')->insertAll($rows);
        }

        DramaShard::update($dramaId, [
            'total_ep'   => count($rows),
            'updated_at' => time(),
        ]);
    }

    /**
     * 封面上传：按「系统配置 → 上传配置」里的 FTP 开关决定走 FTP 还是本地，
     * 目录统一按 YYYY/MM 存放
     */
    public function uploadCover(): void
    {
        $file = $this->request->file('file');
        if (!$file) {
            $this->error('未收到上传文件');
        }

        $ext = strtolower((string)$file->extension());
        $allow = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allow, true)) {
            $this->error('仅支持图片格式：jpg / png / gif / webp');
        }
        $size = (int)$file->getSize();
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            $this->error('图片大小需在 5MB 以内');
        }
        $tmp  = $file->getPathname();
        $mime = function_exists('mime_content_type') ? (string)@mime_content_type($tmp) : '';
        if ($mime !== '' && !str_starts_with($mime, 'image/')) {
            $this->error('不是有效的图片文件');
        }

        $sub  = date('Y') . '/' . date('m');
        $name = bin2hex(random_bytes(12)) . '.' . $ext;

        // 上传方式由系统配置决定：开启 FTP 则走远程，否则存本地
        if ((bool)get_sys_config('upload_ftp_enabled')) {
            [$ok, $ret] = $this->saveCoverFtp($tmp, $sub . '/' . $name);
            if (!$ok) {
                $this->error('FTP 上传失败：' . $ret);
            }
            $this->success('上传成功', ['path' => $ret]);
        }

        // 图片存到前台站点 public 目录（nginx 的 DOCUMENT_ROOT），这样前台 /uploads/... 能直接访问
        $publicRoot = rtrim((string)$this->request->server('DOCUMENT_ROOT'), '/\\');
        if ($publicRoot === '' || !is_dir($publicRoot)) {
            $publicRoot = dirname(app()->getRootPath()) . DIRECTORY_SEPARATOR . 'public';
        }
        $dir = $publicRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sub);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            $this->error('上传目录创建失败');
        }
        $dest = $dir . DIRECTORY_SEPARATOR . $name;
        if (!move_uploaded_file($tmp, $dest) && !copy($tmp, $dest)) {
            $this->error('文件保存失败');
        }
        @chmod($dest, 0644);

        $this->success('上传成功', ['path' => '/uploads/' . $sub . '/' . $name]);
    }

    /**
     * 上传图片到 FTP：配置优先取「系统配置 → 上传配置」，缺失时回退 .env 的 [FTP] 段
     * @return array{0: bool, 1: string} [是否成功, 访问地址或错误信息]
     */
    private function saveCoverFtp(string $localFile, string $remoteRel): array
    {
        $host = (string)(get_sys_config('upload_ftp_host') ?: env('ftp.host', ''));
        $port = (int)(get_sys_config('upload_ftp_port') ?: env('ftp.port', 21));
        $user = (string)(get_sys_config('upload_ftp_user') ?: env('ftp.user', ''));
        $pass = (string)(get_sys_config('upload_ftp_pass') ?: env('ftp.pass', ''));
        if ($host === '' || $user === '') {
            return [false, '未配置 FTP，请到「系统配置 → 上传配置」填写 FTP 地址 / 用户名 / 密码'];
        }

        $conn = @ftp_connect($host, $port, 10);
        if (!$conn) {
            return [false, '无法连接 FTP 服务器 ' . $host];
        }
        if (!@ftp_login($conn, $user, $pass)) {
            @ftp_close($conn);
            return [false, 'FTP 登录失败，请检查账号密码'];
        }
        @ftp_pasv($conn, true);

        $base   = trim((string)(get_sys_config('upload_ftp_root') ?: env('ftp.root', '/uploads')), '/');
        $remote = ($base === '' ? '' : $base . '/') . $remoteRel;
        $dir    = dirname($remote);
        $cur    = '';
        foreach (explode('/', trim($dir, '/')) as $seg) {
            if ($seg === '') {
                continue;
            }
            $cur .= ($cur === '' ? '' : '/') . $seg;
            @ftp_mkdir($conn, $cur);
        }
        if (!@ftp_put($conn, $remote, $localFile, FTP_BINARY)) {
            @ftp_close($conn);
            return [false, '写入 FTP 目录失败（' . $remote . '）'];
        }
        @ftp_close($conn);

        $url = rtrim((string)(get_sys_config('upload_ftp_url') ?: env('ftp.url', '')), '/');
        if ($url === '') {
            return [false, 'FTP 已上传，但未配置「访问前缀」，无法生成图片地址'];
        }
        return [true, $url . '/' . $remoteRel];
    }

    /**
     * 远程下拉（id + 标题）
     */
    public function select(): void
    {
        $list = DramaShard::select([], 'd.id DESC', 0, 500, 'd.id,d.title');
        $this->success('', ['list' => $list]);
    }
}
