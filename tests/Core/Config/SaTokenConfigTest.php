<?php

namespace SaToken\Tests\Core\Config;

use PHPUnit\Framework\TestCase;
use SaToken\Config\SaCookieConfig;
use SaToken\Config\SaTokenConfig;

/**
 * 配置类测试（1:1 移植自 Java 版 SaTokenConfigTest）
 *
 * @author click33
 */
class SaTokenConfigTest extends TestCase
{
    // 基本 get set 测试
    public function testProp(): void
    {
        $config = new SaTokenConfig();

        $config->setTokenName('nav-token');
        self::assertSame('nav-token', $config->getTokenName());

        $config->setTimeout(100204);
        self::assertSame(100204, $config->getTimeout());

        $config->setActiveTimeout(1804);
        self::assertSame(1804, $config->getActiveTimeout());

        $config->setIsConcurrent(false);
        self::assertSame(false, $config->getIsConcurrent());

        $config->setIsShare(false);
        self::assertSame(false, $config->getIsShare());

        $config->setMaxLoginCount(11);
        self::assertSame(11, $config->getMaxLoginCount());

        $config->setIsReadBody(false);
        self::assertSame(false, $config->getIsReadBody());

        $config->setIsReadHeader(false);
        self::assertSame(false, $config->getIsReadHeader());

        $config->setIsReadCookie(false);
        self::assertSame(false, $config->getIsReadCookie());

        $config->setTokenStyle('tik');
        self::assertSame('tik', $config->getTokenStyle());

        $config->setDataRefreshPeriod(111);
        self::assertSame(111, $config->getDataRefreshPeriod());

        $config->setTokenSessionCheckLogin(false);
        self::assertSame(false, $config->getTokenSessionCheckLogin());

        $config->setAutoRenew(false);
        self::assertSame(false, $config->getAutoRenew());

        $config->setTokenPrefix('token');
        self::assertSame('token', $config->getTokenPrefix());

        $config->setIsPrint(false);
        self::assertSame(false, $config->getIsPrint());

        $config->setIsLog(false);
        self::assertSame(false, $config->getIsLog());

        $config->setJwtSecretKey('NgdfaXasARggr');
        self::assertSame('NgdfaXasARggr', $config->getJwtSecretKey());

        $config->setSameTokenTimeout(1004);
        self::assertSame(1004, $config->getSameTokenTimeout());

        $config->setHttpBasic('sa:123456');
        self::assertSame('sa:123456', $config->getHttpBasic());

        $config->setCurrDomain('http://127.0.0.1:8084');
        self::assertSame('http://127.0.0.1:8084', $config->getCurrDomain());

        $config->setCheckSameToken(false);
        self::assertSame(false, $config->getCheckSameToken());

        $scc = new SaCookieConfig();
        $config->setCookie($scc);
        self::assertSame($scc, $config->getCookie());
    }

    // 测试 SaCookieConfig
    public function testSaCookieConfig(): void
    {
        $config = new SaCookieConfig();

        $config->setDomain('stp.cn');
        self::assertSame('stp.cn', $config->getDomain());

        $config->setPath('/pro/');
        self::assertSame('/pro/', $config->getPath());

        $config->setSecure(true);
        self::assertSame(true, $config->getSecure());

        $config->setHttpOnly(false);
        self::assertSame(false, $config->getHttpOnly());

        $config->setSameSite('lax');
        self::assertSame('lax', $config->getSameSite());
    }
}
