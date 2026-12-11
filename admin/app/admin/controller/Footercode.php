<?php

namespace app\admin\controller;

use app\common\controller\Backend;

/**
 * 尾部代码（插件 footercode 的后台编辑页）
 * 内容存在 plugins/footercode/data.json，保存后前台页脚钩子立即输出。
 * 注意：后台 Request 全局 filter 会 strip_tags，富文本/代码必须从原始 body 取，否则 HTML 会被吃掉。
 */
class Footercode extends Backend
{
    public function index(): void
    {
        $this->success('', [
            'content' => $this->data()['content'] ?? '',
            'file'    => $this->file(),
        ]);
    }

    public function save()
    {
        if (!$this->request->isPost()) {
            $this->error(__('请求方式错误'));
        }

        // 绕过全局 filter（其会 strip_tags 掉 HTML）：JSON 或表单原始 body 都支持
        $raw  = (string) file_get_contents('php://input');
        $post = [];
        if (str_contains(strtolower((string) $this->request->header('content-type', '')), 'json')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $post = $decoded;
            }
        } else {
            parse_str($raw, $post);
        }
        $content = (string) ($post['content'] ?? '');
        if (strlen($content) > 200000) {
            $this->error(__('内容过长'));
        }

        $data = $this->data();
        $data['content'] = $content;
        $ok = file_put_contents(
            $this->file(),
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
        );
        if ($ok === false) {
            $this->error(__('写入失败，请检查插件目录权限'));
        }

        $this->success(__('已保存，前台页脚立即生效'));
    }

    /** 插件数据文件 */
    protected function file(): string
    {
        $root = root_path();
        $dir  = is_dir($root . 'plugins')
            ? $root . 'plugins'
            : dirname(rtrim($root, DIRECTORY_SEPARATOR)) . DIRECTORY_SEPARATOR . 'plugins';
        return $dir . DIRECTORY_SEPARATOR . 'footercode' . DIRECTORY_SEPARATOR . 'data.json';
    }

    protected function data(): array
    {
        $file = $this->file();
        if (!is_file($file)) {
            return [];
        }
        $raw = (string) file_get_contents($file);
        $arr = json_decode(ltrim($raw, "\xEF\xBB\xBF"), true);
        return is_array($arr) ? $arr : [];
    }
}
