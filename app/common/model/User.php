<?php
declare(strict_types=1);

namespace app\common\model;

use think\Model;

class User extends Model
{
    protected $name = 'user';

    protected $autoWriteTimestamp = 'int';
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $hidden = ['password'];

    public function isVip(): bool
    {
        return (int) $this->getAttr('vip_expire_at') > time();
    }

    public function setPasswordAttr(string $value): string
    {
        return password_hash($value, PASSWORD_DEFAULT);
    }

    public function checkPassword(string $plain): bool
    {
        $hash = (string) $this->getData('password');
        return $hash !== '' && password_verify($plain, $hash);
    }
}
