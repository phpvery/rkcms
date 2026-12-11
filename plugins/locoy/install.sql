-- 火车头采集入库插件 · 系统配置项（在已有站点上执行一次即可）
-- 说明：后台「系统配置」页的 Tab 与字段都来自 ba_config 表。
-- 这里追加「采集配置」分组 + 三个字段。若你的站点是全新安装，复制本文件在 phpMyAdmin 执行。

INSERT IGNORE INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `allow_del`, `weigh`) VALUES
('collect_enable', 'collect', '采集开关', '关闭后 /api/locoy 一律拒绝入库', 'switch', '1', NULL, '', '', 0, 30),
('collect_token', 'collect', '采集 Token', '火车头 POST 时带上 token 参数，或请求头 X-Token', 'string', '', NULL, '', '', 0, 20),
('collect_default_cat', 'collect', '默认分类 ID', '分类名称没匹配上时用这个分类，填分类 ID', 'number', '1', NULL, '', '', 0, 10);

-- 把「采集配置」加进系统配置的 Tab 列表（已存在则跳过）
UPDATE `ba_config`
SET `value` = JSON_ARRAY_APPEND(`value`, '$', JSON_OBJECT('key', 'collect', 'value', '采集配置'))
WHERE `name` = 'config_group'
  AND JSON_SEARCH(`value`, 'one', 'collect', '$[*].key') IS NULL;
