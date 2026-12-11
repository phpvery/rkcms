# RKCMS · 短剧站系统（ThinkPHP 8）

> RKCMS v1.0.0 · MIT License · 详见项目根 `LICENSE` 与 `VERSION`

RKCMS 是一个**能直接跑**的短剧站系统：：列表 → 详情（选集） → 竖屏播放（免费集 / 会员解锁 / 付费墙）→ 账号登录 → 卡号充值。
后台用 BuildAdmin，放在同项目 `admin/` 下挂在 `http://localhost/admin/`（见下文「后台」）。

## 当前状态（已在本机跑通）

| 项 | 值 |
| --- | --- |
| 访问地址 | `http://localhost/`（PHPTS：nginx + PHP 8.5.13 站点 `localhost`） |
| 后台地址 | `http://localhost/admin/`（BuildAdmin，`admin` / `Admin@123456`） |
| 部署目录 | `C:\phpts2\data\wwwroot\duanju-tp8` |
| 数据库 | MySQL 8.4 `duanju`，前缀 `dj_`，账号 `root/root` |
| 测试用户 | `demo / pass123`（已开通会员）；注册页用账号 + 密码新建用户 |
| 测试卡号 | 已兑换：`9V6SA6MG7VR3`、`MY8D3KBGQ82S`、`R5PYZDQ447EE`、`QQDGYAT8NACG`（只认卡号，无需密码）；用 `php think card:gen` 再生成 |
| 演示视频 | `public/demo/demo.mp4`（10s 样片，所有演示集共用；正式内容把 `dj_episode.play_url` 换成 m3u8 相对路径即可） |

## 为什么是这个方案

| 方案 | 结论 |
| --- | --- |
| 现成 CMS / 短剧源码二次开发 | 上手最快，但模板改不动、付费逻辑是黑盒，后期定制会被锁死 |
| 微服务 / Vue 前后端分离 | 对"一天上线"是负资产，多一套构建与鉴权 |
| **TP8 原生模板 + 手写前台 + BuildAdmin 后台** | **本仓库**。全栈一个 `composer require` 搞定，前台渲染快、可读可改，后台增删改查零成本 |

短剧站的成本大头是**视频带宽和转码**，不是框架，所以代码侧不要过度设计。

## 目录结构

```
app/
  BaseController.php            TP8 骨架基类
  common.php                    全站函数：duanju_url / cover_url / nav_categories / hit
  middleware.php                应用中间件（与根 middleware.php 同内容）
  common/
    model/                      Drama / Episode / User / Card
    service/
      VipService.php            会员时长：extend / isVip / text
      CardService.php           卡密：兑换（事务+行锁）/ 批量生成 / 整批作废
      VideoUrl.php              播放地址签名（防盗链，默认 15 分钟有效）
  index/
    controller/                 Index / Browse / Detail / Play / Account / Recharge / Base
    route/route.php             前台路由（多应用路由必须放应用目录）
    view/                       layout + 各页面模板（含横图 browse/landscape、detail/landscape）
  command/CardGen.php           php think card:gen
admin/                          BuildAdmin 后台（独立 TP8 应用，自己的 vendor）
  public/index.html             后台 SPA 入口（挂在 /admin）
  public/assets/                前端构建产物
  app/admin/controller/dy/      剧集/分集/卡密/分类 CRUD 控制器
  web/                          后台前端源码（Vue3 + Element Plus）
public/
  index.php                     入口（四行标准写法，别省 $http->end）
  install/index.php             安装向导（单文件零依赖：开源协议 + 环境检测 → 建库导表 → 生成 .env）
  demo/                         演示封面 cover-*.webp + demo.mp4
  static/css/site.css           手写样式（约 11KB，无 CDN、无框架）
  static/js/play.js             播放器（mp4 直链 / m3u8 走 hls.js）
  static/js/hls.min.js          hls.js 1.5.17
  router.php                    内置服务器入口
config/                         app database cache view session log middleware route site ftp console
middleware.php                  全局中间件（SessionInit + MultiApp，框架只认根目录这份）
database/schema.sql             9 张表（含收藏 / 追更）
database/seed.sql               演示数据（1 部剧 12 集 + 6 个分类）
LICENSE                         MIT 开源协议
VERSION                         版本号（1.0.0）
docs/                           安装/后台/采集/安全审计文档
```

