<?php

namespace SaToken\Tests\Core\Secure;

use PHPUnit\Framework\TestCase;
use SaToken\Secure\SaBase64Util;

/**
 * SaBase64Util 测试（1:1 移植自 Java 版 SaBase64UtilTest）
 *
 * @author click33
 */
class SaBase64UtilTest extends TestCase
{
    public function testEncodeDecode(): void
    {
        // 文本
        $text = 'Sa-Token 一个轻量级java权限认证框架';

        // 使用Base64编码
        $base64Text = SaBase64Util::encode($text);
        self::assertSame('U2EtVG9rZW4g5LiA5Liq6L276YeP57qnamF2Yeadg+mZkOiupOivgeahhuaetg==', $base64Text);

        // 使用Base64解码
        $text2 = SaBase64Util::decode($base64Text);
        self::assertSame($text, $text2);

        // 字节数组互转
        $bytes = SaBase64Util::encodeBytesToString($text);
        self::assertSame($text, SaBase64Util::decodeStringToBytes($bytes));
    }
}
