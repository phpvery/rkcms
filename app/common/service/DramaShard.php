<?php
declare(strict_types=1);

namespace app\common\service;

use RuntimeException;
use think\facade\Db;

/**
 * Drama table sharding: one table per 5000 dramas.
 *
 * dj_drama_1 keeps ids 1-5000, dj_drama_2 keeps 5001-10000, and new shard
 * tables are created on demand. Global auto-increment id lives in dj_drama_seq,
 * cross-shard reads use UNION ALL.
 *
 * NOTE: admin app keeps a mirror copy at app/common/library/DramaShard.php -
 * keep both files in sync.
 */
class DramaShard
{
    public const SHARD_SIZE = 5000;
    public const BASE       = 'drama';

    public static function prefix(): string
    {
        $prefix = config('database.connections.mysql.prefix');
        return $prefix === null ? '' : (string) $prefix;
    }

    public static function table(int $shard): string
    {
        return self::prefix() . self::BASE . '_' . $shard;
    }

    public static function shardOf(int $id): int
    {
        return intdiv($id - 1, self::SHARD_SIZE) + 1;
    }

    /** @return int[] existing shard numbers, ascending */
    public static function shards(): array
    {
        $prefix = self::prefix() . self::BASE . '_';
        $rows   = Db::query('SHOW TABLES');
        $out    = [];
        foreach ($rows as $row) {
            $name = (string) array_values($row)[0];
            if (!str_starts_with($name, $prefix)) {
                continue;
            }
            $n = (int) substr($name, strlen($prefix));
            if ($n > 0) {
                $out[$n] = true;
            }
        }
        $out = array_keys($out);
        sort($out);
        return $out;
    }