## 安装与部署

### 方式一：安装向导（最省事）

传完代码，浏览器打开 `https://你的域名/install/`，四步走完：

1. **开源协议 + 环境检测**：RKCMS 使用 MIT 协议（项目根 `LICENSE`），勾选同意后才可继续；同时检测运行环境和目录权限。
2. **数据库与站点配置**：填数据库地址/库名/前缀/账号，以及站点名称、根地址、CDN 前缀；可勾选导入演示数据、生成测试月卡。
3. **执行安装**：自动建库、建表、导入演示数据、生成测试月卡，写 `.env` 和 `install.lock`。
4. **完成**：显示测试卡号；装完把 `public/install` 整个目录删掉。

环境检测项：
- 必须：PHP ≥ 8.0、PDO / pdo_mysql、mbstring、json、session、关键函数未被禁用、项目根目录与 `runtime/` 可写、`database/schema.sql` 与 `seed.sql` 存在。
- 建议/可选：fileinfo（后台上传校验）、openssl、gd、ftp、redis、`public/uploads/` 可写。

其他：
- 数据库账号没建库权限也行——安装器会自动 `CREATE DATABASE`；也可先用 root 装完再换业务账号。
- 不依赖 `vendor/`，没装 composer 的纯 FTP 部署也能跑。
- 重装：删项目根 `install.lock`（数据库不会自动删）；勾「清空已有数据」会删除同前缀旧表后再建。

### 方式二：命令行（本机已用这个）

```bash
cd C:\phpts2\data\wwwroot\duanju-tp8
C:\phpts2\php8.5.cmd C:\phpts2\apps\composer\composer.phar install
# 建库 duanju，导入 database/schema.sql、database/seed.sql，写好 .env
# 若同库还装了 BuildAdmin 后台：执行一次 docs/admin-config.sql 补齐后台「上传 / Redis / 验证码」配置项
```

本机 `.env` 关键项（已生成）：

```ini
APP_DEBUG = false
[DATABASE]
TYPE = mysql
HOSTNAME = 127.0.0.1
HOSTPORT = 3306
DATABASE = duanju
USERNAME = root
PASSWORD = root
PREFIX = dj_
[SITE]
NAME = 短剧站
SECRET = duanju-local-secret
```

Nginx 站点根目录必须指到 `public/`（PHPTS 里 `root_dir` 已设为 `C:/phpts2/data/wwwroot/duanju-tp8/public`）。

### 方式三：内置服务器（无 nginx 时）

```bash
composer install
php think run -p 8000
```

访问 `http://127.0.0.1:8000`，示例剧在 `/drama/1`（演示视频能正常播放）。

## 前台路由

| URL | 说明 |
| --- | --- |
| `/` | 首页：最新更新 + 热播榜 |
| `/browse`、`/list`、`/browse/:cid` | 全部/分类列表 |
| `/search?kw=` | 搜索 |
| `/drama/:id` | 详情 + 选集（免费集/会员集标签） |
| `/play/:id/:ep` | 竖屏播放；未解锁显示付费墙 |
| `/vip`、`/vip/redeem` | 开通会员、卡密兑换 |
| `/login`、`/register`、`/logout` | 账号（字母/数字/下划线，3-20 位）+ 密码 |
| `/me` | 我的：会员状态、观看历史 |

会员判定在服务端：`is_vip` 剧的 `ep_no > free_ep` 且未开通会员时，`play_url` 直接给空串，前端改参数无效。

## 数据表

`database/schema.sql` 共 9 张：`dj_category` `dj_drama_1` `dj_drama_seq` `dj_episode` `dj_user` `dj_card` `dj_card_log` `dj_history` `dj_favorite`（追更表 `dj_follow` 由收藏插件自带）。
字段设计只有一条原则：**列表页只查剧集主表，播放页只查 `dj_episode` + `dj_user` 的 `vip_expire_at / vip_forever` 两个标记**，不做跨表 join 渲染。

## 剧集分表（每 5000 部一张表）

