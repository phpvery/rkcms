-- 演示数据：分类 + 一部示例短剧
INSERT INTO `dj_category` (`id`, `name`, `sort`, `status`) VALUES
(1, '都市', 90, 1),
(2, '古装', 80, 1),
(3, '悬疑', 70, 1),
(4, '甜宠', 60, 1),
(5, '逆袭', 50, 1),
(6, '战神', 40, 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `dj_drama_1`
(`id`, `category_id`, `title`, `subtitle`, `cover`, `intro`, `total_ep`, `is_vip`, `free_ep`, `views`, `sort`, `status`, `created_at`, `updated_at`)
VALUES
(1, 1, '示例：重回 1998', '一觉醒来，他回到了命运转折的那一天',
 '/demo/cover-1.webp', '示例数据，用来验证首页与播放页渲染是否正常。真实封面由后台上传到 FTP 后回填相对路径。',
 12, 1, 3, 1280, 100, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP())
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

INSERT INTO `dj_episode` (`drama_id`, `ep_no`, `title`, `play_url`, `is_free`) VALUES
(1, 1, '第1集', 'demo/demo.mp4', 0),
(1, 2, '第2集', 'demo/demo.mp4', 0),
(1, 3, '第3集', 'demo/demo.mp4', 0),
(1, 4, '第4集', 'demo/demo.mp4', 0),
(1, 5, '第5集', 'demo/demo.mp4', 0),
(1, 6, '第6集', 'demo/demo.mp4', 0),
(1, 7, '第7集', 'demo/demo.mp4', 0),
(1, 8, '第8集', 'demo/demo.mp4', 0),
(1, 9, '第9集', 'demo/demo.mp4', 0),
(1, 10, '第10集', 'demo/demo.mp4', 0),
(1, 11, '第11集', 'demo/demo.mp4', 0),
(1, 12, '第12集', 'demo/demo.mp4', 0)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- 分表序号从已有最大 id 续上
INSERT INTO `dj_drama_seq` (`id`, `next_id`) SELECT 1, COALESCE(MAX(`id`), 0) + 1 FROM `dj_drama_1` ON DUPLICATE KEY UPDATE `next_id` = VALUES(`next_id`);
