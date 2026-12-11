# 安全审计报告

日期：2026-12-11　范围：本项目自研代码（`app/`、`themes/`、`plugins/`、`public/`、`config/`、后台自研控制器与前端改动），不含 `vendor/`、BuildAdmin 核心、`node_modules`。

方法：人工逐文件通读 + 危险点 grep（`eval`/`exec`/`system`/`unserialize`/SQL 拼接/`include $_GET`/上传/SSRF）+ 端点实测。本机没装 semgrep/bash/uv，未做自动化扫描；结论以人工审计为准。

## 结论

未发现可直接利用的 RCE、SQL 注入、反序列化、文件包含、未授权后台访问类漏洞。发现 1 个中危问题（后台安装器未锁定 + 验证码调试日志落盘），低危/加固项若干，均已处理或列入建议。

## 已修复

| # | 问题 | 修复 |
|---|---|---|
| 1 | **中危** BuildAdmin 后台安装器未锁定：缺 `admin/public/install.lock`，`api/install` 可被重装/篡改管理员 | 新建 `admin/public/install.lock`，内容 `install-end`（与 BuildAdmin 常量一致），`isInstallComplete()` 返回 true |
| 2 | **中危** `captcha_check()` 调试残留把 `session_id`、`$_COOKIE`、验证码明文追加写 `runtime/capdebug.log` → 日志可读即可猜/劫持会话、绕过验证码 | 删除调试写日志代码，校验后只销毁 session 值 |
| 3 | 后台 `admin/.env` `APP_DEBUG=true`、`[DATABASE] DEBUG=true` → 报错暴露栈/SQL/路径 | 改 `APP_DEBUG=false`、`DEBUG=false`，清 runtime 缓存并重启 PHP |
| 4 | 注册接口无频率限制，可脚本刷注册 | `hit('register:'.$ip, 5, 300)`，5 次/5 分钟；实测第 6 次返回「注册太频繁」 |
| 5 | `safeBack()` 只读 GET `back` 且只拦 `//`、`http(s)://` → 登录回跳失效；`/\` 形式未拦 | 改读 POST `back`，补 `/\` 与协议前缀拦截 |
| 6 | 死代码：`app/common/service/ImageUploader.php`、`FtpStorage.php`（全项目零引用）、`Index.php` 未用 `use think\facade\Cache`、`.composer-home` 缓存目录 | 已删除 |

## 已验证

- `php -l` 通过（common.php / Account.php / Index.php）
- `/`、`/drama/1`、`/login`、`/captcha`、`/install/`、`/admin/` 均 200；后台锁文件存在
- 注册限流实测生效；后台登录页正常

## 已知限制与上线建议（未改代码）

1. **视频防盗链**：mp4/m3u8 由 nginx 静态服务，播放地址里的 `e`/`s` 签名不会被校验，URL 可被直接热链。要真防盗链请上 nginx `secure_link` 或对象存储私有签名；演示内容无版权风险。
2. **默认口令**：后台 `admin / Admin@123456`、MySQL `root/root`、`.env` 里 `SITE_SECRET=duanju-local-secret` 都是演示默认值，上线前务必改。
3. **会话固定**：登录/注册后未 `session_regenerate_id()`（低危；SameSite=Lax 已缓解放大）。
4. **后台 add/edit** 直接把 `$request->post()` 全量交给 `model->save()`：管理员可写额外字段（低危，后台可信）。
5. 上线后建议删除 `public/install/` 目录（即使有锁，减少暴露面）。
6. 采集 Token、FTP 密码以明文存 `ba_config`，后台管理员可见（预期设计）；只给可信管理员开后台。
7. 建议在 nginx / WAF 层再做一层全站限流与 CC 防护。

## 复现检查清单

```bash
# 语法
php -l app/common.php && php -l app/index/controller/Account.php
# 页面
curl -s -o /dev/null -w "%{http_code}\n" http://localhost/ http://localhost/login http://localhost/captcha
# 后台安装器应已锁
curl -s http://localhost/admin/ | head -c 100
# 注册限流（连发 6 次，第 6 次应提示“注册太频繁”）
for i in $(seq 1 6); do curl -s -X POST http://localhost/register -d "username=t$i&password=abc12345&password_confirm=abc12345" | grep -o "注册太频繁" ; done
```

## 2026-12-11 第二轮全量审计（RKCMS 发布前）

审计范围：前台 `app/`、`themes/`、`plugins/`、`public/`、`config/`、安装器，后台自有控制器与公共库；第三方 vendor/BuildAdmin 核心除外（composer audit 无已知漏洞公告）。

方法：手工代码审查 + 运行时验证。**说明**：本机无 semgrep / bash / uv，无法执行自动化扫描，报告不含 semgrep 结果，属证据缺口。

### 已确认安全
- 前台无直接 `$_GET/$_POST/$_REQUEST` 取值，统一走 `Request`；SQL 全部参数绑定（分表服务 `where($k, $v)`，`kw` 用 `like` 绑定）
- 无 eval / exec / shell_exec / system / unserialize（vendor 除外）；未发现反序列化入口
- 模板无 `|raw`，think-template `default_filter = htmlentities`，`{$var}` 默认转义；唯一的 `getContent()` 输出是页脚代码插件（管理员可控，预期行为）
- 口令 `password_hash` / `password_verify`；验证码 `hash_equals` 常量时间比较；插件 token `hash_equals` + IP 限流
- 上传：后台封面只收图片后缀（webp/png/jpg/jpeg/gif），前台插件无上传；`/uploads/_t.php`、`/storage/_t.php` 加固后 403
- 卡密兑换：事务 + `lock(true)` 行锁 + 状态校验；后台删除/编辑有权限节点
- 管理端安装锁生效：`/admin/install/index?server=1` 返回 302

### 本轮修复
1. 会话固定：登录/注册成功后 `\think\facade\Session::regenerate(true)`（think-session 自管 id，原生 `session_regenerate_id()` 无效）——已实测登录前后 cookie 变化、`/me` 仍 200
2. Nginx 加固：`server_tokens off`；X-Content-Type-Options / X-Frame-Options / Referrer-Policy / Permissions-Policy；`/uploads/`、`/storage/` 内禁止执行 PHP（`location ~ \.php` → 403），已实测
3. `DramaShard.php` 运行时提示与注释 mojibake 修复

### 遗留与建议
- 视频签名（`VideoUrl` 的 `e/s`）未在服务端校验，m3u8/mp4 直链可热链，需 nginx `secure_link` 或对象存储签名
- 后台 add/edit 直接整包 `$request->post()` 交给 model，管理员可写额外字段（后台可信，低危）
- 默认演示口令（后台 admin/Admin@123456、MySQL root/root、SITE_SECRET）上线前必须更换
- 建议上线删除 `public/install/`；Redis 绑定 127.0.0.1 并设密码；后台限制 IP
- 采集 Token、FTP 密码明文存 `ba_config`（预期设计，仅后台管理员可见）

### 复测命令
```bash
# 安全头
curl -sI http://localhost/ | grep -Ei 'x-content-type|x-frame|referrer-policy|permissions-policy'
# 上传目录禁执行（应 403）
curl -s -o /dev/null -w '%{http_code}\n' http://localhost/uploads/_t.php
# 会话固定（登录前后 id 必须变化，用浏览器 DevTools 看 cookie）
```
