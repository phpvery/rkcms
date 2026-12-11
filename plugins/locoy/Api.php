<?php

namespace plugins\locoy;

use app\common\service\DramaShard;
use think\facade\Db;

/**
 * 火车头采集入库接口（插件：locoy）
 *
 * 地址：POST /api/locoy（表单或 JSON 均可）
 * 鉴权：参数 token 或请求头 X-Token，密钥在后台「系统配置 → 采集配置」里设置
 *
 * 参数（除 title/token 外都可选）：
 *   title        短剧标题，去重键（同名视为同一部剧）
 *   category_id  分类 ID
 *   category     分类名称（找不到时用「采集配置」里的默认分类）
 *   cover        封面地址（http(s) 地址原样保存）
 *   subtitle     一句话简介
 *   intro        剧情简介
 *   is_vip       0/1 是否会员专享
 *   free_ep      免费集数
 *   status       1 上架 / 0 下架
 *   episodes     JSON 数组 [{"title":"第1集","url":"https://..."}]
 *   playlist     多行文本，每行「标题|播放地址」或「播放地址」
 *   update       1=已存在时更新内容（默认），0=已存在时跳过
 */
class Api
{
    /** 入库接口 */
    public function index()
    {
        $request = request();

        $token = trim((string) ba_config('collect_token', (string) env('COLLECT_TOKEN', '')));
        if ($token === '') {
            return $this->fail('未配置采集 Token：后台 → 系统配置 → 采集配置', 500);
        }
        $given = trim((string) ($request->header('x-token') ?: $request->param('token', '')));
        if ($given === '' || !hash_equals($token, $given)) {
            return $this->fail('Token 不正确', 401);
        }
        if ((int) ba_config('collect_enable', 1) !== 1) {
            return $this->fail('采集开关已关闭', 503);
        }
        if ($request->isGet()) {
            return json(['code' => 1, 'msg' => 'locoy receiver ok', 'data' => ['version' => '1.0.0']]);
        }
        if (!$request->isPost()) {
            return $this->fail('只支持 POST', 405);
        }
        if (hit('locoy:' . $request->ip(), 600, 60)) {
            return $this->fail('请求过于频繁，请稍后再试', 429);
        }

        $p     = $request->param();
        $title = trim((string) ($p['title'] ?? $p['name'] ?? ''));
        if ($title === '') {
            return $this->fail('缺少参数 title（短剧标题）');
        }
        $title = $this->cut($title, 100);

        $categoryId = $this->resolveCategory($p);
        if ($categoryId <= 0) {
            return $this->fail('分类不存在：请先在后台创建分类，或设置「采集配置 → 默认分类 ID」');
        }

        $cover = trim((string) ($p['cover'] ?? $p['pic'] ?? $p['cover_url'] ?? $p['thumb'] ?? ''));
        if ($cover !== '' && str_starts_with($cover, '//')) {
            $cover = 'https:' . $cover;
        }

        $intro    = $this->cut(trim((string) ($p['intro'] ?? $p['content'] ?? $p['description'] ?? '')), 1000);
        $subtitle = $this->cut(trim((string) ($p['subtitle'] ?? $p['sub'] ?? '')), 200);
        $isVip    = (int) ($p['is_vip'] ?? $p['vip'] ?? 0) === 1 ? 1 : 0;
        $freeEp   = max(0, (int) ($p['free_ep'] ?? 0));
        $status   = $this->normalizeStatus($p['status'] ?? 1);

        $items = $this->parseEpisodes($p);

        $now    = time();
        $drama  = $this->findByTitle($title);
        $update = (string) ($p['update'] ?? '1') !== '0';

        $data = [
            'category_id' => $categoryId,
            'title'       => $title,
            'subtitle'    => $subtitle,
            'cover'       => $cover,
            'intro'       => $intro,
            'is_vip'      => $isVip,
            'free_ep'     => $freeEp,
            'status'      => $status,
            'updated_at'  => $now,
        ];

        if ($drama && !$update) {
            return json([
                'code' => 1,
                'msg'  => '已存在，按 update=0 跳过',
                'data' => ['drama_id' => (int) $drama['id'], 'title' => $title, 'episodes' => 0, 'skipped' => true],
            ]);
        }

        if ($drama) {
            if ($items) {
                $data['total_ep'] = count($items);
            }
            DramaShard::update((int) $drama['id'], $data);
            $id      = (int) $drama['id'];
            $created = false;
        } else {
            $data['total_ep'] = count($items);
            $data['views']    = 0;
            $data['sort']     = 0;
            $data['created_at'] = $now;
            $id      = DramaShard::insert($data);
            $created = true;
        }

        if ($items) {
            $this->syncEpisodes($id, $items, $freeEp, $isVip);
            if (!$drama) {
                DramaShard::update($id, ['total_ep' => count($items)]);
            }
        }

        $this->log($request->ip(), $title, $id, count($items), $created ? 'create' : 'update');

        return json([
            'code' => 1,
            'msg'  => $created ? '入库成功（新建）' : '入库成功（更新）',
            'data' => [
                'drama_id' => $id,
                'title'    => $title,
                'episodes' => count($items),
                'created'  => $created,
                'url'      => duanju_url('/drama/' . $id),
            ],
        ]);
    }

