<?php
declare(strict_types=1);

namespace app\common\service;

use think\facade\Db;

/**
 * 会员有效期计算。
 *
 * 规则：续费从「当前到期时间」往后加；已经过期的用户从现在开始算。
 * 这样连续充两张月卡 = 60 天，不会因为充值当天不生效而少一天。
 *
 * 永久会员用独立的 vip_forever 标记，不再往 vip_expire_at 上塞超大时间戳——
 * 既不会和「0 = 未开通」冲突，也不会在续费加法里溢出。
 */
class VipService
{
    /** 会员到期时间戳（0 表示从未开通） */
    public static function expireAt(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        return (int) Db::name('user')->where('id', $userId)->value('vip_expire_at');
    }

    public static function isVip(?int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }
        $user = Db::name('user')->field('vip_expire_at,vip_forever')->where('id', $userId)->find();
        if (!$user) {
            return false;
        }
        return (int) $user['vip_forever'] === 1 || (int) $user['vip_expire_at'] > time();
    }

    /**
     * 延长会员，返回 [before, after]。调用方负责事务。
     * 已经是永久会员时原样返回，不再叠加。
     */
    public static function extend(int $userId, int $days): array
    {
        $user = Db::name('user')->where('id', $userId)->lock(true)->find();
        if (!$user) {
            throw new \RuntimeException('用户不存在');
        }

        $before = (int) $user['vip_expire_at'];
        if ((int) $user['vip_forever'] === 1) {
            return [$before, $before];
        }

        $after = max($before, time()) + max(1, $days) * 86400;

        Db::name('user')->where('id', $userId)->update(['vip_expire_at' => $after]);

        return [$before, $after];
    }

    /**
     * 开通永久会员，返回 [before, after]（after 恒为 after 的到期时间戳，展示时按永久处理）。
     */
    public static function grantForever(int $userId): array
    {
        $user = Db::name('user')->where('id', $userId)->lock(true)->find();
        if (!$user) {
            throw new \RuntimeException('用户不存在');
        }

        $before = (int) $user['vip_expire_at'];
        Db::name('user')->where('id', $userId)->update(['vip_forever' => 1]);

        return [$before, max($before, time())];
    }

    /** 展示文案：2026-12-31 到期 / 永久会员 / 未开通 */
    public static function text(int $expireAt, bool $forever = false): string
    {
        if ($forever) {
            return '永久会员';
        }
        if ($expireAt <= time()) {
            return '未开通';
        }
        return date('Y-m-d', $expireAt) . ' 到期';
    }
}
