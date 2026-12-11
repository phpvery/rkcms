<?php
declare(strict_types=1);

namespace app\common\service;

use think\facade\Db;

/**
 * 卡密：包月 / 包年。
 *
 * 只认卡号，不再需要卡密密码（密码由业务方与卡号分开两个字段发给用户，
 * 既没有安全性收益，兑换时还要多填一个框）。
 *
 * 兑换的关键在并发——同一张卡被两个请求同时提交时，
 * 必须靠「事务 + SELECT ... FOR UPDATE」把卡锁住，
 * 否则会出现一次充值、两次加时长。
 */
class CardService
{
    public const TYPE_MONTH   = 1;   // 月卡
    public const TYPE_YEAR    = 2;   // 年卡
    public const TYPE_FOREVER = 3;   // 永久卡

    // 去掉 0/O/1/I/L 这类容易抄错的字符
    private const CHARSET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public static function days(int $type): int
    {
        return match ($type) {
            self::TYPE_YEAR    => 365,
            self::TYPE_FOREVER => 0,
            default            => 30,
        };
    }

    public static function typeName(int $type): string
    {
        return match ($type) {
            self::TYPE_YEAR    => '年卡',
            self::TYPE_FOREVER => '永久卡',
            default            => '月卡',
        };
    }

    /**
     * 兑换卡密。
     *
     * @return array{expire_at:int, days:int, type:int}
     */
    public static function redeem(int $userId, string $cardNo, string $ip = ''): array
    {
        $cardNo = strtoupper(trim($cardNo));

        if ($cardNo === '') {
            throw new \RuntimeException('请输入卡号');
        }

        Db::startTrans();
        try {
            $card = Db::name('card')->where('card_no', $cardNo)->lock(true)->find();
            if (!$card) {
                throw new \RuntimeException('卡号不存在');
            }
            if ((int) $card['status'] === 1) {
                throw new \RuntimeException('这张卡已经被使用了');
            }
            if ((int) $card['status'] === 2) {
                throw new \RuntimeException('这张卡已作废');
            }
            if ((int) $card['expire_at'] > 0 && (int) $card['expire_at'] < time()) {
                throw new \RuntimeException('这张卡已过期');
            }

            $user = Db::name('user')->where('id', $userId)->lock(true)->find();
            if ((int) ($user['vip_forever'] ?? 0) === 1 && (int) $card['type'] !== self::TYPE_FOREVER) {
                throw new \RuntimeException('你已是永久会员，无需再充值');
            }

            if ((int) $card['type'] === self::TYPE_FOREVER) {
                [$before, $after] = VipService::grantForever($userId);
                $days = 0;
            } else {
                [$before, $after] = VipService::extend($userId, (int) $card['days']);
                $days = (int) $card['days'];
            }

            Db::name('card')->where('id', $card['id'])->update([
                'status'  => 1,
                'used_by' => $userId,
                'used_at' => time(),
            ]);

            Db::name('card_log')->insert([
                'user_id'       => $userId,
                'card_id'       => $card['id'],
                'card_no'       => $card['card_no'],
                'type'          => (int) $card['type'],
                'days'          => $days,
                'before_expire' => $before,
                'after_expire'  => $after,
                'ip'            => $ip,
                'created_at'    => time(),
            ]);

            Db::commit();

            return ['expire_at' => $after, 'days' => $days, 'type' => (int) $card['type']];
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 批量生成卡号（后台 / 命令行调用）。
     *
     * @return array<int, array{card_no:string}>
     */
    public static function generate(int $count, int $type, ?int $days = null, string $batchNo = ''): array
    {
        $count = max(1, min($count, 5000));
        $days  = $type === self::TYPE_FOREVER ? 0 : ($days ?: self::days($type));
        $batch = $batchNo ?: date('YmdHis') . random_int(100, 999);

        $rows  = [];
        $exist = [];

        for ($i = 0; $i < $count; $i++) {
            do {
                $no = self::randomStr(12);
            } while (isset($exist[$no]));

            $exist[$no] = true;
            $rows[] = [
                'batch_no'   => $batch,
                'card_no'    => $no,
                'type'       => $type,
                'days'       => $days,
                'status'     => 0,
                'expire_at'  => 0,
                'created_at' => time(),
            ];
        }

        Db::name('card')->insertAll($rows);

        return array_map(static fn ($r) => ['card_no' => $r['card_no']], $rows);
    }

    /** 整批作废 */
    public static function voidBatch(string $batchNo): int
    {
        return Db::name('card')
            ->where('batch_no', $batchNo)
            ->where('status', 0)
            ->update(['status' => 2]);
    }

    private static function randomStr(int $len): string
    {
        $max = strlen(self::CHARSET) - 1;
        $out = '';
        for ($i = 0; $i < $len; $i++) {
            $out .= self::CHARSET[random_int(0, $max)];
        }
        return $out;
    }
}
