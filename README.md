# RKCMS · 短剧站系统

基于 **ThinkPHP 8** 的轻量短剧站：前台 SSR（think-template 双主题、横竖屏模板）+ **BuildAdmin** 后台（Vue3 + Element Plus），开箱带安装向导、会员/卡密、剧集分表、插件体系与火车头采集接口。

[![PHP](https://img.shields.io/badge/PHP-%E2%89%A58.0-777bb4)](https://www.php.net/)
[![ThinkPHP](https://img.shields.io/badge/ThinkPHP-8.x-6b9c37)](https://www.thinkphp.cn/)
[![License](https://img.shields.io/badge/License-MIT-blue)](LICENSE)

## 截图

| 前台首页 | 短剧详情 |
| --- | --- |
| ![首页](docs/screenshots/home.png) | ![详情](docs/screenshots/detail.png) |

| 竖屏播放（会员墙） | 会员中心 |
| --- | --- |
| ![播放](docs/screenshots/play.png) | ![会员](docs/screenshots/vip.png) |

| 横图模板详情 | 后台剧集管理 |
| --- | --- |
| ![横图](docs/screenshots/detail-landscape.png) | ![后台](docs/screenshots/admin-drama.png) |

| 安装向导 |
| --- |
| ![安装](docs/screenshots/install.png) |

## 功能

- **前台**：首页推荐/热播榜、分类筛选、搜索、详情、竖屏 HLS/mp4 播放、会员墙（免费集 + 后续需会员）、会员中心
- **内容模板**：分类可选竖图 / 横图模板，详情页自动切换布局
- **会员**：月卡 / 年卡 / 永久会员；卡密批量生成与兑换（卡号 + 事务锁）；充值记录
- **账号**：注册 / 登录 / 签到；注册即送会员天数；登录与注册可分别开启验证码
- **数据**：剧集每 5000 部一张表（`dj_drama_1`、`dj_drama_2`…），满 5000 自动建新表，单表稳定
- **后台**：BuildAdmin；剧集带分集清单一次性维护、封面本地上传/FTP 上传、卡密管理、系统配置（验证码 / 上传 / Redis / 采集）
- **插件**：收藏、追更、页脚代码；启用/停用即生效
- **采集**：火车头入库 API（token 校验 + 限流 + 日志），按标题去重更新
- **主题**：`themes/` 下多套前台主题，后台「模板管理」一键切换

## 环境要求

| 组件 | 版本 |
| --- | --- |
| PHP | 8.0+（推荐 8.2/8.3），需 pdo_mysql、mbstring、json、session、fileinfo（建议 gd、ftp、redis） |
| MySQL | 5.7+ / 8.x |
| Composer | 2.x |
| Node.js | 18+（仅重新构建后台前端时需要，仓库已带构建产物） |
| Nginx | 任意现代版本（Apache 需自行写 rewrite） |

## 快速开始

```bash
# 1. 安装 PHP 依赖（前台 + 后台）
composer install
cd admin && composer install && cd ..

# 2. 复制配置
cp .env.example .env          # 修改数据库账号、SITE_SECRET
cp admin/.env-example admin/.env  # 修改数据库账号

# 3. 浏览器打开安装向导
#    http://your-site/install/  —— 填数据库，导入演示数据，写 .env，生成测试卡
#    完成后建议删除 public/install 目录

# 4. 初始化后台
#    http://your-site/admin/  按提示完成 BuildAdmin 初始化（数据库同名、前缀 ba_），设置管理员账号

# 5. 可选：重新构建后台前端
cd admin/web && pnpm install && pnpm run build   # 产物需要同步到 admin/public
```

默认演示账号（安装时可改）：前台 `demo / pass123`，后台初始账号由 BuildAdmin 初始化时设置（开源演示环境默认 `admin / Admin@123456`，**上线前必须修改**）。

### Nginx 参考配置

```nginx
server {
    listen 80;
    server_name your-site.com;
    root /path/to/rkcms/public;
    index index.php;

    # 站内路由：支持 /drama/1、/play/1/3 这类路径
    location / {
        try_files $uri $uri/ /index.php$is_args$args;
    }

    # 后台（BuildAdmin 单独入口，静态资源也在这里）
    location /admin {
        alias /path/to/rkcms/admin/public;
        index index.php;
        try_files $uri $uri/ /admin/index.php$is_args$args;
        location ~ \.php($|/) {
            fastcgi_pass 127.0.0.1:9000;
            include fastcgi_params;
            fastcgi_param SCRIPT_FILENAME $request_filename;
            fastcgi_param PATH_INFO $fastcgi_path_info;
        }
    }

    location ~ \.php($|/) {
        fastcgi_pass 127.0.0.1:9000;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param PATH_INFO $fastcgi_path_info;
    }

    # 上传目录禁止执行脚本
    location ^~ /uploads/ { location ~ \.php($|/) { return 403; } }
    location ^~ /storage/ {
        alias /path/to/rkcms/admin/public/storage/;
        location ~ \.php($|/) { return 403; }
    }
}
```

## 目录结构

```
app/
  index/         前台：Index / Browse / Detail / Play / Account / Recharge
  admin/         后台自定义控制器（dy.Category、dy.Drama、dy.Episode、dy.Card…）
  common/        公共库：DramaShard（分表）、CardService、VipService、Theme、Plugin、VideoUrl…
  command/       card:gen 卡密生成命令
admin/           BuildAdmin 后台（app + public 构建产物 + web 前端源码）
themes/          前台主题（default：竖图；light：浅色演示）
plugins/         插件（favorite / follow / footercode / locoy）
database/        schema.sql、seed.sql
docs/            部署运维、后台定制、采集、安全审计
public/install/  一键安装向导
```

## 数据分表

剧集主表按 5000 条拆分：`dj_drama_1` 存 1–5000，`dj_drama_2` 存 5001–10000……写入时由 `app/common/service/DramaShard.php` 通过 `dj_drama_seq` + MySQL 命名锁分配全局 ID 并自动建表；查询用 `UNION ALL` 子查询 + 外层排序，接口对上层保持单表语义。分集（`dj_episode`）仍单表。

```bash
# 查看分表
SELECT table_name FROM information_schema.tables WHERE table_name LIKE 'dj_drama_%';
# 查看当前序号
SELECT next_id FROM dj_drama_seq;
```

## 采集接口（火车头）

`POST /api/locoy`，参数 `token`（或请求头 `X-Token`）+ `data`（表单字段），`episodes` 传 JSON 数组。详见 [docs/locoy.md](docs/locoy.md)。Token 在后台「系统配置 → 采集配置」查看/修改。

## 安全清单（上线前）

- 修改后台默认账号、数据库弱口令、`SITE_SECRET`、采集 Token
- 删除 `public/install/` 与项目根 `install.lock` 之外的多余安装文件；后台 `admin/install.lock` 保留
- Nginx 按上面配置：`/uploads/`、`/storage/` 禁止执行 PHP；建议再加 `server_tokens off` 与安全响应头
- Redis 只监听 `127.0.0.1`，设置密码
- 视频做防盗链（nginx `secure_link` 或对象存储私有签名）；演示素材仅用于占位
- 全站建议再套一层限流 / WAF；后台可限制 IP 访问

## 文档

- [部署与运维（PHPStudy / PHPTS / php -S）](docs/operations.md)
- [后台（BuildAdmin）定制说明](docs/buildadmin.md)
- [火车头采集接口](docs/locoy.md)
- [安全审计记录](docs/security-audit.md)

## 致谢

- [ThinkPHP](https://github.com/top-think/framework) · [think-template](https://github.com/top-think/think-template)
- [BuildAdmin](https://github.com/wonderful-code/buildadmin)
- HLS 播放基于 [hls.js](https://github.com/video-dev/hls.js)

## License

[MIT](LICENSE) © 2026 RKCMS

> 演示剧名、封面与视频均为占位素材，请自行替换为有版权的内容；本项目不提供任何影视资源。
