<?php

namespace SaToken\Tests\Core\Dao;

use PHPUnit\Framework\TestCase;
use SaToken\Dao\SaTokenDao;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\SaManager;
use SaToken\Session\SaSession;

/**
 * SaTokenDao 持久层 测试（1:1 移植自 Java 版 SaTokenDaoTest）
 *
 * @author click33
 */
class SaTokenDaoTest extends TestCase
{
    protected function setUp(): void
    {
        SaManager::setSaTokenDao(new SaTokenDaoDefaultImpl());
    }

    // 字符串存取
    public function testGet(): void
    {
        $dao = SaManager::getSaTokenDao();
        $dao->set('name', 'zhangsan', 60);
        self::assertSame('zhangsan', $dao->get('name'));
        self::assertLessThanOrEqual(60, $dao->getTimeout('name'));
        self::assertSame(SaTokenDao::NOT_VALUE_EXPIRE, $dao->getTimeout('name2'));

        $dao->update('name', 'lisi');
        self::assertSame('lisi', $dao->get('name'));

        $dao->updateTimeout('name', 100);
        self::assertLessThanOrEqual(100, $dao->getTimeout('name'));

        $dao->delete('name');
        self::assertNull($dao->get('name'));
    }

    // 对象存取
    public function testGetObject(): void
    {
        $dao = SaManager::getSaTokenDao();
        $dao->setObject('name', 'zhangsan', 60);
        self::assertSame('zhangsan', $dao->getObject('name'));
        self::assertLessThanOrEqual(60, $dao->getObjectTimeout('name'));

        $dao->updateObject('name', 'lisi');
        self::assertSame('lisi', $dao->getObject('name'));

        $dao->updateObjectTimeout('name', 100);
        self::assertLessThanOrEqual(100, $dao->getObjectTimeout('name'));

        $dao->deleteObject('name');
        self::assertNull($dao->getObject('name'));
    }

    // SaSession 存取
    public function testGetSession(): void
    {
        $dao = SaManager::getSaTokenDao();
        $session = new SaSession('session-1001');

        $dao->setSession($session, 60);
        self::assertNotNull($dao->getSession('session-1001'));
        self::assertSame($session->getId(), $dao->getSession('session-1001')->getId());
        self::assertLessThanOrEqual(60, $dao->getSessionTimeout('session-1001'));

        $session2 = new SaSession('session-1001');
        $dao->updateSession($session2);
        self::assertSame($session2->getId(), $dao->getSession('session-1001')->getId());

        $dao->updateSessionTimeout('session-1001', 100);
        self::assertLessThanOrEqual(100, $dao->getSessionTimeout('session-1001'));

        $dao->deleteSession('session-1001');
        self::assertNull($dao->getSession('session-1001'));
    }

    // 测试永久有效期的写值改值
    public function testUpdate(): void
    {
        $dao = SaManager::getSaTokenDao();

        // ----------- 字符串 相关

        // 永久有效
        $dao->set('age', '20', -1);
        self::assertSame('20', $dao->get('age'));
        self::assertSame(SaTokenDao::NEVER_EXPIRE, $dao->getTimeout('age'));

        // 修改值
        $dao->update('age', '22');
        self::assertSame('22', $dao->get('age'));
        // 有效期应该不变，还是永久
        self::assertSame(SaTokenDao::NEVER_EXPIRE, $dao->getTimeout('age'));

        // ----------- Session 相关

        // 永久有效
        $session = new SaSession('session-1001');
        $dao->setSession($session, -1);
        self::assertNotNull($dao->getSession('session-1001'));
        self::assertSame($session->getId(), $dao->getSession('session-1001')->getId());
        self::assertSame(SaTokenDao::NEVER_EXPIRE, $dao->getSessionTimeout('session-1001'));

        // 修改值
        $dao->updateSession($session);
        self::assertSame($session->getId(), $dao->getSession('session-1001')->getId());
        // 有效期应该不变，还是永久
        self::assertSame(SaTokenDao::NEVER_EXPIRE, $dao->getSessionTimeout('session-1001'));

        // ----------- 无效update
        $dao->update('mid', 'zhang');
        self::assertNull($dao->get('mid'));
    }

    // timeout为0或者小于等于-2时，不写入
    public function test0Timeout(): void
    {
        $dao = SaManager::getSaTokenDao();

        // ----------- 字符串 相关

        // 字符串 0 和 <-2
        $dao->set('avatar', '1.jpg', 0);
        self::assertNull($dao->get('avatar'));

        $dao->set('avatar', '1.jpg', -9);
        self::assertNull($dao->get('avatar'));

        // ----------- Session 相关

        // Session 0 和 <-2
        $session = new SaSession('session-1001');
        $dao->setSession($session, 0);
        self::assertNull($dao->getSession('session-1001'));

        $dao->setSession($session, -9);
        self::assertNull($dao->getSession('session-1001'));
    }
}