`dj_drama_1` 存 id 1–5000，`dj_drama_2` 存 5001–10000，以此类推；第 5001 部入库时自动建 `dj_drama_2` 并切换，之后自动扩表。

- 全局 id 由 `dj_drama_seq`（单行 `next_id`）分配，代码在 `app/common/service/DramaShard.php`：
  - `ensure($shard)` 自动建表（`CREATE TABLE IF NOT EXISTS ... LIKE dj_drama_1`）；
  - `nextId()` 用 `GET_LOCK('rkcms_drama_id')` + `max(next_id)` 保证并发不重号，并按 id 区间自动 ensure 新分表；
  - `select()` 把所有分表 `UNION ALL` 成一个虚拟表，返回结构仍是普通行数组；
  - `find/update/delete/incViews` 按 id 定位分表。
- 前台（首页/列表/详情/播放/会员中心/收藏/追更/火车头入库）全部走服务层；**分集 `dj_episode` 不拆表**。
- 后台镜像：`admin/app/common/library/DramaShard.php`（前缀写死 `dj_`，因为后台连接用的是 `ba_` 前缀），后台「短剧管理」列表/增删改已适配，可跨分表检索与操作。
- 新增分表无需跑 SQL：插入第 5001/10001/... 部时自动建表；旧数据迁移见 `docs/buildadmin.md` 的分表说明。

## 卡号（卡密）

```bash
php think card:gen --type=1 --count=100            # 100 张月卡
php think card:gen --type=2 --count=20 --days=400  # 20 张 400 天
php think card:gen --type=3 --count=5             # 5 张永久卡
php think card:gen --type=1 --count=50 > cards.csv # 直接存 CSV 发货
```

生成的是**纯卡号**（一列 card_no，没有密码）；用户兑换只填卡号。

兑换在 `CardService::redeem()`：事务内 `SELECT ... FOR UPDATE` 锁卡，校验卡号（无需密码） → 加时长 → 标记已用 → 写 `dj_card_log`，同一张卡并发提交只会成功一次。会员时长可叠加（从当前到期时间往后加，已过期从今天算）。

## 播放器

`public/static/js/play.js`：

- `.m3u8`：Safari/iOS 用原生 HLS，其它浏览器用 `hls.js`（`hls.min.js` 已内置）。
- 其它（mp4 等）：直接 `video.src`，所以演示站用 mp4 也能播。

正式视频建议：**MP4（H.264 + AAC）+ 720p 竖屏 + CDN 回源**；需要自适应码率/防盗链再切 HLS，切片转码成本比想象中高。

## Nginx

```nginx
server {
    listen 80;
    server_name localhost;          # PHPTS 站点 http://localhost/ 与 http://localhost:88/

    root C:/phpts2/data/wwwroot/duanju-tp8/public;
    index index.php;

    # 关键：TP8 多应用靠 s= 参数传递 pathinfo
    location / {
        try_files $uri $uri/ /index.php?s=$uri&$args;
    }

    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:6485;   # PHPTS 的 php8.5 FastCGI
        fastcgi_index index.php;
        include fastcgi.conf;
    }

    # 视频走 CDN 时，本地这几个 location 可以删掉
    location ~ \.m3u8$ {
        add_header Cache-Control "no-cache";
        types { application/vnd.apple.mpegurl m3u8; }
    }
    location ~ \.ts$ {
        expires 30d;
        add_header Cache-Control "public";
    }
    location ~* \.(css|js|jpg|jpeg|png|webp|gif|svg|woff2?|mp4|m3u8|ts)$ {
        expires 7d;
        access_log off;
    }
}
```

## 后台（BuildAdmin，挂在 /admin）

后台是独立的 BuildAdmin 项目，放在本站 `admin/` 目录，通过 nginx 挂在同一个域名下：
前台 `http://localhost/`，后台 `http://localhost/admin/`（admin / Admin@123456，用户名小写，上线前务必改密码）。

打开 `/admin/` 会自动跳到 `/admin/#/admin/login`（SPA 根路由改成了 redirect → `/admin`，未登录由守卫送登录页）。

