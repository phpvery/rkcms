# 火车头采集入库（插件 locoy）

采集器（火车头 / 帝国、WP 的采集插件同理）通过 HTTP POST 把一部剧和它的分集写进 `dj_drama` / `dj_episode`，
按标题去重：同名剧默认更新（分集整体覆盖），不会重复新增。

## 1. 后台开启与配置

后台 → `常规管理 → 系统配置 → 采集配置`（`/admin/#/routine/config?group=collect`）：

| 配置项 | 说明 |
|---|---|
| 采集开关 (`collect_enable`) | 关闭后接口返回 503 |
| 采集 Token (`collect_token`) | 安装时自动生成（`lk_` 开头），火车头里填这个 |
| 默认分类 ID (`collect_default_cat`) | 请求不带分类时用这个分类 |

## 2. 接口

```
POST /api/locoy
Content-Type: application/json   或   application/x-www-form-urlencoded
```

鉴权：参数 `token`，或请求头 `X-Token`（与后台 Token 一致）。

### 参数

| 参数 | 必填 | 说明 |
|---|---|---|
| `title` | 是 | 剧名，去重键 |
| `category_id` / `cid` | 否 | 分类 ID；也可用 `category` 传分类名 |
| `cover` / `pic` / `cover_url` | 否 | 封面地址（`//` 开头会自动补 `https:`） |
| `subtitle` / `sub` | 否 | 副标题 |
| `intro` / `content` | 否 | 剧情简介 |
| `is_vip` | 否 | 1 = 会员专享，0 = 免费（默认 0） |
| `free_ep` | 否 | 会员剧前 N 集免费（默认 3） |
| `status` | 否 | 1 上架（默认 1）；0/下架 = 隐藏 |
| `episodes` | 否 | JSON 数组 `[{"title":"第1集","url":"http://..."}]`，元素也可是纯地址字符串 |
| `playlist` | 否 | 多行文本，每行 `标题|地址`（也认 `\t`、`#` 分隔），每行一集 |
| `update` | 否 | 0 = 同名剧已存在时跳过（默认 1 更新） |

`episodes` 与 `playlist` 二选一；分集地址要是能直接播放的 mp4 / m3u8 直链。

### 返回

```json
{"code":1,"msg":"入库成功（新建）","data":{"drama_id":19,"title":"剧名","episodes":3,"created":true,"url":"/drama/19"}}
```

失败时 `code=0`，并带 `msg`（HTTP 状态 400/401/403/500/503）。

## 3. 火车头配置步骤

1. 火车头 → 采集 → **发布模块** → 新建 / 编辑模块，选「通用 POST（自定义参数）」。
2. 接口地址：`http://你的域名/api/locoy`
3. 提交方式 POST，编码 UTF-8。
4. 提交参数（左边参数名，右边标签）：

```
token=你的采集Token
title=【标题】
category_id=1
cover=【封面图地址】
subtitle=【副标题】
intro=【剧情简介】
is_vip=0
free_ep=3
status=1
playlist=【分集多行文本】
```

`playlist` 最省事的方式：在火车头里用「多值」或「循环标签」拼出这样的多行文本，每行一集：

```
第1集|http://cdn.example.com/1.mp4
第2集|http://cdn.example.com/2.mp4
```

5. 成功判断：返回内容里包含 `"code":1`（或 `入库成功`）即成功；`Token 不正确` 检查 Token。

如果采集器更方便发 JSON，把整个剧信息拼成 JSON 放 `episodes` 数组提交也行。

## 4. 手动测试

```bash
curl -X POST http://localhost/api/locoy   -H "Content-Type: application/json"   -d '{
    "token":"后台里的采集Token",
    "title":"测试剧",
    "category_id":1,
    "cover":"http://localhost/demo/cover-1.webp",
    "subtitle":"副标题",
    "intro":"简介",
    "is_vip":1,
    "free_ep":1,
    "status":1,
    "episodes":[
      {"title":"第1集","url":"http://localhost/demo/demo.mp4"},
      {"title":"第2集","url":"http://localhost/demo/demo.mp4"}
    ]
  }'
```

自检：浏览器打开 `http://你的域名/api/locoy?token=xxx` 返回 `{"code":1,"msg":"locoy receiver ok"}` 即接口通。

## 5. 去重与更新

- 以 `title` 精确匹配：存在则更新（封面/简介/分类/会员设置），分集**整体删除重建**。
- `update=0` 时同名剧直接跳过，返回 `已存在，跳过`。

## 6. 日志

每次请求写一行 JSON 到 `plugins/locoy/log/locoy-YYYYMMDD.log`（不含 Token），排查时先看这里。

## 7. 常见问题

| 现象 | 原因 |
|---|---|
| HTTP 401 `Token 不正确` | 后台 Token 与请求不一致（或改动后没保存） |
| HTTP 503 `采集开关已关闭` | 后台「采集开关」关着 |
| HTTP 500 `未配置采集 Token` | 后台 Token 为空，先去保存一次 |
| `分类不存在或未启用` | `category_id` 填错，或该分类 status=0 |
| 入库成功但前台 404 | `status=0` 被隐藏；或分类模板/路由问题 |
| 分集播放不了 | 地址不是直链（网页地址需先解析出 m3u8/mp4） |

> 安全建议：Token 相当于写库口令，不要外传；接口只做入库，不提供删除能力；需要限制来源时可在 Nginx 对 `/api/locoy` 加 allow/deny。
