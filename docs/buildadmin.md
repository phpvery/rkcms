# 接 BuildAdmin 做后台

前台已经有了，后台不用写：BuildAdmin 的「一键 CRUD」按表生成增删改查 + 菜单 + 权限节点。

## 1. 装 BuildAdmin

```bash
composer create-project buildadmin/buildadmin duanju-admin
```

装完是又一个 TP8 项目。本项目实际采用的方案：**把 BuildAdmin 整个目录放到 `duanju-tp8/admin/`，用 nginx 挂在同一个域名的 `/admin/` 下**，两份 vendor 各自独立、互不污染（不要把两个项目的 app/vendor 合并，TP 版本和 think-orm 版本会打架）。

nginx 关键点（完整配置见 `README.md`）：

- `/admin/` 静态资源用 `alias` 指向 `admin/public/`，`error_page 404 = @admin_entry` 把接口路径转给后台入口
- `@admin_entry` 里 `fastcgi_param QUERY_STRING s=$uri&$args;`，让 TP 收到 `/admin/index/index` 这类完整路径
- `/api/*` 也要转给后台入口（BuildAdmin 的 token 刷新等接口写死 `/api/...`）
- 后台 SPA 构建时 `VITE_BASE_PATH = './'`，否则资源路径会跑到站点根目录


## 2. 生成 CRUD

后台 → 代码生成器 → 选中 `dj_drama`、`dj_episode`、`dj_card`、`dj_category`，逐表生成。要点：

- **表前缀**：BuildAdmin 默认 `ba_`，本项目用 `dj_`。要么把本仓库表名改成 `ba_`，要么在 `.env` 里设 `PREFIX = dj_`，两边一致即可。
- **主键**：保持 `id` 自增，生成器默认如此。
- **字段注释**：`db/schema.sql` 里已写注释，生成器会直接拿来做表单 label，不用再改。
- `dj_drama.cover`、`dj_episode.play_url`：生成器里设成**文件/图片上传**字段类型。
- 卡号表不再有卡密密码列（card_pwd 已从 dj_card 删除），兑换只认卡号，后台列表展示卡号即可。

生成后跑一遍后台的「生成菜单」，权限节点会自动进 `ba_auth_rule`。

## 3. 上传接 FTP（可选）

BuildAdmin 默认把文件传到本地 `public/storage`。如果视频/封面在别的服务器或要上 OSS，把它的上传驱动换成：

```php
// 在 BuildAdmin 的上传控制器里
$url = app\common\service\ImageUploader::upload($this->request->file('file'));
```

`Ftp`/`ImageUploader` 读的是 `.env` 的 `[FTP]` 段，返回完整 URL，前台 `cover_url()` 对 http 开头的地址会原样输出，不用改模板。

## 4. 清缓存钩子（重要）

前台用 `Cache::remember('home_v1')` 和 `'related:{id}'` 缓存了列表与相关推荐。后台改完剧/集之后要清掉，否则前台看到的是旧数据。

在 BuildAdmin 生成的 `Drama`、`Episode` 控制器的 `edit`/`add`/`del` 成功分支里加：

```php
\think\facade\Cache::delete('home_v1');
\think\facade\Cache::delete('related:' . $id);
```

或者更省事：写一个 TP 事件，挂 `model.drama.updated` / `model.episode.updated` 统一清。

## 5. 后台要用的两个按钮

- **生成卡密**：`dj_card` 列表页加自定义按钮，弹窗选类型和数量，POST 到后台自己的一个 action 里调 `CardService::generate($count, $type)`，把返回的 `card_no` 用列表展示 + 导出 CSV。不做这个按钮也行，直接 `php think card:gen` 更省事。
- **作废整批**：`CardService::voidBatch($batchNo)`，按生成时返回的批次号整批置为 `status=2`。

## 6. 上线前检查

- [ ] 后台默认路径改掉、管理员密码换强密码、`ba_admin_log` 能看登录记录
- [ ] `APP_DEBUG = false`
- [ ] `.env` 里 FTP 密码不进 Git
- [ ] 前台 `config/site.php` 的 `name`、`icp`、`beian` 换成自己的（页面底部会显示 ICP 备案号，国内必须）
- [ ] 卡密列表不要暴露给非管理员
---

## 本机已完成的集成

- 2026-12-10：`C:\phpts2\data\wwwroot\duanju-admin`，站点 `http://admin.localhost/`，`admin/Admin@123456`（该独立站点已于 12-11 删除）
- 2026-12-11：后台整体迁到 `C:\phpts2\data\wwwroot\duanju-tp8\admin`，前台站点 `localhost` 的 nginx 增加 `/admin/` 挂载，访问地址改为 `http://localhost/admin/`
- 库：与前台共用 `duanju`（管理员账号表 `ba_admin` 等也在同一个库）
- 已建模块：`app/admin/controller/dy/{Drama,Episode,Card,Category}.php`、`app/admin/model/dy/*`、`web/src/views/backend/dy/*`
- 权限规则：`ba_admin_rule` 中 4 个 menu（id 93/95/97/99）+ 17 个 button（index/add/edit/del，卡密另有 generate）
- 卡密页：顶部内联工具条（数量/类型/天数）调用 `POST /admin/dy.Card/generate`
- 图片字段相对路径必须带前导 `/`（`fullUrl()` 直接拼域名），否则 `http://localhostdemo/...` 加载失败
- 前端改动后构建（在 `admin/web` 下）：`node node_modules/vite/bin/vite.js build`，再 `Copy-Item dist\* ..\public -Recurse -Force`；`.env.production` 的 `VITE_BASE_PATH` 保持 `'./'`