- 后台源码：`admin/`，入口 `admin/public/index.php`；与前台共用一个 `duanju` 库（`ba_` 表归后台，`dj_` 表归前台）
- 菜单：「短剧管理」下有剧集管理 `dy/drama`、分类管理 `dy/category`；卡密管理 `dy/card` 在「会员管理」下
- **控制台统计是真实数据**：短剧数 / 分集数 / 会员数 / 未使用卡密，近 7 天会员注册与卡密兑换曲线、分类分布、最新注册会员；接口 `GET /admin/Dashboard/index`（控制器 `admin/app/admin/controller/Dashboard.php`，页面 `web/src/views/backend/dashboard.vue`）
- **添加/编辑剧集就在剧集表单里一次性维护全部分集**（苹果CMS 式）：表单底部「分集视频」文本域每行一个播放地址，按顺序自动编号第 1、2、3… 集；支持「标题|播放地址」自定义单集标题；保存时自动重建分集、自动回填 `total_ep`，前 `free_ep` 集自动免费。编辑时会把已有分集地址回填进文本域。分集管理独立页面已从菜单隐藏（规则 `ba_admin_rule.id=95` status=0），一般不需要再单独进去
- 前台首页「最新更新」、全部/分类/搜索列表都按 `updated_at` 倒序（后台保存剧集时自动刷新更新时间）
- 卡密管理页顶部有「批量生成卡密」工具条（数量 / 月卡·年卡·永久卡 / 天数），生成后列表即时刷新
- **封面图上传：本地 / FTP 由系统配置开关决定**：剧集表单「封面图」一栏有缩略图预览 + 地址输入 + 一个「上传封面」按钮
  - 开关位置：后台 → 常规管理 → 系统配置 → 上传配置 →「开启 FTP 远程上传」
  - 关闭（默认）：存到前台站点 `public/uploads/YYYY/MM/xxx.webp`，库里记 `/uploads/YYYY/MM/xxx.webp`（前台 nginx 直接能访问）
  - 开启：传到「上传配置」里填的 FTP，成功后表单回填完整图片 URL（如 `https://img.example.com/uploads/2026/12/xxx.webp`）
  - FTP 地址 / 端口 / 用户名 / 密码 / 图片根目录 / 访问前缀都在「系统配置 → 上传配置」里维护，不用改 `.env`；没配齐时点上传会给出明确提示
  - 图片限 jpg/png/gif/webp、≤5MB；上传接口 `POST /admin/dy.Drama/uploadCover`（字段 `file`，上传方式读系统配置）

- `dj_episode` 不再有 `duration` 字段（时长字段已整体移除，前台/后台都不再显示）
- 后端代码：`admin/app/admin/controller/dy/*.php`、`admin/app/admin/model/dy/*.php`；前端页面：`admin/web/src/views/backend/dy/*`
- 权限：`ba_admin_rule` 里已插 4 个 menu + 17 个 button 规则；新增按钮要补对应 `dy/xxx/add|edit|del` button 规则，否则工具栏不显示

nginx 挂载方式（已写进 `localhost.conf`）：

```nginx
location = /admin { return 301 /admin/; }
location /admin/ {                      # 静态资源（index.html、assets/*）
    alias  C:/phpts2/data/wwwroot/duanju-tp8/admin/public/;
    index  index.html;
    error_page 404 = @admin_entry;      # 非文件路径 → 后台 TP 入口
}
location /api/ { error_page 404 = @admin_entry; }
location @admin_entry {                 # admin/public/index.php，s=原始 URI
    fastcgi_pass 127.0.0.1:6485;
    include    fastcgi_php.conf;
    fastcgi_param SCRIPT_FILENAME C:/phpts2/data/wwwroot/duanju-tp8/admin/public/index.php;
    fastcgi_param QUERY_STRING s=$uri&$args;
}
```

改完后台前端重新构建（本机 Node 用 DSH 自带）：

```bash
cd C:\phpts2\data\wwwroot\duanju-admin\web
& "C:\tools\node22\node.exe" node_modules\vite\bin\vite.js build
Copy-Item dist\* ..\public -Recurse -Force
```

> 构建时 `web/.env.production` 的 `VITE_BASE_PATH` 必须是 `'./'`（相对路径），否则 SPA 会去 `/assets/*` 找资源而 404。