    /** 按标题查重（跨分表精确匹配） */
    protected function findByTitle(string $title): ?array
    {
        $rows = DramaShard::select(['kw' => $title], 'd.id DESC', 0, 20, 'd.*');
        foreach ($rows as $row) {
            if ((string) $row['title'] === $title) {
                return $row;
            }
        }
        return null;
    }

    /** 分类：category_id > category 名称 > 默认分类 > 第一个分类 */
    protected function resolveCategory(array $p): int
    {
        $id = (int) ($p['category_id'] ?? $p['cid'] ?? 0);
        if ($id <= 0) {
            $name = trim((string) ($p['category'] ?? $p['cat_name'] ?? $p['type'] ?? ''));
            if ($name !== '') {
                $id = (int) Db::name('category')->where('name', $name)->value('id');
            }
        }
        if ($id <= 0) {
            $id = (int) ba_config('collect_default_cat', 0);
        }
        if ($id <= 0) {
            $id = (int) Db::name('category')->order('sort', 'desc')->value('id');
        }
        if ($id <= 0 || Db::name('category')->where('id', $id)->count() === 0) {
            return 0;
        }
        return $id;
    }

    /** 解析分集：episodes 数组/JSON 字符串，或 playlist 多行文本 */
    protected function parseEpisodes(array $p): array
    {
        $items = [];
        $raw   = $p['episodes'] ?? null;

        if (is_string($raw) && preg_match('/^\s*\[/', $raw)) {
            $raw = json_decode($raw, true) ?: [];
        }

        if (is_array($raw)) {
            foreach ($raw as $it) {
                if (is_array($it)) {
                    $t   = trim((string) ($it['title'] ?? $it['name'] ?? ''));
                    $url = trim((string) ($it['url'] ?? $it['play_url'] ?? $it['src'] ?? ''));
                } else {
                    [$t, $url] = $this->splitLine(trim((string) $it));
                }
                $url = $this->safeUrl($url);
                if ($url !== '') {
                    $items[] = ['title' => $this->cut($t, 100), 'url' => $url];
                }
            }
        } else {
            $text = (string) ($p['playlist'] ?? $p['episode_urls'] ?? $p['urls'] ?? '');
            foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                [$t, $url] = $this->splitLine($line);
                $url       = $this->safeUrl($url);
                if ($url !== '') {
                    $items[] = ['title' => $this->cut($t, 100), 'url' => $url];
                }
            }
        }

        return array_slice($items, 0, 1000);
    }

    /** 「第1集|https://...」或「第1集\thttps://...」或单 URL */
    protected function splitLine(string $line): array
    {
        foreach (["\t", '|', '#'] as $sep) {
            if (str_contains($line, $sep)) {
                $parts = explode($sep, $line, 2);
                return [trim($parts[0]), trim($parts[1])];
            }
        }
        return ['', $line];
    }

    /** 播放地址：留 http(s)/// 开头的，相对路径补站点 */
    protected function safeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (str_starts_with($url, '//')) {
            return 'https:' . $url;
        }
        if (!preg_match('#^(https?://|/)#i', $url)) {
            return '';
        }
        return $url;
    }

    /** 重建分集（ep_no 从 1 开始，会员剧前 free_ep 集免费） */
    protected function syncEpisodes(int $dramaId, array $items, int $freeEp, int $isVip): void
    {
        Db::name('episode')->where('drama_id', $dramaId)->delete();

        $rows = [];
        foreach ($items as $i => $it) {
            $no      = $i + 1;
            $rows[]  = [
                'drama_id' => $dramaId,
                'ep_no'    => $no,
                'title'    => $it['title'] !== '' ? $it['title'] : '第' . $no . '集',
                'play_url' => $it['url'],
                'is_free'  => $isVip ? ($no <= $freeEp ? 1 : 0) : 1,
                'views'    => 0,
            ];
        }
        Db::name('episode')->insertAll($rows);
    }

    protected function normalizeStatus(mixed $status): int
    {
        if (is_string($status)) {
            $s = strtolower(trim($status));
            if ($s === '0' || $s === 'false' || $s === '下架') {
                return 0;
            }
            if ($s === '1' || $s === 'true' || $s === '上架' || $s === '') {
                return 1;
            }
        }
        return (int) $status === 0 ? 0 : 1;
    }

    protected function cut(string $s, int $len): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($s, 0, $len);
        }
        return substr($s, 0, $len);
    }

    protected function fail(string $msg, int $status = 200)
    {
        return json(['code' => 0, 'msg' => $msg, 'data' => null], $status);
    }

    /** 采集日志：plugins/locoy/log/locoy-YYYYMMDD.log */
    protected function log(string $ip, string $title, int $dramaId, int $episodes, string $action): void
    {
        try {
            $dir = __DIR__ . DIRECTORY_SEPARATOR . 'log';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $line = json_encode([
                'time'     => date('Y-m-d H:i:s'),
                'ip'       => $ip,
                'action'   => $action,
                'drama_id' => $dramaId,
                'title'    => $title,
                'episodes' => $episodes,
            ], JSON_UNESCAPED_UNICODE);
            file_put_contents($dir . DIRECTORY_SEPARATOR . 'locoy-' . date('Ymd') . '.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
            // 日志失败不影响入库
        }
    }
}
