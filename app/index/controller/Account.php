<?php
declare(strict_types=1);

namespace app\index\controller;

use app\common\service\DramaShard;
use think\exception\HttpException;
use think\facade\Db;
use think\facade\View;

class Account extends Base
{
    public function login()
    {
        if ($this->uid() > 0) {
            return redirect(duanju_url('/me'));
        }
        // 从详情页/会员页点过来时带 ?back= 原路返回
        View::assign(['back' => (string) $this->request->get('back', ''), 'captcha' => captcha_enabled('front_login'), 'captcha_register' => captcha_enabled('register')]);
        return view();
    }

    public function doLogin()
    {
        if (!$this->request->isPost()) {
            throw new HttpException(405);
        }
        if (hit('login:' . $this->request->ip(), 10, 300)) {
            View::assign(['error' => '尝试太频繁，请 5 分钟后再试', 'captcha' => captcha_enabled('front_login'), 'captcha_register' => captcha_enabled('register')]);
            return view('login');
        }
        if (captcha_enabled('front_login') && !captcha_check((string) $this->request->post('captcha'))) {
            View::assign(['error' => '验证码错误或已过期', 'captcha' => captcha_enabled('front_login'), 'captcha_register' => captcha_enabled('register'), 'back' => (string) $this->request->post('back', '')]);
            return view('login');
        }

        $username = trim((string) $this->request->post('username'));
        $password = (string) $this->request->post('password');

        $user = Db::name('user')->where('username', $username)->where('status', 1)->find();
        if (!$user || !password_verify($password, (string) $user['password'])) {
            View::assign(['error' => '账号或密码错误', 'captcha' => captcha_enabled('front_login'), 'captcha_register' => captcha_enabled('register')]);
            return view('login');
        }

        // 防会话固定：登录成功后换新 session id，再写入登录态
        // 防会话固定：生成新的 session id 并作废旧 id 的数据
        // 注意：think-session 自己管理 id，不走 PHP 原生 session，所以不能用 session_regenerate_id()
        \think\facade\Session::regenerate(true);
        session('uid', (int) $user['id']);
        Db::name('user')->where('id', $user['id'])->update([
            'last_login_at' => time(),
            'last_login_ip' => $this->request->ip(),
        ]);

        return redirect($this->safeBack('/me'));
    }

    public function register()
    {
        if (!$this->request->isPost()) {
            throw new HttpException(405);
        }

        if (hit('register:' . $this->request->ip(), 5, 300)) {
            View::assign(['error' => '注册太频繁，请 5 分钟后再试', 'captcha' => captcha_enabled('front_login'), 'captcha_register' => captcha_enabled('register'), 'tab' => 'register']);
            return view('login');
        }

        $username = trim((string) $this->request->post('username'));
        $password = (string) $this->request->post('password');
        $confirm  = (string) $this->request->post('password_confirm');

        if (captcha_enabled('register') && !captcha_check((string) $this->request->post('captcha'))) {
            View::assign(['error' => '验证码错误或已过期', 'captcha' => captcha_enabled('front_login'), 'captcha_register' => captcha_enabled('register'), 'tab' => 'register']);
            return view('login');
        }

        $error = '';
        if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
            $error = '账号只能包含字母、数字、下划线，长度 3-20 位';
        } elseif (strlen($password) < 6) {
            $error = '密码至少 6 位';
        } elseif ($password !== $confirm) {
            $error = '两次输入的密码不一致';
        } elseif (Db::name('user')->where('username', $username)->count() > 0) {
            $error = '该账号已被注册';
        }

        if ($error !== '') {
            View::assign(['error' => $error, 'captcha' => captcha_enabled('front_login'), 'captcha_register' => captcha_enabled('register'), 'tab' => 'register']);
            return view('login');
        }

        $id = (int) Db::name('user')->insertGetId([
            'username'   => $username,
            'password'   => password_hash($password, PASSWORD_DEFAULT),
            'nickname'   => $username,
            'status'     => 1,
            'created_at' => time(),
        ]);

        // 防会话固定：注册即登录，同样换新 session id
        // 防会话固定：生成新的 session id 并作废旧 id 的数据
        // 注意：think-session 自己管理 id，不走 PHP 原生 session，所以不能用 session_regenerate_id()
        \think\facade\Session::regenerate(true);
        session('uid', $id);
        return redirect(duanju_url('/me'));
    }

    public function logout()
    {
        session('uid', null);
        return redirect(duanju_url('/'));
    }

    public function me()
    {
        $uid = $this->requireLogin();

        $user = Db::name('user')->where('id', $uid)->find();
        $history = DramaShard::historyList($uid, 20);

        View::assign([
            'user'    => $user,
            'history' => $history,
            'vip_text' => \app\common\service\VipService::text((int) $user['vip_expire_at'], (int) ($user['vip_forever'] ?? 0) === 1),
        ]);

        return view();
    }

    /** 只允许跳回站内，防 open redirect */
    private function safeBack(string $default): string
    {
        // 登录表单里 back 走 POST 隐藏域，URL 里也可能带 back（GET）
        $back = (string) ($this->request->post('back') ?: $this->request->get('back', ''));
        if ($back === '' || str_starts_with($back, '//') || str_starts_with($back, '/\\') || preg_match('#^https?://#i', $back)) {
            return duanju_url($default);
        }
        return $back;
    }
}
