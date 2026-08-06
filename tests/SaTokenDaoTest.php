<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use SaToken\Dao\SaTokenDao;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\SaManager;
use SaToken\Session\SaSession;

/**
 * 持久层测试
 */
class SaTokenDaoTest extends TestCase
{
    protected SaTokenDaoDefaultImpl $dao;

    protected function setUp(): void
    {
        $this->dao = new SaTokenDaoDefaultImpl();
        SaManager::setSaTokenDao($this->dao);
    }

    public function testStringReadWrite(): void
    {
        $this->dao->set('test:key', 'hello', 100);
        self::assertSame('hello', $this->dao->get('test:key'));
        self::assertGreaterThan(0, $this->dao->getTimeout('test:key'));
        self::assertLessThanOrEqual(100, $this->dao->getTimeout('test:key'));
    }

    public function testStringUpdate(): void
    {
        $this->dao->set('test:key', 'hello', 100);
        $this->dao->update('test:key', 'world');
        self::assertSame('world', $this->dao->get('test:key'));
    }

    public function testStringDelete(): void
    {
        $this->dao->set('test:key', 'hello', 100);
        $this->dao->delete('test:key');
        self::assertNull($this->dao->get('test:key'));
        self::assertSame(SaTokenDao::NOT_VALUE_EXPIRE, $this->dao->getTimeout('test:key'));
    }

    public function testNeverExpire(): void
    {
        $this->dao->set('test:forever', 'v', SaTokenDao::NEVER_EXPIRE);
        self::assertSame(SaTokenDao::NEVER_EXPIRE, $this->dao->getTimeout('test:forever'));
    }

    public function testNotStoreWhenTimeoutInvalid(): void
    {
        $this->dao->set('test:none', 'v', 0);
        $this->dao->set('test:none2', 'v', SaTokenDao::NOT_VALUE_EXPIRE);
        self::assertNull($this->dao->get('test:none'));
        self::assertNull($this->dao->get('test:none2'));
    }

    public function testObjectReadWrite(): void
    {
        $this->dao->setObject('test:obj', ['a' => 1, 'b' => [2, 3]], 100);
        self::assertSame(['a' => 1, 'b' => [2, 3]], $this->dao->getObject('test:obj'));
    }

    public function testSessionRoundTrip(): void
    {
        $session = new SaSession('session-1');
        $session->setLoginId('u-10001');
        $session->setLoginType('login');
        $session->setType('Account-Session');
        $this->dao->setSession($session, 100);
        $session->set('username', '张三');
        $session->set('age', 18);

        $loaded = $this->dao->getSession('session-1');
        self::assertInstanceOf(SaSession::class, $loaded);
        self::assertSame('张三', $loaded->get('username'));
        self::assertSame(18, $loaded->get('age'));
        self::assertSame('u-10001', $loaded->getLoginId());
        self::assertSame('login', $loaded->getLoginType());
        self::assertSame('Account-Session', $loaded->getType());
    }

    public function testSessionTerminalRoundTrip(): void
    {
        $session = new SaSession('session-2');
        $this->dao->setSession($session, 100);
        $terminal = new \SaToken\Session\SaTerminalInfo();
        $terminal->setTokenValue('tok-abc');
        $terminal->setDeviceType('DEF');
        $session->addTerminal($terminal);

        $loaded = $this->dao->getSession('session-2');
        self::assertNotNull($loaded);
        $terms = $loaded->getTerminalList();
        self::assertCount(1, $terms);
        self::assertInstanceOf(\SaToken\Session\SaTerminalInfo::class, $terms[0]);
        self::assertSame('tok-abc', $terms[0]->getTokenValue());
        self::assertSame('DEF', $terms[0]->getDeviceType());
    }

    public function testSessionDelete(): void
    {
        $session = new SaSession('session-3');
        $this->dao->setSession($session, 100);
        self::assertNotNull($this->dao->getSession('session-3'));
        $this->dao->deleteSession('session-3');
        self::assertNull($this->dao->getSession('session-3'));
    }

    public function testUpdateTimeout(): void
    {
        $this->dao->set('test:key', 'hello', 100);
        $this->dao->updateTimeout('test:key', 500);
        self::assertGreaterThanOrEqual(400, $this->dao->getTimeout('test:key'));
        self::assertLessThanOrEqual(500, $this->dao->getTimeout('test:key'));
    }

    public function testSearchData(): void
    {
        $this->dao->set('satoken:login:token:a', '1', 100);
        $this->dao->set('satoken:login:token:b', '2', 100);
        $this->dao->set('other:key', '3', 100);
        $list = $this->dao->searchData('satoken:', '', 0, -1, true);
        self::assertContains('satoken:login:token:a', $list);
        self::assertContains('satoken:login:token:b', $list);
        self::assertNotContains('other:key', $list);
    }
}
