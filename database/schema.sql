-- 短剧站数据结构（MySQL 5.7+ / 8.0，utf8mb4）
-- 表前缀 dj_ ，在 config/database.php 里设置 'prefix' => 'dj_'
-- 时间字段统一 int 存时间戳（ThinkPHP autoWriteTimestamp = 'int'）

SET NAMES utf8mb4;

-- 分类
CREATE TABLE IF NOT EXISTS `dj_category` (
  `id`     int unsigned NOT NULL AUTO_INCREMENT,
  `name`   varchar(32) NOT NULL,
  `sort`   int NOT NULL DEFAULT 0,
  `tpl`    varchar(20) NOT NULL DEFAULT '' COMMENT '模板：空=竖图 landscape=横图',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1 显示 0 隐藏',
  PRIMARY KEY (`id`),
  KEY `idx_status_sort` (`status`, `sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='分类';

-- 短剧（分表：dj_drama_1 存 id 1-5000，5001 起自动建 dj_drama_2 …）
CREATE TABLE IF NOT EXISTS `dj_drama_1` (
  `id`          int unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int unsigned NOT NULL DEFAULT 0,
  `title`       varchar(100) NOT NULL,
  `subtitle`    varchar(200) NOT NULL DEFAULT '' COMMENT '一句话卖点',
  `cover`       varchar(255) NOT NULL DEFAULT '' COMMENT '相对路径，输出时拼 CDN/FTP 域名',
  `intro`       varchar(1000) NOT NULL DEFAULT '',
  `total_ep`    smallint unsigned NOT NULL DEFAULT 0,
  `is_vip`      tinyint NOT NULL DEFAULT 0 COMMENT '0 免费 1 会员专享',
  `free_ep`     tinyint unsigned NOT NULL DEFAULT 3 COMMENT '免费试看集数',
  `views`       int unsigned NOT NULL DEFAULT 0,
  `sort`        int NOT NULL DEFAULT 0 COMMENT '越大越前',
  `status`      tinyint NOT NULL DEFAULT 1 COMMENT '1 上架 0 下架',
  `created_at`  int unsigned NOT NULL DEFAULT 0,
  `updated_at`  int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_cat`  (`category_id`, `status`, `sort`),
  KEY `idx_sort` (`status`, `sort`, `id`),
  KEY `idx_title` (`title`(20))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='短剧分表1';

-- 剧集
CREATE TABLE IF NOT EXISTS `dj_episode` (
  `id`       int unsigned NOT NULL AUTO_INCREMENT,
  `drama_id` int unsigned NOT NULL,
  `ep_no`    smallint unsigned NOT NULL,
  `title`    varchar(100) NOT NULL DEFAULT '',
  `play_url` varchar(500) NOT NULL DEFAULT '' COMMENT 'm3u8 相对地址',
  `is_free`  tinyint NOT NULL DEFAULT 0,
  `views`    int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_drama_ep` (`drama_id`, `ep_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='剧集';

-- 用户
CREATE TABLE IF NOT EXISTS `dj_user` (
  `id`            int unsigned NOT NULL AUTO_INCREMENT,
  `username`      varchar(32) NOT NULL,
  `password`      varchar(255) NOT NULL DEFAULT '',
  `nickname`      varchar(32) NOT NULL DEFAULT '',
  `avatar`        varchar(255) NOT NULL DEFAULT '',
  `vip_expire_at` int unsigned NOT NULL DEFAULT 0 COMMENT '会员到期时间戳，0 为从未开通',
  `vip_forever`   tinyint NOT NULL DEFAULT 0 COMMENT '1=永久会员，不受到期时间限制',
  `last_login_at` int unsigned NOT NULL DEFAULT 0,
  `last_login_ip` varchar(46) NOT NULL DEFAULT '',
  `status`        tinyint NOT NULL DEFAULT 1,
  `created_at`    int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户';

-- 卡密（包月/包年）
CREATE TABLE IF NOT EXISTS `dj_card` (
  `id`         int unsigned NOT NULL AUTO_INCREMENT,
  `batch_no`   varchar(32) NOT NULL DEFAULT '' COMMENT '批次号，便于整批作废',
  `card_no`    varchar(32) NOT NULL COMMENT '卡号（兑换只认卡号）',
  `type`       tinyint NOT NULL COMMENT '1 月卡 2 年卡 3 永久卡',
  `days`       smallint unsigned NOT NULL COMMENT '充值天数',
  `status`     tinyint NOT NULL DEFAULT 0 COMMENT '0 未用 1 已用 2 作废',
  `used_by`    int unsigned NOT NULL DEFAULT 0,
  `used_at`    int unsigned NOT NULL DEFAULT 0,
  `expire_at`  int unsigned NOT NULL DEFAULT 0 COMMENT '卡密本身有效期，0 不限',
  `created_at` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_card_no` (`card_no`),
  KEY `idx_batch` (`batch_no`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='充值卡密';

-- 充值流水
CREATE TABLE IF NOT EXISTS `dj_card_log` (
  `id`            int unsigned NOT NULL AUTO_INCREMENT,
  `user_id`       int unsigned NOT NULL,
  `card_id`       int unsigned NOT NULL,
  `card_no`       varchar(32) NOT NULL DEFAULT '',
  `type`          tinyint NOT NULL DEFAULT 1,
  `days`          smallint unsigned NOT NULL DEFAULT 0,
  `before_expire` int unsigned NOT NULL DEFAULT 0,
  `after_expire`  int unsigned NOT NULL DEFAULT 0,
  `ip`            varchar(46) NOT NULL DEFAULT '',
  `created_at`    int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='卡密充值流水';

-- 观看记录
CREATE TABLE IF NOT EXISTS `dj_history` (
  `id`         int unsigned NOT NULL AUTO_INCREMENT,
  `user_id`    int unsigned NOT NULL,
  `drama_id`   int unsigned NOT NULL,
  `ep_id`      int unsigned NOT NULL DEFAULT 0,
  `ep_no`      smallint unsigned NOT NULL DEFAULT 1,
  `position`   int unsigned NOT NULL DEFAULT 0 COMMENT '进度秒',
  `updated_at` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_drama` (`user_id`, `drama_id`),
  KEY `idx_user_time` (`user_id`, `updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='观看记录';

-- 收藏
CREATE TABLE IF NOT EXISTS `dj_favorite` (
  `id`         int unsigned NOT NULL AUTO_INCREMENT,
  `user_id`    int unsigned NOT NULL,
  `drama_id`   int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_drama` (`user_id`, `drama_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='收藏';

-- 追更
CREATE TABLE IF NOT EXISTS `dj_follow` (
  `id`         int unsigned NOT NULL AUTO_INCREMENT,
  `user_id`    int unsigned NOT NULL,
  `drama_id`   int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_drama` (`user_id`, `drama_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='追更';
-- 短剧分表全局自增序号（dj_drama_1 / dj_drama_2 … 共用）
CREATE TABLE IF NOT EXISTS `dj_drama_seq` (
  `id`      tinyint unsigned NOT NULL DEFAULT 1 COMMENT '固定 1',
  `next_id` bigint unsigned NOT NULL DEFAULT 1 COMMENT '下一部短剧 id',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='短剧分表序号';