    /** Create shard table when missing. */
    public static function ensure(int $shard): void
    {
        if ($shard <= 0 || in_array($shard, self::shards(), true)) {
            return;
        }
        if ($shard === 1) {
            $table = self::table(1);
            Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
  `id`          int unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int unsigned NOT NULL DEFAULT 0,
  `title`       varchar(100) NOT NULL,
  `subtitle`    varchar(200) NOT NULL DEFAULT '',
  `cover`       varchar(255) NOT NULL DEFAULT '',
  `intro`       varchar(1000) NOT NULL DEFAULT '',
  `total_ep`    smallint unsigned NOT NULL DEFAULT 0,
  `is_vip`      tinyint NOT NULL DEFAULT 0,
  `free_ep`     tinyint unsigned NOT NULL DEFAULT 3,
  `views`       int unsigned NOT NULL DEFAULT 0,
  `sort`        int NOT NULL DEFAULT 0,
  `status`      tinyint NOT NULL DEFAULT 1,
  `created_at`  int unsigned NOT NULL DEFAULT 0,
  `updated_at`  int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_cat`   (`category_id`, `status`, `sort`),
  KEY `idx_sort`  (`status`, `sort`, `id`),
  KEY `idx_title` (`title`(20))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='drama shard 1'");
            return;
        }
        $shards = self::shards();
        if (!$shards) {
            self::ensure(1);
            $shards = [1];
        }
        $from = self::table($shards[0]);
        $new  = self::table($shard);
        Db::execute("CREATE TABLE IF NOT EXISTS `{$new}` LIKE `{$from}`");
        Db::execute("ALTER TABLE `{$new}` COMMENT = 'drama shard {$shard}'");
    }

    /** Next global id with MySQL named lock. */
    public static function nextId(): int
    {
        $lock = Db::query('SELECT GET_LOCK(?, 5) AS l', ['rkcms_drama_id']);
        if (empty($lock[0]['l'])) {
            throw new RuntimeException('系统繁忙，请稍后再试');
        }
        try {
            $max = 0;
            foreach (self::shards() as $n) {
                $max = max($max, (int) Db::table(self::table($n))->max('id'));
            }
            $seq  = Db::table(self::prefix() . 'drama_seq')->where('id', 1)->value('next_id');
            $next = max((int) $seq, $max + 1);
            Db::execute(
                'INSERT INTO `' . self::prefix() . 'drama_seq` (`id`, `next_id`) VALUES (1, ?) ON DUPLICATE KEY UPDATE `next_id` = ?',
                [$next + 1, $next + 1]
            );
            return $next;
        } finally {
            Db::execute('SELECT RELEASE_LOCK(?)', ['rkcms_drama_id']);
        }
    }

    public static function insert(array $data): int
    {
        $id = (int) ($data['id'] ?? 0);
        if ($id <= 0) {
            $id = self::nextId();
        }
        $data['id'] = $id;
        $table = self::table(self::shardOf($id));
        self::ensure(self::shardOf($id));
        Db::table($table)->insert($data);
        return $id;
    }

    public static function find(int $id, string $fields = 'd.*', string $joins = ''): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $table = self::table(self::shardOf($id));
        self::ensure(self::shardOf($id));
        $rows = Db::query("SELECT {$fields} FROM `{$table}` d {$joins} WHERE d.id = ? LIMIT 1", [$id]);
        return $rows ? $rows[0] : null;
    }

    public static function update(int $id, array $data): int
    {
        if ($id <= 0) {
            return 0;
        }
        return (int) Db::table(self::table(self::shardOf($id)))->where('id', $id)->update($data);
    }

    public static function delete(int $id): int
    {
        if ($id <= 0) {
            return 0;
        }
        return (int) Db::table(self::table(self::shardOf($id)))->where('id', $id)->delete();
    }

    public static function incViews(int $id): void
    {
        if ($id > 0) {
            Db::table(self::table(self::shardOf($id)))->where('id', $id)->inc('views')->update();
        }
    }

    /**
     * Cross-shard select.
     * $where keys: status, category_id, kw (title/subtitle LIKE), exclude_id, ids[]
     * @return array<int, array<string, mixed>>
     */
    public static function select(
        array $where,
        string $order = 'd.updated_at DESC, d.id DESC',
        int $offset = 0,
        ?int $limit = null,
        string $fields = 'd.*',
        string $joins = ''
    ): array {
        $shards = self::shards();
        if (!$shards) {
            return [];
        }
        // 排序引用的列必须出现在子查询里，否则 UNION 外层 ORDER BY 会报 Unknown column
        if (strpos($fields, '*') === false && preg_match_all('/([a-zA-Z0-9_]+)\s+(?:ASC|DESC)/i', $order, $m)) {
            $list = array_map('trim', explode(',', $fields));
            foreach ($m[1] as $col) {
                $hit = false;
                foreach ($list as $c) {
                    if (preg_match('/\b' . preg_quote($col, '/') . '\b/i', $c)) {
                        $hit = true;
                        break;
                    }
                }
                if (!$hit) {
                    $list[] = 'd.' . $col;
                }
            }
            $fields = implode(',', $list);
        }
        $parts = [];
        $binds = [];
        foreach ($shards as $n) {
            [$sql, $b] = self::whereSql($where);
            $parts[] = "(SELECT {$fields} FROM `" . self::table($n) . "` d {$joins} WHERE {$sql})";
            $binds   = array_merge($binds, $b);
        }
        $outer = 'SELECT * FROM (' . implode(' UNION ALL ', $parts) . ') u ORDER BY ' . self::outerOrder($order);
        if ($limit !== null) {
            $outer .= ' LIMIT ' . max(0, $offset) . ',' . max(0, $limit);
        }
        return Db::query($outer, $binds);
    }

    public static function count(array $where): int
    {
        $shards = self::shards();
        if (!$shards) {
            return 0;
        }
        $parts = [];
        $binds = [];
        foreach ($shards as $n) {
            [$sql, $b] = self::whereSql($where);
            $parts[] = "(SELECT COUNT(*) AS c FROM `" . self::table($n) . "` d WHERE {$sql})";
            $binds   = array_merge($binds, $b);
        }
        $sum = Db::query('SELECT SUM(c) AS c FROM (' . implode(' UNION ALL ', $parts) . ') x', $binds);
        return (int) ($sum[0]['c'] ?? 0);
    }

    /** Watch history joined with sharded dramas. */
    public static function historyList(int $uid, int $limit = 20): array
    {
        $h      = self::prefix() . 'history';
        $parts  = [];
        $binds  = [];
        foreach (self::shards() as $n) {
            $parts[] = "(SELECT d.id,d.title,d.cover,d.total_ep,d.is_vip,h.ep_no,h.updated_at FROM `{$h}` h JOIN `"
                . self::table($n) . "` d ON d.id = h.drama_id WHERE h.user_id = ? AND d.status = 1)";
            $binds[] = $uid;
        }
        if (!$parts) {
            return [];
        }
        return Db::query('SELECT * FROM (' . implode(' UNION ALL ', $parts) . ') u ORDER BY u.updated_at DESC LIMIT ' . max(1, $limit), $binds);
    }