**封面/图片字段注意**：后台 `fullUrl()` 是拿域名直接拼值，所以本地上传的封面存 `/uploads/YYYY/MM/xxx.webp` 这种**带前导斜杠**的路径最稳（存 `demo/...` 会拼成 `http://localhostdemo/...` 加载失败）；FTP 上传回填的是完整 URL，`fullUrl()` 遇到 `http(s)://` 原样使用。旧数据里的 `/demo/cover-1.webp` 仍可正常显示。

## Redis 缓存（系统配置里开关）

- 后台「系统配置 → 缓存与 Redis」：一个「启用 Redis 缓存」开关 + 地址 / 端口 / 密码 / 数据库编号，保存后下一次请求生效
- 关闭开关：自动回退**文件缓存**（文件在 `runtime/{应用}/cache` 下），站点照常访问，只是缓存命中率下降
- 实现方式：`public/index.php` 和 `admin/public/index.php` 在框架初始化后调用根目录的 `redis_boot.php`，从 `ba_config`（group=redis）读取开关和连接参数，再设置缓存驱动
- 键前缀隔离：前台 `duanju:`，后台 `ba:`，同一台 Redis 多站互不干扰
- `.env` 的 `[CACHE] DRIVER` 只是兜底（后台未安装、或读不到配置时生效）；安装向导仍会自动探测 `127.0.0.1:6379` 并写进 `.env`
- Session 仍用文件驱动（`config/session.php` 的 `type = file`），Redis 挂掉不影响登录态和站点基本访问
- 验证：`C:\phpts2\apps\redis\phpts-redis-cli.exe --scan --pattern "duanju:*"` 能扫到前台键，`ba:*` 是后台键
- 当前本机（PHPTS）PHP 8.5 已带 redis 扩展、Redis 8.x 常驻 6379，前后台默认已开启

## 验证码（系统配置里分场景开关）

- 位置：后台 → 常规管理 → 系统配置 → **验证码**，三个互相独立的开关：**会员注册验证码 / 前台登录验证码 / 后台登录验证码**，保存后下一次请求生效
- 开启某场景：该场景要求输入 4 位验证码（图片点击刷新，180 秒过期，校验后一次性作废）；后台登录是点击式验证码
- 关闭某场景：只影响该场景，其它场景照旧。例如关「会员注册验证码」后注册表单不再出现验证码行，登录表单仍然要输
- 前台实现：`app/common.php` 的 `captcha_enabled($scene)`（`register` / `front_login` / `admin_login`）+ `captcha_new() / captcha_check()`；`GET /captcha` 输出 SVG（`app/index/controller/Captcha.php`）；两套主题 `view/account/login.html` 登录表单用 `$captcha`、注册表单用 `$captcha_register`
- 后台实现：`admin/app/admin/controller/Index.php` 的 `$captchaSwitch = Config::get('buildadmin.admin_login_captcha') || (bool) get_sys_config('captcha_admin_login');`
- 配置项：`ba_config.name` = `captcha_register` / `captcha_front_login` / `captcha_admin_login`（group=captcha，switch，默认 1）

> 后台「系统配置」里上传 / Redis / 验证码三组配置项不在 BuildAdmin 默认库里，全新部署后台后执行一次 `docs/admin-config.sql` 补齐（可重复执行）。

## 踩坑记录（TP8 + nginx 必看）

1. **`s=` 参数**：nginx 的 `try_files $uri $uri/ /index.php` 不带 `?s=$uri` 时，`/drama/1` 会被 TP 当成不存在的控制器。必须 `try_files $uri $uri/ /index.php?s=$uri&$args;`。
2. **多应用 + 友好 URL**：只装 MultiApp 时，`/drama/1`、`/vip` 这类首段不是应用名的 URL 会报 `控制器不存在:app\controller\Drama`。`config/app.php` 里 `'app_express' => true`（默认 index 应用接收完整 pathinfo）。
3. **全局中间件的位置**：框架只读**项目根** `middleware.php`（`Http.php` 里 `getBasePath().'middleware.php'`），写 `app/middleware.php` 不生效。会话/多应用中间件必须注册在根这份：
   ```php
   return [\think\middleware\SessionInit::class, \think\app\MultiApp::class];
   ```
