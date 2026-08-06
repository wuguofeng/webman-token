<?php

namespace SaToken\Tests\Core\Stp;

use PHPUnit\Framework\TestCase;
use SaToken\Stp\Parameter\SaLoginParameter;
use SaToken\Stp\Parameter\SaTokenInfo;
use SaToken\Util\SaTokenConsts;

/**
 * Token 参数扩展测试（1:1 移植自 Java 版 TokenInfoTest）
 *
 * @author click33
 */
class TokenInfoTest extends TestCase
{
    public function test(): void
    {
        $info = new SaTokenInfo();
        $info->setTokenName('satoken');
        $info->setTokenValue('xxxxx-xxxxx-xxxxx-xxxxx');
        $info->setIsLogin(true);
        $info->setLoginId(10001);
        $info->setLoginType('login');
        $info->setTokenTimeout(1800);
        $info->setSessionTimeout(120);
        $info->setTokenSessionTimeout(1800);
        $info->setTokenActiveTimeout(120);
        $info->setLoginDeviceType('PC');
        $info->setTag('xxx');

        self::assertSame('satoken', $info->getTokenName());
        self::assertSame('xxxxx-xxxxx-xxxxx-xxxxx', $info->getTokenValue());
        self::assertSame(true, $info->getIsLogin());
        self::assertSame(10001, $info->getLoginId());
        self::assertSame('login', $info->getLoginType());
        self::assertSame(1800, $info->getTokenTimeout());
        self::assertSame(120, $info->getSessionTimeout());
        self::assertSame(1800, $info->getTokenSessionTimeout());
        self::assertSame(120, $info->getTokenActiveTimeout());
        self::assertSame('PC', $info->getLoginDeviceType());
        self::assertSame('xxx', $info->getTag());

        self::assertNotNull((string)$info);
    }

    public function testLoginParameter(): void
    {
        self::assertSame('PC', (new SaLoginParameter())->setDeviceType('PC')->getDeviceType());
        self::assertSame(false, (new SaLoginParameter())->setIsLastingCookie(false)->getIsLastingCookie());
        self::assertSame(1600, (new SaLoginParameter())->setTimeout(1600)->getTimeout());
        self::assertSame('token-xxx', (new SaLoginParameter())->setToken('token-xxx')->getToken());
        self::assertSame(18, (new SaLoginParameter())->setExtra('age', 18)->getExtra('age'));

        $extraData = ['age' => 20];
        $lm = (new SaLoginParameter())->setExtraData($extraData);
        self::assertSame($extraData, $lm->getExtraData());
        self::assertSame(20, $lm->getExtra('age'));
        self::assertTrue($lm->haveExtraData());
        self::assertNotNull((string)$lm);

        // 计算 CookieTimeout
        $loginParameter = SaLoginParameter::create()->setTimeout(-1);
        self::assertSame(PHP_INT_MAX, $loginParameter->getCookieTimeout());
        self::assertSame(SaTokenConsts::DEFAULT_LOGIN_DEVICE_TYPE, $loginParameter->getDeviceType());
    }
}
