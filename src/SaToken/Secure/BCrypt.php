<?php

namespace SaToken\Secure;

/**
 * BCrypt 密码加密工具类
 *
 * <p>
 *     基于 PHP 原生 bcrypt 能力实现（password_hash / password_verify / crypt），
 *     与 Java 版 BCrypt 保持一致的公开 API，且与标准 $2a$/$2y$ 密文互操作。
 * </p>
 *
 * @author click33
 * @since 1.19.0
 */
class BCrypt
{
    /**
     * 生成密文，使用长度为10的加盐方式
     *
     * @param string $password 需要加密的明文
     * @return string 密文
     */
    public static function hashpw(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    /**
     * 生成密文
     *
     * @param string $password 需要加密的明文
     * @param string $salt     盐，使用 {@link self::gensalt()} 生成
     * @return string 密文
     */
    public static function hashpwWithSalt(string $password, string $salt): string
    {
        if ($salt === '' || $salt[0] !== '$' || $salt[1] !== '2') {
            throw new \InvalidArgumentException('Invalid salt version');
        }
        return crypt($password, $salt);
    }

    /**
     * 生成盐
     *
     * @param int $logRounds 加密强度，默认10
     * @return string 盐
     */
    public static function gensalt(int $logRounds = 10): string
    {
        $salt = substr(str_replace('+', '.', base64_encode(random_bytes(16))), 0, 22);
        return '$2a$' . str_pad((string)$logRounds, 2, '0', STR_PAD_LEFT) . '$' . $salt;
    }

    /**
     * 校验明文与密文是否匹配
     *
     * @param string $plaintext 明文
     * @param string $hashed    密文
     * @return bool 是否匹配
     */
    public static function checkpw(string $plaintext, string $hashed): bool
    {
        return password_verify($plaintext, $hashed);
    }
}
