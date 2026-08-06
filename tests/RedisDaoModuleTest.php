<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use SaToken\Dao\SaTokenDao;
use SaToken\SaManager;
use SaToken\Session\SaSession;
use SaToken\Webman\Dao\SaTokenDaoForRedis;

/**
 * 内存模拟 Redis 客户端（供单测使用，模拟 phpredis 返回值约定）
 */
class FakeRedisClient
{
    /**
     * @var array<string, array{value: string, expireAt: ?int}>
     */
    public array $data = [];

    public function get(string $key): string|false|null
    {
        if (!isset($this->data[$key])) {
            return false;
        }
        $item = $this->data[$key];
        if ($item['expireAt'] !== null && $item['expireAt'] < time()) {
            unset($this->data[$key]);
            return false;
        }
        return $item['value'];
    }

    public function set(string $key, mixed $value): bool
    {
        $this->data[$key] = ['value' => (string)$value, 'expireAt' => null];
        return true;
    }

    public function setEx(string $key, int $ttl, mixed $value): bool
    {
        $this->data[$key] = ['value' => (string)$value, 'expireAt' => time() + $ttl];
        return true;
    }

    public function del(...$keys): int
    {
        $count = 0;
        foreach ($keys as $key) {
            if (isset($this->data[$key])) {
                unset($this->data[$key]);
                $count++;
            }
        }
        return $count;
    }

    public function ttl(string $key): int|null
    {
        if (!isset($this->data[$key])) {
            return -2;
        }
        $item = $this->data[$key];
        if ($item['expireAt'] === null) {
            return -1;
        }
        return max(0, $item['expireAt'] - time());
    }

    public function expire(string $key, int $ttl): bool
    {
        if (!isset($this->data[$key])) {
            return false;
        }
        $this->data[$key]['expireAt'] = time() + $ttl;
        return true;
    }

    public function keys(string $pattern): array
    {
        $regex = '/^' . str_replace('\*', '.*', preg_quote($pattern, '/')) . '$/';
        $result = [];
        foreach (array_keys($this->data) as $key) {
            if (preg_match($regex, $key)) {
                $result[] = $key;
            }
        }
        return $result;
    }
}

/**
 * predis 风格客户端：key 不存在时 get 返回 null、ttl 返回 null
 */
class FakePredisStyleRedisClient extends FakeRedisClient
{
    public function get(string $key): string|false|null
    {
        $value = parent::get($key);
        return $value === false ? null : $value;
    }

    public function ttl(string $key): int|null
    {
        $value = parent::ttl($key);
        return $value === -2 ? null : $value;
    }
}

/**
 * Redis 持久层测试（SaTokenDaoForRedis）
 */
class RedisDaoModuleTest extends TestCase
{
    protected SaTokenDaoForRedis $dao;
    protected FakeRedisClient $redis;

    protected function setUp(): void
    {
        $this->redis = new FakeRedisClient();
        $this->dao = new SaTokenDaoForRedis($this->redis);
        SaManager::setSaTokenDao($this->dao);
    }

    // ------------------- 字符串读写 -------------------

    public function testMissingKeyReturnsNull(): void
    {
        self::assertNull($this->dao->get('redis:missing'));
        self::assertSame(SaTokenDao::NOT_VALUE_EXPIRE, $this->dao->getTimeout('redis:missing'));
    }

    public function testPredisStyleNullReturnsAreHandled(): void
    {
        $dao = new SaTokenDaoForRedis(new FakePredisStyleRedisClient());

        // 缺失 key：predis 返回 null，应解析为 null / -2
        self::assertNull($dao->get('redis:missing'));
        self::assertSame(SaTokenDao::NOT_VALUE_EXPIRE, $dao->getTimeout('redis:missing'));

        // 正常读写不受影响
        $dao->set('redis:key', 'hello', 100);
        self::assertSame('hello', $dao->get('redis:key'));
        self::assertGreaterThan(0, $dao->getTimeout('redis:key'));
    }

    public function testStringReadWrite(): void
    {
        $this->dao->set('redis:key', 'hello', 100);
        self::assertSame('hello', $this->dao->get('redis:key'));
        self::assertGreaterThan(0, $this->dao->getTimeout('redis:key'));
        self::assertLessThanOrEqual(100, $this->dao->getTimeout('redis:key'));
    }

