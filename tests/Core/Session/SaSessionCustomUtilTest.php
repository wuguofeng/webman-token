<?php

namespace SaToken\Tests\Core\Session;

use PHPUnit\Framework\TestCase;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\SaManager;
use SaToken\Session\SaSessionCustomUtil;

/**
 * SaSessionCustomUtil 测试（1:1 移植自 Java 版 SaSessionCustomUtilTest）
 *
 * @author click33
 */
class SaSessionCustomUtilTest extends TestCase
{
    protected function setUp(): void
    {
        SaManager::setSaTokenDao(new SaTokenDaoDefaultImpl());
    }

    // 测试自定义 Session
    public function testCustomSession(): void
    {
        $dao = SaManager::getSaTokenDao();

        // 刚开始不存在
        self::assertFalse(SaSessionCustomUtil::isExists('art-1'));
        $session = $dao->getSession('satoken:custom:session:' . 'art-1');
        self::assertNull($session);

        // 调用一下
        SaSessionCustomUtil::getSessionById('art-1');
        SaSessionCustomUtil::getSessionById('art-1', false);

        // 就存在了
        self::assertTrue(SaSessionCustomUtil::isExists('art-1'));
        $session2 = $dao->getSession('satoken:custom:session:' . 'art-1');
        self::assertNotNull($session2);

        // 给删除掉
        SaSessionCustomUtil::deleteSessionById('art-1');

        // 就又不存在了
        self::assertFalse(SaSessionCustomUtil::isExists('art-1'));
        $session3 = $dao->getSession('satoken:custom:session:' . 'art-1');
        self::assertNull($session3);

        // 调用了也不会存在
        SaSessionCustomUtil::getSessionById('art-4', false);
        $session4 = $dao->getSession('satoken:custom:session:' . 'art-2');
        self::assertNull($session4);
    }
}
