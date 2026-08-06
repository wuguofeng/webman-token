<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use SaToken\Dao\SaTokenDao;
use SaToken\SaManager;
use SaToken\Session\SaSession;
use SaToken\Webman\Dao\SaTokenDaoForRedis;

/**
 * Redis 持久层真实服务验证（本地存在 redis 服务时执行，否则跳过）
 */
class RedisDaoRealRedisTest extends TestCase
{
    protected const string TEST_PREFIX = 'satoken:php-test:';

    protected \Redis $redis;
    protected SaTokenDaoForRedis $dao;

    protected function setUp(): void
    {
        if (!extension_loaded('redis')) {
            self::markTestSkipped('未安装 phpredis 扩展');
        }
        try {
            $redis = new \Redis();
            $redis->connect('127.0.0.1', 6379, 1);
            $redis->ping();
        } catch (\Throwable $e) {
            self::markTestSkipped('本地无 redis 服务: ' . $e->getMessage());
        }
        $this->redis = $redis;
        $this->redis->flushDB();
        $this->dao = new SaTokenDaoForRedis($this->redis, self::TEST_PREFIX);
        SaManager::setSaTokenDao($this->dao);
    }

    protected function tearDown(): void
    {
        if (isset($this->redis)) {
            $this->redis->flushDB();
        }
    }

    public function testRealStringReadWrite(): void
    {
        $this->dao->set('key1', 'hello', 100);
        self::assertSame('hello', $this->dao->get('key1'));
        self::assertGreaterThan(90, $this->dao->getTimeout('key1'));
        self::assertLessThanOrEqual(100, $this->dao->getTimeout('key1'));
    }

    public function testRealNeverExpire(): void
    {
        $this->dao->set('key2', 'v', SaTokenDao::NEVER_EXPIRE);
        self::assertSame(SaTokenDao::NEVER_EXPIRE, $this->dao->getTimeout('key2'));
    }

    public function testRealSessionRoundTrip(): void
    {
        $session = new SaSession('real-session-1');
        $session->setLoginId('u-20001');
        $session->set('username', '张三');
        $this->dao->setSession($session, 100);

        $loaded = $this->dao->getSession('real-session-1');
        self::assertInstanceOf(SaSession::class, $loaded);
        self::assertSame('u-20001', $loaded->getLoginId());
        self::assertSame('张三', $loaded->get('username'));
    }

    public function testRealDeleteAndUpdate(): void
    {
        $this->dao->set('key3', 'a', 100);
        $this->dao->update('key3', 'b');
        self::assertSame('b', $this->dao->get('key3'));
        $this->dao->delete('key3');
        self::assertNull($this->dao->get('key3'));
        self::assertSame(SaTokenDao::NOT_VALUE_EXPIRE, $this->dao->getTimeout('key3'));
    }

    public function testRealSearchData(): void
    {
        $this->dao->set('login:token:a', '1', 100);
        $this->dao->set('login:token:b', '2', 100);
        $list = $this->dao->searchData('login:', 'token', 0, -1, true);
        self::assertContains(self::TEST_PREFIX . 'login:token:a', $list);
        self::assertContains(self::TEST_PREFIX . 'login:token:b', $list);
    }
}