    public function testStringUpdateKeepsExpire(): void
    {
        $this->dao->set('redis:key', 'hello', 100);
        $this->dao->update('redis:key', 'world');
        self::assertSame('world', $this->dao->get('redis:key'));
        self::assertLessThanOrEqual(100, $this->dao->getTimeout('redis:key'));
        self::assertGreaterThan(0, $this->dao->getTimeout('redis:key'));
    }

    public function testUpdateMissingKeyNoop(): void
    {
        $this->dao->update('redis:missing', 'world');
        self::assertNull($this->dao->get('redis:missing'));
    }

    public function testStringDelete(): void
    {
        $this->dao->set('redis:key', 'hello', 100);
        $this->dao->delete('redis:key');
        self::assertNull($this->dao->get('redis:key'));
        self::assertSame(SaTokenDao::NOT_VALUE_EXPIRE, $this->dao->getTimeout('redis:key'));
    }

    public function testNeverExpire(): void
    {
        $this->dao->set('redis:forever', 'v', SaTokenDao::NEVER_EXPIRE);
        self::assertSame(SaTokenDao::NEVER_EXPIRE, $this->dao->getTimeout('redis:forever'));
        self::assertSame('v', $this->dao->get('redis:forever'));
    }

    public function testNotStoreWhenTimeoutInvalid(): void
    {
        $this->dao->set('redis:none', 'v', 0);
        $this->dao->set('redis:none2', 'v', SaTokenDao::NOT_VALUE_EXPIRE);
        self::assertNull($this->dao->get('redis:none'));
        self::assertNull($this->dao->get('redis:none2'));
    }

    public function testUpdateTimeout(): void
    {
        $this->dao->set('redis:key', 'hello', 100);
        $this->dao->updateTimeout('redis:key', 500);
        self::assertGreaterThanOrEqual(400, $this->dao->getTimeout('redis:key'));
        self::assertLessThanOrEqual(500, $this->dao->getTimeout('redis:key'));
    }

    public function testUpdateTimeoutToNever(): void
    {
        $this->dao->set('redis:key', 'hello', 100);
        $this->dao->updateTimeout('redis:key', SaTokenDao::NEVER_EXPIRE);
        self::assertSame(SaTokenDao::NEVER_EXPIRE, $this->dao->getTimeout('redis:key'));
        self::assertSame('hello', $this->dao->get('redis:key'));
    }

    public function testUpdateTimeoutMissingKeyNoop(): void
    {
        $this->dao->updateTimeout('redis:missing', 100);
        self::assertSame(SaTokenDao::NOT_VALUE_EXPIRE, $this->dao->getTimeout('redis:missing'));
    }

    // ------------------- 对象读写 -------------------

    public function testObjectReadWrite(): void
    {
        $this->dao->setObject('redis:obj', ['a' => 1, 'b' => [2, 3]], 100);
        self::assertSame(['a' => 1, 'b' => [2, 3]], $this->dao->getObject('redis:obj'));
    }

    public function testSessionRoundTrip(): void
    {
        $session = new SaSession('redis-session-1');
        $session->setLoginId('u-10001');
        $session->setLoginType('login');
        $session->setType('Account-Session');
        $session->set('username', '张三');
        $session->set('age', 18);
        $this->dao->setSession($session, 100);

        $loaded = $this->dao->getSession('redis-session-1');
        self::assertInstanceOf(SaSession::class, $loaded);
        self::assertSame('张三', $loaded->get('username'));
        self::assertSame(18, $loaded->get('age'));
        self::assertSame('u-10001', $loaded->getLoginId());
        self::assertSame('login', $loaded->getLoginType());
        self::assertSame('Account-Session', $loaded->getType());
    }

    // ------------------- 会话管理 -------------------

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

    public function testSearchDataWithKeyword(): void
    {
        $this->dao->set('satoken:login:token:abc', '1', 100);
        $this->dao->set('satoken:login:token:def', '2', 100);
        $list = $this->dao->searchData('satoken:', 'abc', 0, -1, true);
        self::assertContains('satoken:login:token:abc', $list);
        self::assertNotContains('satoken:login:token:def', $list);
    }

    public function testSearchDataPagination(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->dao->set('satoken:login:token:k' . $i, (string)$i, 100);
        }
        $list = $this->dao->searchData('satoken:', '', 1, 2, true);
        self::assertCount(2, $list);
    }

    public function testKeyPrefix(): void
    {
        $dao = new SaTokenDaoForRedis($this->redis, 'app:');
        $dao->set('login:token:x', 'v', 100);
        self::assertSame('v', $this->redis->get('app:login:token:x'));
        self::assertFalse($this->redis->get('login:token:x'));
    }
}
