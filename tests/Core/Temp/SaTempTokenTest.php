<?php

namespace SaToken\Tests\Core\Temp;

use PHPUnit\Framework\TestCase;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\SaManager;
use SaToken\Temp\SaTempUtil;

/**
 * 临时 Token 模块测试（1:1 移植自 Java 版 SaTempTokenTest）
 *
 * @author click33
 */
class SaTempTokenTest extends TestCase
{
    protected function setUp(): void
    {
        SaManager::setSaTokenDao(new SaTokenDaoDefaultImpl());
    }

    // 测试：临时 Token 认证模块
    public function testSaTemp(): void
    {
        $dao = SaManager::getSaTokenDao();

        // 生成 token
        $token = SaTempUtil::createToken('group-1014', 200);
        self::assertNotNull($token);
        self::assertSame('group-1014', $dao->getObject('satoken:temp-token:' . $token));

        // 解析 token
        $value = SaTempUtil::parseTokenByType($token, 'string');
        self::assertSame('group-1014', $value);

        // 解析 token 并裁剪前缀
        $value2 = SaTempUtil::parseTokenByTypeAndPrefix($token, 'group-', 'long');
        self::assertSame(1014, $value2);

        // 默认类型
        $value3 = SaTempUtil::parseToken($token);
        self::assertSame('group-1014', $value3);

        // 转换类型
        $value4 = SaTempUtil::parseTokenByType($token, 'string');
        self::assertSame('group-1014', $value4);

        // 过期时间
        $timeout = SaTempUtil::getTimeout($token);
        self::assertGreaterThan(195, $timeout);
        self::assertLessThan(201, $timeout);

        // 回收 token
        SaTempUtil::deleteToken($token);
        self::assertNull(SaTempUtil::parseTokenByType($token, 'string'));
        self::assertNull($dao->getObject('satoken:temp-token:' . $token));
    }

    // 测试：临时 Token 认证模块索引
    public function testSaTempIndex(): void
    {
        $dao = SaManager::getSaTokenDao();

        // 生成 token
        $token1 = SaTempUtil::createTokenWithIndex('1001', 200, true);
        $token2 = SaTempUtil::createTokenWithIndex('1001', 300, true);
        $token3 = SaTempUtil::createTokenWithIndex('1001', 400, true);

        self::assertNotNull($token1);
        self::assertNotNull($token2);
        self::assertNotNull($token3);

        // 解析 token
        self::assertSame('1001', SaTempUtil::parseTokenByType($token1, 'string'));
        self::assertSame('1001', SaTempUtil::parseTokenByType($token2, 'string'));
        self::assertSame('1001', SaTempUtil::parseTokenByType($token3, 'string'));

        // 缓存数据比对
        self::assertSame('1001', $dao->getObject('satoken:temp-token:' . $token1));
        self::assertSame('1001', $dao->getObject('satoken:temp-token:' . $token2));
        self::assertSame('1001', $dao->getObject('satoken:temp-token:' . $token3));

        // 索引
        $tempTokenList = SaTempUtil::getTempTokenList('1001');
        self::assertCount(3, $tempTokenList);
        self::assertContains($token1, $tempTokenList);
        self::assertContains($token2, $tempTokenList);
        self::assertContains($token3, $tempTokenList);

        $sessionTimeout = $dao->getSessionTimeout('satoken:raw-session:temp-token:' . '1001');
        self::assertGreaterThan(395, $sessionTimeout);
        self::assertLessThan(401, $sessionTimeout);

        // 移除一个 token
        SaTempUtil::deleteToken($token3);
        self::assertNull(SaTempUtil::parseTokenByType($token3, 'string'));
        self::assertNull($dao->getObject('satoken:temp-token:' . $token3));

        $tempTokenList2 = SaTempUtil::getTempTokenList('1001');
        self::assertCount(2, $tempTokenList2);
        self::assertNotContains($token3, $tempTokenList2);

        $sessionTimeout2 = $dao->getSessionTimeout('satoken:raw-session:temp-token:' . '1001');
        self::assertGreaterThan(295, $sessionTimeout2);
        self::assertLessThan(301, $sessionTimeout2);

        // 新增一个 token
        $token4 = SaTempUtil::createTokenWithIndex('1001', -1, true);
        self::assertSame('1001', SaTempUtil::parseTokenByType($token4, 'string'));

        $tempTokenList3 = SaTempUtil::getTempTokenList('1001');
        self::assertCount(3, $tempTokenList3);
        self::assertContains($token4, $tempTokenList3);

        $sessionTimeout4 = $dao->getSessionTimeout('satoken:raw-session:temp-token:' . '1001');
        self::assertSame(-1, $sessionTimeout4);
    }

    public function testGetJwtSecretKey(): void
    {
        // 秘钥默认为 null
        $jwtSecretKey = SaManager::getSaTempTemplate()->getJwtSecretKey();
        self::assertNull($jwtSecretKey);
    }
}
