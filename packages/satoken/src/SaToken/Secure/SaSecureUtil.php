<?php

namespace SaToken\Secure;

use SaToken\Error\SaErrorCode;
use SaToken\Exception\SaTokenException;

/**
 * Sa-Token 常见加密算法工具类
 *
 * <p> 提供 md5 / sha1 / sha256 / sha384 / sha512 摘要加密 与 AES 对称加解密。 </p>
 * <p>
 *     注意：Java 版 AES 密钥使用 SHA1PRNG（Java 特有的伪随机数生成器）派生，
 *     该算法无法在 PHP 中 1:1 复刻，因此本实现使用确定性的 `md5($key, true)` 派生 16 字节密钥，
 *     加解密（同一语言内）行为一致；如需与 Java 密文互通请自行扩展。
 * </p>
 * <p> Java 版中的 RSA 系列方法已标记 @Deprecated，本移植暂不提供。 </p>
 *
 * @author click33
 * @since 1.14.0
 */
final class SaSecureUtil
{
    private function __construct()
    {
    }

    // ----------------------- 摘要加密 -----------------------

    /**
     * md5加密
     */
    public static function md5(?string $str): string
    {
        $str = $str ?? '';
        return \md5($str);
    }

    /**
     * sha1加密
     */
    public static function sha1(?string $str): string
    {
        return hash('sha1', $str ?? '');
    }

    /**
     * sha256加密
     */
    public static function sha256(?string $str): string
    {
        return hash('sha256', $str ?? '');
    }

    /**
     * sha384加密
     */
    public static function sha384(?string $str): string
    {
        return hash('sha384', $str ?? '');
    }

    /**
     * sha512加密
     */
    public static function sha512(?string $str): string
    {
        return hash('sha512', $str ?? '');
    }

    /**
     * md5加盐加密: md5(md5(str) + md5(salt))
     */
    public static function md5BySalt(?string $str, ?string $salt): string
    {
        return self::md5(self::md5($str) . self::md5($salt));
    }

    /**
     * sha256加盐加密: sha256(sha256(str) + sha256(salt))
     */
    public static function sha256BySalt(?string $str, ?string $salt): string
    {
        return self::sha256(self::sha256($str) . self::sha256($salt));
    }

    // ----------------------- 对称加密 AES -----------------------

    /**
     * 默认密码算法
     */
    private const string DEFAULT_CIPHER_ALGORITHM = 'AES-128-ECB';

    /**
     * AES加密
     *
     * @param string $key 加密的密钥
     * @param string $text 需要加密的字符串
     */
    public static function aesEncrypt(string $key, string $text): string
    {
        $result = openssl_encrypt($text, self::DEFAULT_CIPHER_ALGORITHM, self::getSecretKey($key), OPENSSL_RAW_DATA);
        if ($result === false) {
            throw (new SaTokenException('AES 加密失败：' . openssl_error_string()))->setCode(SaErrorCode::CODE_12114);
        }
        return base64_encode($result);
    }

    /**
     * AES解密
     *
     * @param string $key 加密的密钥
     * @param string $text 已加密的密文
     */
    public static function aesDecrypt(string $key, string $text): string
    {
        $result = openssl_decrypt(base64_decode($text, true), self::DEFAULT_CIPHER_ALGORITHM, self::getSecretKey($key), OPENSSL_RAW_DATA);
        if ($result === false) {
            throw (new SaTokenException('AES 解密失败：' . openssl_error_string()))->setCode(SaErrorCode::CODE_12115);
        }
        return $result;
    }

    /**
     * 生成加密密钥（128位，16字节）
     *
     * <p> Java 版使用 SHA1PRNG 派生，本实现以 `md5($key, true)` 确定性派生 16 字节密钥 </p>
     */
    private static function getSecretKey(string $password): string
    {
        return \md5($password, true);
    }
}