## 分集批量添加（已实现）

`app/admin/controller/dy/Episode.php::addBatch()`，POST `/admin/dy.Episode/addBatch`：

| 参数 | 说明 |
| --- | --- |
| drama_id | 所属剧集 |
| total_ep | 补到第几集（总集数），1-2000 |
| start_ep | 起始集，默认 1 |
| free_count | 前 N 集免费（`is_free=1`），0 全 VIP |
| play_url | 播放地址：留空 `demo/demo.mp4`；单行可含 `{ep}` 占位；多行按顺序对应，行数必须等于本次新增集数 |

逻辑：`range(start_ep, total_ep)` 逐集生成，已存在的 `ep_no` 自动跳过，标题自动 `第N集`，最后 `insertAll`。
前端页面 `admin/web/src/views/backend/dy/episode/batchForm.vue`，工具栏按钮挂在 `TableHeader` 默认插槽；需要 `dy/episode/addBatch` button 规则，否则接口 403。

## 时长字段

已从 `dj_episode` 表、`schema.sql`/`seed.sql`、前台 `Detail`/`Play` 查询字段、后台表单与 `common.php::duration_text()` 中全部移除。
## 踩坑：FormItem 不要套在 el-form-item 里（选中下拉值「消失」）

弹窗表单写成 `<el-form-item prop="x" label="..."><FormItem .../></el-form-item>` 会嵌套两层 el-form-item：
外层 `__content` 是 flex、内层宽度按内容收缩，下拉框（`w100`，width:100%）会塌成只剩箭头的 44px，
选中值的标签被裁掉，看起来就是「选完剧集/分类，点其他控件后剧名消失」。

正确写法：`label`、`prop` 直接放在 FormItem 上（BuildAdmin 生成代码即如此）：

```vue
<FormItem label="所属剧集" prop="drama_id" v-model="baTable.form.items!.drama_id" type="select" :input-attr="{ content: state.dramaContent }" />
```

剧集/分类这类小列表不必用 remoteSelect：进弹窗时 `getSelectData('/admin/dy.Drama/index','',{limit:999})` 一次性加载成 content 即可。

## 剧集-分集一体化（苹果CMS 式，2026-12-11）

- 剧集添加/编辑弹窗底部「分集视频」文本域：每行一个播放地址，保存时自动编号 1..N、重建 `dj_episode`、回填 `dj_drama_1.total_ep`、按 `free_ep` 自动设置 `is_free`；编辑时通过 `GET /admin/dy.Drama/episodes?id=` 回填。
- 独立「分集管理」页面已从菜单隐藏（`ba_admin_rule` id=95 status=0）；接口 `dy/episode` 仍保留，供批量工具等使用。
- 前台「最新更新」、全部/分类/搜索列表统一按 `updated_at` 倒序；保存剧集自动刷新 `updated_at`。首页数据不再整页缓存。

## 剧集分表（每 5000 部一张，2026-12-11）

- 表：`dj_drama_1`（1–5000）、`dj_drama_2`（5001–10000）…；全局 id 由 `dj_drama_seq.next_id` 分配，插到第 5001 部时自动 `CREATE TABLE ... LIKE dj_drama_1` 并切表。
- 前台服务：`app/common/service/DramaShard.php`（`ensure/nextId/insert/find/update/delete/incViews/select/count/historyList/favoriteList/followList`）；`select()` 把各分表 `UNION ALL` 成一个虚拟表，排序字段必须在子查询字段里。
- 后台镜像：`admin/app/common/library/DramaShard.php`，`prefix()` 写死 `dj_`（后台连接默认前缀是 `ba_`）。
- 后台 `admin/app/admin/controller/dy/Drama.php` 已重写为分表版：列表跨表分页、quickSearch、`d.*, c.name AS category_name`、增删改/同步分集都走服务层；模型 `dy/Drama` 表名固定 `dj_drama_1`。
- 分集 `dj_episode`、`dj_history`、`dj_favorite`、`dj_follow` 不拆表。

## 封面上传（本地 / FTP 由系统配置开关控制，按年月存放）

接口：`POST /admin/dy.Drama/uploadCover`，字段 `file`；上传方式由「系统配置 → 上传配置 → 开启 FTP 远程上传」开关决定，前端只有一个「上传封面」按钮。