4. **`$http->end($response)` 不能省**：`public/index.php` 里只 `run()->send()` 不 `end()` 的话 `SessionInit::end()` 不执行，session 永不落盘——表现就是"登录成功但下一跳又变成未登录"。
5. **`config/session.php` 的 `path`**：TP 的 File 驱动把它当**磁盘路径**，写 `/` 会报 `file_put_contents(/\duanju\sess_...): No such file or directory`，保持 `''` 即可；cookie path 在 `cookie` 配置里。
6. **应用内路由文件**：多应用下全局路由要放在 `app/index/route/route.php`（或 `app/index/route.php`），根 `route/app.php` 不会被加载。
7. **模板渲染默认按 action 名找模板**：`Recharge::redeem()` 里 `return view()` 会找 `recharge/redeem.html`（不存在报错），显式 `view('index')`。
8. **composer 版本组合**：TP8 必须 `topthink/think-view ^2.0` + `topthink/think-template ^3.0`（1.x 模板引擎会 `Call to undefined method ... setCache`）。另外 `composer.json` 要有 `"autoload": {"psr-4": {"app\\": "app"}}`，否则控制器类加载不到。
9. **`php think` 命令**：`config/console.php` 里注册 `\app\command\CardGen::class`，否则 `card:gen` 不在命令列表。

- `config/route.php` 的 `route_complete_match` 必须为 `true`，否则 `/list/1` 会按 `list` 规则松散匹配，`cid` 参数丢失（实测前一直显示「全部短剧」）。

## 已验证（本机实测）

- ✅ 2026-12-10：PHP 8.5.13 + nginx（PHPTS）+ MySQL 8.4，站点 `http://localhost/` 全链路跑通。
- ✅ 页面：`/`、`/browse`、`/drama/1`、`/play/1/1`（免费集出播放器）、`/play/1/4`（未登录出付费墙）、`/vip`、`/login`、`/search?kw=1998` 全部 200 且截图核对过桌面 + 390px 手机宽度。
- ✅ 登录/注册/退出、session 跨请求保持；未登录访问 `/me` 跳登录。
- ✅ 卡密兑换：`充值成功，会员延长 30 天，YYYY-MM-DD 到期`；已用卡再兑提示"这张卡已经被使用了"；会员看第 4 集出播放器，非会员出付费墙且页面不含播放地址。
- ✅ `php think card:gen --count=2 --days=30 --type=1` 正常输出卡号（单列 card_no，无密码）；`--type=3` 生成永久卡。
- ✅ 永久卡兑换：提示「充值成功，已开通永久会员」，`/me` 显示「永久会员」，会员集直接放行；永久会员再兑月卡提示「你已是永久会员，无需再充值」且卡未被消耗。
- ✅ 安装向导在 PHP 8.0.2 + MySQL 8.0.12 与 PHP 8.5.13 + MySQL 8.4 上都建表导数据成功。
- ✅ 2026-12-11：后台挂在 `http://localhost/admin/`（nginx alias + 命名 location 转发），登录、四个 CRUD 页、卡密批量生成、分集/分类远程下拉全部实测通过；前台 `/`、`/drama/1`、`/play/1/9`、`/vip`、`/login` 不受影响。
- ✅ 2026-12-11：分集「批量添加」实测：总集数 15、起始 13、免费 13、地址 `demo/ep{ep}.m3u8` → 新增 2 集（14、15，地址正确替换 `{ep}`），已存在的第 13 集自动跳过；列表接口不再返回 `duration` 字段，前台详情/播放页正常。
- ✅ 2026-12-11：验证码三开关实测（后台保存后立即生效）：注册关/登录开 → 注册表单无验证码、注册可直接成功，登录表单仍有验证码；登录关/注册开 → 登录直接成功，注册表单要验证码；后台关 → `GET /admin/index/login` 返回 `captcha:false`；三个全开 → 前台 `/login` 两个表单各有验证码、`/captcha` 200、后台要点击验证码。
- ✅ 2026-12-11：分类模板切换实测：后台「都市」分类选「横图」→ `/list/1` 与 `/drama/1`（该分类）渲染横图模板（列表 16:9 大卡、内容页 21:9 大图 hero），改回竖图后恢复默认；无剧分类 `/list/2` 横图空态正常。
- ✅ 2026-12-11：剧集分表实测：`dj_drama_1` 存 1–5000；插入第 5001 部时自动建 `dj_drama_2`、分配到 5001；前台 `/`、`/drama/1`、`/drama/9`、`/drama/17`、`/browse`、`/list/2`、`/search` 全 200；后台短剧列表跨两张分表共 3 行正常显示、增删可用；测试数据已清理，`dj_drama_seq.next_id=5004`。
- ✅ 全部 PHP 文件 `php -l` 通过（按 PHP 8.0 语法写，8.5 也兼容）。


