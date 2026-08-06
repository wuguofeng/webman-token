<?php

namespace SaToken\Tests\Core\Secure;

use PHPUnit\Framework\TestCase;
use SaToken\Secure\SaSecureUtil;

/**
 * SaSecureUtil 加密工具类测试（1:1 移植自 Java 版 SaSecureUtilTest）
 *
 * <p> 注：Java 版 AES 密钥由 SHA1PRNG 派生，跨语言密文不互通，
 * 故此处仅断言 PHP 内部加解密往返一致（同一语言内确定）。RSA 方法在 PHP 侧未提供（Java 已标记 @Deprecated）。</p>
 *
 * @author click33
 */
class SaSecureUtilTest extends TestCase
{
    public function test(): void
    {
        // md5 加密
        self::assertSame('e10adc3949ba59abbe56e057f20f883e', SaSecureUtil::md5('123456'));

        // sha1 加密
        self::assertSame('7c4a8d09ca3762af61e59520943dc26494f8941b', SaSecureUtil::sha1('123456'));

        // sha256 加密
        self::assertSame('8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', SaSecureUtil::sha256('123456'));

        // md5 加盐加密: md5(md5(str) + md5(salt))
        self::assertSame('f52020dca765fd3943ed40a615dc2c5c', SaSecureUtil::md5BySalt('123456', 'salt'));

        // sha384 / sha512 / sha256 加盐
        self::assertSame('0a989ebc4a77b56a6e2bb7b19d995d185ce44090c13e2984b7ecc6d446d4b61ea9991b76a4c2f04b1b4d244841449454', SaSecureUtil::sha384('123456'));
        self::assertSame('ba3253876aed6bc22d4a6ff53d8406c6ad864195ed144ab5c87621b6c233b548baeae6956df346ec8c17f5ea10f35ee3cbc514797ed7ddd3145464e2a0bab413', SaSecureUtil::sha512('123456'));
        self::assertSame('b770393bd50ae583fe98b9b9903b531c4807545d4699bbb61f1c5476870d15f3', SaSecureUtil::sha256BySalt('123456', 'salt'));
    }

    public function testAesEncrypt(): void
    {
        $key = '123456';
        $text = 'Sa-Token 一个轻量级java权限认证框架';

        // 加密
        $ciphertext = SaSecureUtil::aesEncrypt($key, $text);
        self::assertNotEmpty($ciphertext);

        // 同一语言内确定（AES-128-ECB 无 IV，结果可复现）
        self::assertSame($ciphertext, SaSecureUtil::aesEncrypt($key, $text));

        // 解密
        $text2 = SaSecureUtil::aesDecrypt($key, $ciphertext);
        self::assertSame($text, $text2);
    }
}
