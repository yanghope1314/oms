<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

class User extends Model
{
    protected $name = 'user';

    /** Verify password */
    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->password);
    }

    /** Encrypt password before save */
    public static function encryptPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }
}