## 模板（主题）模块

主题放在 `themes/` 下，一个主题一个目录，可整套替换前台样式与页面：

```
themes/{name}/
  theme.json          # 名称/说明/版本
  view/               # 全部页面模板（layout/detail/play...）
  assets/css/site.css # 主题静态资源
  assets/js/play.js
```

- 切换主题：`.env` 里 `[THEME] NAME = default`，改完立即生效（无需重启）。非法主题名或目录不存在会回退 `default`。
- 后台也能切：登录后台 → 常规管理 → 模板管理（`/admin/#/admin/theme/index`），列表里点「启用此主题」，等价于改写 `.env` 的 `[THEME] NAME`，同样即时生效。切换时会自动清模板编译缓存。
- 内置两个主题：`themes/default`（深色，默认）与 `themes/light`（浅色示例，仅覆盖配色变量），可直接用来验证切换效果。
- 模板路径由 `config/view.php` 的 `view_path` 指向 `themes/{name}/view/`，控制器代码无需改动（`view()`/模板文件名保持不变）。
- 模板里引用主题资源用 `{:theme_asset('css/site.css')}`、`{:theme_asset('js/play.js')}`。
- 复制 `themes/default/` 改名即可做新主题；`theme.json` 改标题/描述。
- nginx 已为 `/themes/` 配 alias，并禁止直接访问 `themes/*/view/` 源码。

## 分类模板（竖图 / 横图）

- 后台：`短剧管理 → 分类管理 → 编辑`，字段「模板」选「竖图（默认）」或「横图」；对应数据库 `dj_category.tpl` 存空串或 `landscape`。
- 生效范围：该分类下的**列表页**（`/browse/:cid`、`/list/:cid`）和**剧集内容页**（`/drama/:id`，按剧集所属分类）自动换模板；首页、搜索、会员等页面不受影响。
- 模板文件（每套主题各一份，default 与 light 都已内置）：
  - `browse/landscape.html`：16:9 横图卡片网格 + 分页
  - `detail/landscape.html`：21:9 封面大图 hero + 简介 + 选集 + 相关推荐
  - `public/card_landscape.html`：横图卡片片段
  - 样式在 `assets/css/site.css` 末尾「横图模板」段（`.grid-h / .card-h / .hhero / .intro-h`），手机端 2 列。
- 切换即时生效、无需重启；想加第三种版式，复制文件改内容，再到 `app/index/controller/Browse.php`、`Detail.php` 的 tpl 判断里加分支即可。

## 插件模块

插件放在项目根目录 `plugins/` 下，目录即插件名：

```
plugins/{name}/
  info.json    # 元信息 + 钩子声明
  Plugin.php   # 入口类：namespace plugins\{name}
  view/        # 插件自带模板，plugin_view() 渲染
plugins/enabled.json  # 启停状态（后台「插件管理」自动维护）
```

`info.json` 示例：

```json
{
  "name": "hello",
  "title": "示例插件",
  "version": "1.0.0",
  "hooks": {
    "layout.footer": ["plugins\\hello\\Plugin::footer"]
  }
}
```

- 前台模板已埋钩子点：`layout.head`、`layout.footer`，模板里 `{:hook('layout.footer')}` 输出插件内容。
- `Hook::listen()` 会把所有监听器返回的字符串拼接；监听器返回 `false` 会中断后续监听。
- 插件模板：`plugin_view('hello', 'footer', ['time' => date('H:i:s')])`。
- 后台：`常规管理 → 插件管理` 可查看/启停插件；启用状态存 `plugins/enabled.json`，停用后该插件的钩子不再加载。
- 内置示例 `plugins/hello`：页脚注入一行文字，演示「info.json 声明 + 类方法 + 插件模板」的完整链路。

