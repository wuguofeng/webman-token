<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use SaToken\Context\Mock\SaTokenContextMockUtil;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\Error\SaErrorCode;
use SaToken\Exception\SaTokenException;
use SaToken\SaManager;
use SaToken\Secure\SaSecureUtil;
use SaToken\Temp\SaTempUtil;

/**
 * 安全加密（SaSecureUtil）与临时 Token（SaTempUtil）测试
 */
class SecureTempModuleTest extends TestCase
{
    protected function setUp(): void
    {
        SaManager::setSaTokenDao(new SaTokenDaoDefaultImpl());
        SaTokenContextMockUtil::init();
    }

    // ------------------- 摘要加密 -------------------

    public function testMd5(): void
    {
        self::assertSame('e10adc3949ba59abbe56e057f20f883e', SaSecureUtil::md5('123456'));
        self::assertSame('e10adc3949ba59abbe56e057f20f883e', SaSecureUtil::md5('123456'));
        // null 与空串等价
        self::assertSame(SaSecureUtil::md5(''), SaSecureUtil::md5(null));
    }

    public function testSha1(): void
    {
        self::assertSame('7c4a8d09ca3762af61e59520943dc26494f8941b', SaSecureUtil::sha1('123456'));
        self::assertSame(SaSecureUtil::sha1(''), SaSecureUtil::sha1(null));
    }

    public function testSha256(): void
    {
        self::assertSame(
            '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92',
            SaSecureUtil::sha256('123456')
        );
    }

    public function testSha384(): void
    {
        self::assertSame(
            '0a989ebc4a77b56a6e2bb7b19d995d185ce44090c13e2984b7ecc6d446d4b61ea9991b76a4c2f04b1b4d244841449454',
            SaSecureUtil::sha384('123456')
        );
    }

    public function testSha512(): void
    {
        self::assertSame(
            'ba3253876aed6bc22d4a6ff53d8406c6ad864195ed144ab5c87621b6c233b548baeae6956df346ec8c17f5ea10f35ee3cbc514797ed7ddd3145464e2a0bab413',
            SaSecureUtil::sha512('123456')
        );
    }

    public function testBySalt(): void
    {
        $salt = 'abc';
        self::assertSame(
            SaSecureUtil::md5(SaSecureUtil::md5('123456') . SaSecureUtil::md5($salt)),
            SaSecureUtil::md5BySalt('123456', $salt)
        );
        self::assertSame(
            SaSecureUtil::sha256(SaSecureUtil::sha256('123456') . SaSecureUtil::sha256($salt)),
            SaSecureUtil::sha256BySalt('123456', $salt)
        );
    }

    // ------------------- AES 对称加密 -------------------

    public function testAesRoundTrip(): void
    {
        $text = 'Sa-Token 一个轻量级java权限认证框架';
        $ciphertext = SaSecureUtil::aesEncrypt('123456', $text);
        self::assertSame($text, SaSecureUtil::aesDecrypt('123456', $ciphertext));
    }

    public function testAesDeterministic(): void
    {
        // ECB 无 IV，相同密钥与明文产生相同密文
        $c1 = SaSecureUtil::aesEncrypt('123456', 'hello');
        $c2 = SaSecureUtil::aesEncrypt('123456', 'hello');
        self::assertSame($c1, $c2);
    }

    public function testAesKeyDifferentCiphertext(): void
    {
        $text = 'hello';
        $c1 = SaSecureUtil::aesEncrypt('key-1', $text);
        $c2 = SaSecureUtil::aesEncrypt('key-2', $text);
        self::assertNotSame($c1, $c2);
    }

    public function testAesDecryptWrongKey(): void
    {
        $ciphertext = SaSecureUtil::aesEncrypt('123456', 'hello');
        try {
            SaSecureUtil::aesDecrypt('wrong-key', $ciphertext);
            self::fail('应该抛出 SaTokenException');
        } catch (SaTokenException $e) {
            self::assertSame(SaErrorCode::CODE_12115, $e->getCode());
        }
    }

    public function testAesDecryptInvalidBase64(): void
    {
        try {
            SaSecureUtil::aesDecrypt('123456', 'not-a-base64-!');
            self::fail('应该抛出 SaTokenException');
        } catch (SaTokenException $e) {
            self::assertSame(SaErrorCode::CODE_12115, $e->getCode());
        }
    }

    // ------------------- 临时 Token -------------------

    public function testCreateAndParseToken(): void
    {
        $token = SaTempUtil::createToken('value-001', 100);
        self::assertNotNull($token);
        self::assertSame('value-001', SaTempUtil::parseToken($token));
    }

    public function testParseTokenInvalid(): void
    {
        self::assertNull(SaTempUtil::parseToken('not-exist-token'));
    }

    public function testGetTimeout(): void
    {
        $token = SaTempUtil::createToken('value-002', 100);
        self::assertGreaterThan(95, SaTempUtil::getTimeout($token));
        self::assertSame(-2, SaTempUtil::getTimeout('not-exist-token'));
    }

    public function testDeleteToken(): void
    {
        $token = SaTempUtil::createToken('value-003', 100);
        SaTempUtil::deleteToken($token);
        self::assertNull(SaTempUtil::parseToken($token));
    }

    public function testCreateTokenWithIndex(): void
    {
        $token = SaTempUtil::createTokenWithIndex('value-004', 100, true);
        self::assertContains($token, SaTempUtil::getTempTokenList('value-004'));
    }
}