- 开关关闭（默认）：写入前台站点 `public/uploads/YYYY/MM/<随机名>.<ext>`，返回 `/uploads/YYYY/MM/<名字>`，前台 nginx 直接可访问
- 开关开启：连接「系统配置 → 上传配置」的 FTP（地址/端口/用户名/密码/图片根目录/访问前缀），在「图片根目录/YYYY/MM」下建目录并上传，返回「访问前缀/YYYY/MM/<名字>」完整地址；未配置或连接失败会在弹窗里给出明确错误
- 配置项落在 `ba_config` 的 `upload` 分组（`upload_ftp_enabled` / `_host` / `_port` / `_user` / `_pass` / `_root` / `_url`），保存后 `get_sys_config()` 自动清缓存生效
- 校验：jpg/jpeg/png/gif/webp，单张 ≤5MB，服务端再校验 mime 前缀 image/
- 表单里可预览当前封面（相对路径自动补域名，http(s) 的完整地址原样显示）

后台前端改动在 `admin/web/src/views/backend/dy/drama/popupForm.vue`（封面一栏：预览 + URL 输入 + 一个「上传封面」按钮），改完按上文 vite 构建并覆盖 `admin/public`。
## 左侧「添加短剧」独立页（2026-12-11）

左侧「短剧管理」下新增「添加短剧」菜单（`ba_admin_rule` id=137，pid=91），点击进入独立页面 `#/admin/dy/drama/add`，不再是弹窗。

- 页面文件：`admin/web/src/views/backend/dy/drama/add.vue`（分类下拉、封面预览+上传、免费集数、类型/状态、分集视频文本域、排序，保存后写入 `dj_drama` 并自动同步 `dj_episode`）
- 菜单规则：path=`dy/drama/add`，name=`dy/drama/add`，component=`/src/views/backend/dy/drama/add.vue`
- 保存成功后跳回「剧集管理」列表并提示「添加成功」；「取消」直接返回列表
- 「剧集管理」页内的「添加」按钮和弹窗仍然保留（与独立页共用 `dy.Drama/add` 接口，字段一致）
- 后台是动态路由：刷新独立页会回「控制台」，从左侧菜单进入即可（所有功能页刷新同理）

## 系统配置新增「缓存与 Redis」

- 入口：常规管理 → 系统配置 → 缓存与 Redis 标签
- 开关「启用 Redis 缓存」保存后下一次请求生效；关闭自动回退文件缓存
- 实现：站点与后台入口在框架初始化后调用根目录 redis_boot.php，从 ba_config(group=redis) 读开关和连接参数

## 模板管理（/admin/theme/index）

- 后台菜单：常规管理 → 模板管理（规则 id=141，`theme/index`）。
- 控制器 `admin/app/admin/controller/Theme.php`：`index` 返回主题列表与当前主题，`switch` 改写前台 `.env` 的 `[THEME] NAME` 并清理模板编译缓存。
- 库 `app/common/library/Theme.php`：主题目录在 `themes/`，后台进程的 root 是 `admin/`，需要向上找项目根；同样 `.env` 也要取项目根那一份（`admin/` 有自己的 `.env` 不能误用）。
- `theme.json` 允许带 UTF-8 BOM，读取时 `ltrim` 掉，避免 `json_decode` 返回 null。
- 内置 `themes/light` 用于演示切换；切回 `default` 即恢复原样式。

## 插件管理（/admin/plugin/index）

- 菜单规则 id=139，`plugin/index`；`menu_type` 必须是 `tab`，否则路由不会注册（点了会静默回 dashboard）。

## 插件开发（收藏 / 追更 / 尾部代码）
- 钩子位置：详情页 {:hook('drama.actions', $drama)}；会员中心 {:hook('account.sections', $user)}；全站页脚由模板底部 hook('layout.footer') 注入。
- 插件目录 plugins/{name}/Plugin.php（class 命名空间 plugins\{name}）、info.json、oute.php、iew/；启用状态存 plugins/enabled.json。
- favorite/follow：按钮走内联 JS etch('/fav/toggle'|'/follow/toggle', POST form)，返回 {code:0|401, data:{active}}；未登录 401 时按钮文案 已收藏/已追更 不变，需登录后操作。
- footercode：后台页 pp/admin/controller/Footercode.php 读写 plugins/footercode/data.json；**后台 Request 全局 filter 会 strip_tags，保存 HTML 必须读原始 php://input（已兼容 JSON 与表单）**。
- 后台插件列表页 system/plugin 只读 plugins/*/info.json；菜单在 常规管理→插件管理 下。
## PHP 8.5 兼容（think-template v3）
- 前台 vendor 已升级 think-template v3.0.0 / think-view v2.0.0；v3 的 Template::fetch() 直接输出、不返回字符串，plugin_view() 已用输出缓冲取回。
- v3 源码里 extend()、parseAttr() 的隐式可空参数在 PHP 8.4+ 会报弃用，已把签名改成 ?callable / ?string；public/index.php 里也加了一行 error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED) 兜底。**执行 composer reinstall topthink/think-template 后这两处补丁会被覆盖，需要重新打。**
- 前台公共函数：hook()、plugin_view() 定义在 pp/common.php。