## 未做 / 注意

- 没接支付（自建支付要牌照，卡密模式更省事）；没做转码、CDN、Referer 防盗播的落地配置。
- 演示封面是脚本生成的占位图（`_gen_cover.php` 的逻辑可复用），真实封面后台上传到 FTP 后回填相对路径。

---

## 插件（会员收藏 / 追更 / 尾部代码）

轻量钩子插件，不用改框架源码：plugins/{name}/Plugin.php + info.json，hook('名') 触发，插件返回值自动拼进页面。

| 插件 | 功能 | 涉及位置 |
|---|---|---|
| avorite | 详情页「收藏/已收藏」按钮、会员中心「我的收藏」列表 | 表 dj_favorite；接口 POST /fav/toggle |
| ollow | 详情页「追更/已追更」按钮、会员中心「追更中」列表（按更新时间倒序） | 表 dj_follow；接口 POST /follow/toggle |
| ootercode | 后台可编辑的底部代码（HTML/JS 原样输出到全站 </body> 前） | plugins/footercode/data.json |

后台入口：**插件管理 → 尾部代码**（/admin/#/admin/footercode/index），保存后刷新前台立即生效；内容存在 plugins/footercode/data.json，也可直接改文件。

启用/停用：plugins/enabled.json，如 {"hello": true, "favorite": true}；停用后钩子与路由都不生效。写新插件的最小骨架：

`	ext
plugins/yourname/
├── Plugin.php      // class app\Plugin 的命名空间
├── info.json       // {title, hooks}
├── route.php       // 可选：Route::post('xxx/toggle', '\plugins\yourname\Controller@toggle')
└── view/section.html
`

两个钩子：drama.actions（详情页操作区，参数 $drama）、ccount.sections（会员中心列表区，参数 $user）；插件实现 ctions() / section() 方法即可，返回字符串即被拼接。

## 火车头采集入库（插件 locoy）

`POST /api/locoy`，带 `token`（或请求头 `X-Token`），JSON/表单都行：`title` 必填（同名去重、默认更新），
`category_id`、`cover`、`subtitle`、`intro`、`is_vip`、`free_ep`、`status`，分集用 `episodes` JSON 数组
或 `playlist` 多行 `标题|地址`。

- 后台开关/Token：`系统配置 → 采集配置`（安装时自动生成 `lk_` 开头的 Token）
- 返回：`{"code":1,"msg":"入库成功（新建）","data":{"drama_id":19,...}}`
- 日志：`plugins/locoy/log/locoy-YYYYMMDD.log`
- 火车头里的完整参数与操作步骤见 `docs/locoy.md`

```bash
curl -X POST http://localhost/api/locoy -H "Content-Type: application/json" \
  -d '{"token":"xxx","title":"测试剧","category_id":1,"playlist":"第1集|http://x/1.mp4"}'
```

---

## 安全与加固

完整审计报告见 `docs/security-audit.md`（2026-12-11 全量人工审计：未发现 RCE / SQL 注入 / 反序列化 / 文件包含 / 未授权后台类高危漏洞）。

**已处理**
- 补 `admin/public/install.lock`（内容 `install-end`），锁死后台安装器，防重装
- 删除验证码调试日志（曾把 session_id / cookie / 验证码写 runtime）
- 后台 `.env` 的 `APP_DEBUG`、`[DATABASE] DEBUG` 关闭
- 注册接口限流 5 次/5 分钟；登录 10 次/5 分钟；兑换 10 次/分钟；采集 600 次/分钟
- 清理死代码：`ImageUploader.php`、`FtpStorage.php`、未用 import、`.composer-home`

**上线前请务必**
1. 改后台默认密码 `Admin@123456`、MySQL `root/root`、`.env` 的 `SITE_SECRET`
2. 删除 `public/install/` 目录
3. 如需真正视频防盗链：nginx `secure_link` 或对象存储私有签名（当前 e/s 签名仅展示层，nginx 静态直出可绕过）
4. 生产建议加 nginx/WAF 层限流