    /** Favorites joined with sharded dramas. */
    public static function favoriteList(int $uid, int $limit = 20): array
    {
        $t     = self::prefix() . 'favorite';
        $parts = [];
        $binds = [];
        foreach (self::shards() as $n) {
            $parts[] = "(SELECT d.id,d.title,d.cover,d.total_ep,d.is_vip,f.created_at FROM `{$t}` f JOIN `"
                . self::table($n) . "` d ON d.id = f.drama_id WHERE f.user_id = ? AND d.status = 1)";
            $binds[] = $uid;
        }
        if (!$parts) {
            return [];
        }
        return Db::query('SELECT * FROM (' . implode(' UNION ALL ', $parts) . ') u ORDER BY u.created_at DESC LIMIT ' . max(1, $limit), $binds);
    }

    /** Follows joined with sharded dramas. */
    public static function followList(int $uid, int $limit = 20): array
    {
        $t     = self::prefix() . 'follow';
        $parts = [];
        $binds = [];
        foreach (self::shards() as $n) {
            $parts[] = "(SELECT d.id,d.title,d.cover,d.total_ep,d.is_vip,f.created_at FROM `{$t}` f JOIN `"
                . self::table($n) . "` d ON d.id = f.drama_id WHERE f.user_id = ? AND d.status = 1)";
            $binds[] = $uid;
        }
        if (!$parts) {
            return [];
        }
        return Db::query('SELECT * FROM (' . implode(' UNION ALL ', $parts) . ') u ORDER BY u.created_at DESC LIMIT ' . max(1, $limit), $binds);
    }

    /** @return array{0: string, 1: array<int, mixed>} */
    private static function whereSql(array $where): array
    {
        $sql   = ['1=1'];
        $binds = [];
        if (isset($where['status'])) {
            $sql[]   = 'd.status = ?';
            $binds[] = (int) $where['status'];
        }
        if (isset($where['is_vip'])) {
            $sql[]   = 'd.is_vip = ?';
            $binds[] = (int) $where['is_vip'];
        }
        if (!empty($where['updated_between']) && is_array($where['updated_between'])) {
            $sql[]   = 'd.updated_at BETWEEN ? AND ?';
            $binds[] = (int) ($where['updated_between'][0] ?? 0);
            $binds[] = (int) ($where['updated_between'][1] ?? PHP_INT_MAX);
        }
        if (!empty($where['category_id'])) {
            $sql[]   = 'd.category_id = ?';
            $binds[] = (int) $where['category_id'];
        }
        if (!empty($where['exclude_id'])) {
            $sql[]   = 'd.id <> ?';
            $binds[] = (int) $where['exclude_id'];
        }
        if (!empty($where['ids']) && is_array($where['ids'])) {
            $ids = array_map('intval', $where['ids']);
            if ($ids) {
                $sql[] = 'd.id IN (' . implode(',', $ids) . ')';
            }
        }
        if (isset($where['kw']) && $where['kw'] !== '') {
            $sql[]   = '(d.title LIKE ? OR d.subtitle LIKE ?)';
            $like    = '%' . str_replace(['%', '_'], ['\\%', '\\_'], (string) $where['kw']) . '%';
            $binds[] = $like;
            $binds[] = $like;
        }
        return [implode(' AND ', $sql), $binds];
    }

    private static function outerOrder(string $order): string
    {
        return (string) preg_replace('/\bd\./', 'u.', $order);
    }
}
