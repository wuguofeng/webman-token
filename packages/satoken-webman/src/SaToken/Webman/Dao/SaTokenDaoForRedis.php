<?php

namespace SaToken\Webman\Dao;

use SaToken\Dao\SaTokenDao;
use SaToken\Dao\SaTokenDaoBySessionFollowObject;
use SaToken\Util\SaFoxUtil;

/**
 * Sa-Token 持久层实现 [ Redis 存储 ]（基于 webman/redis）
 *
 * <p>
 *     基于 webman\redis（Illuminate\Redis）实现，适用于 workerman 多进程 / 多实例分布式场景，
 *     各进程共享同一份 Redis 数据，保证会话一致。
 * </p>
 *
 * <pre>
 * // 默认连接（读取 config/redis.php 的 default 配置）
 * SaManager::setSaTokenDao(new SaTokenDaoForRedis());
 *
 * // 指定连接
 * SaManager::setSaTokenDao(new SaTokenDaoForRedis('cache'));
 * </pre>
 *
 * @author click33
 * @since 1.10.0
 */
class SaTokenDaoForRedis implements SaTokenDao
{
    use SaTokenDaoBySessionFollowObject;

    /**
     * 连接名称（对应 config/redis.php 中的 key）
     */
    protected string $connectionName = 'default';

    /**
     * 客户端对象 / 客户端工厂（兼容测试注入，默认为 webman 的 support\Redis）
     */
    protected mixed $client = null;

    /**
     * 所有 key 的统一前缀（用于与其它业务数据隔离，默认空）
     */
    protected string $keyPrefix = '';

    /**
     * @param string|object|callable|null $client 连接名称 / 客户端对象 / 客户端工厂
     * @param string $keyPrefix key 统一前缀
     */
    public function __construct(string|object|callable|null $client = null, string $keyPrefix = '')
    {
        if (is_string($client)) {
            $this->connectionName = $client;
        } elseif ($client !== null) {
            $this->client = $client;
        }
        $this->keyPrefix = $keyPrefix;
    }

    // --------------------- 内部方法 ---------------------

    /**
     * 获取 Redis 客户端（惰性解析，协程安全）
     */
    protected function getClient(): mixed
    {
        if (is_object($this->client)) {
            return $this->client;
        }
        if (is_callable($this->client)) {
            return ($this->client)();
        }
        /** @var \Illuminate\Redis\Connections\Connection $conn */
        $conn = \support\Redis::connection($this->connectionName);
        return $conn;
    }

    /**
     * 加工 key（追加统一前缀）
     */
    protected function getKey(string $key): string
    {
        return $this->keyPrefix . $key;
    }

    // --------------------- 字符串读写 ---------------------

    public function get(string $key): ?string
    {
        $value = $this->getClient()->get($this->getKey($key));
        // phpredis 在 key 不存在时返回 false，predis 返回 null，两者均视为无此 key
        if ($value === false || $value === null) {
            return null;
        }
        return (string)$value;
    }

    public function set(string $key, string $value, int $timeout): void
    {
        if ($timeout === 0 || $timeout <= self::NOT_VALUE_EXPIRE) {
            return;
        }
        $client = $this->getClient();
        if ($timeout === self::NEVER_EXPIRE) {
            $client->set($this->getKey($key), $value);
        } else {
            $client->setEx($this->getKey($key), $timeout, $value);
        }
    }

    public function update(string $key, string $value): void
    {
        $expire = $this->getTimeout($key);
        // -2 = 无此键
        if ($expire === self::NOT_VALUE_EXPIRE) {
            return;
        }
        $this->set($key, $value, $expire);
    }

    public function delete(string $key): void
    {
        $this->getClient()->del($this->getKey($key));
    }

    public function getTimeout(string $key): int
    {
        $ttl = $this->getClient()->ttl($this->getKey($key));
        // phpredis 在 key 不存在时返回 -2，无过期时间时返回 -1；predis 在 key 不存在时返回 null
        if ($ttl === null || $ttl === false) {
            return self::NOT_VALUE_EXPIRE;
        }
        return (int)$ttl;
    }

    public function updateTimeout(string $key, int $timeout): void
    {
        $fullKey = $this->getKey($key);
        // 判断是否想要设置为永久
        if ($timeout === self::NEVER_EXPIRE) {
            $expire = $this->getTimeout($key);
            // 如果其已经被设置为永久，则不作任何处理
            if ($expire === self::NEVER_EXPIRE) {
                return;
            }
            // 如果尚未被设置为永久，那么再次 set 一次
            $value = $this->get($key);
            if ($value === null) {
                return;
            }
            $this->getClient()->set($fullKey, $value);
            return;
        }
        $this->getClient()->expire($fullKey, $timeout);
    }

    // --------------------- 对象读写 ---------------------

    public function getObject(string $key): mixed
    {
        $value = $this->get($key);
        if ($value === null) {
            return null;
        }
        return \SaToken\SaManager::getSerializer()->stringToObject($value);
    }

    public function getObjectByType(string $key, string $classType): mixed
    {
        $value = $this->get($key);
        if ($value === null) {
            return null;
        }
        return \SaToken\SaManager::getSerializer()->stringToObjectByType($value, $classType);
    }

    public function setObject(string $key, mixed $object, int $timeout): void
    {
        $this->set($key, \SaToken\SaManager::getSerializer()->objectToString($object), $timeout);
    }

    public function updateObject(string $key, mixed $object): void
    {
        $this->update($key, \SaToken\SaManager::getSerializer()->objectToString($object));
    }

    public function deleteObject(string $key): void
    {
        $this->delete($key);
    }

    public function getObjectTimeout(string $key): int
    {
        return $this->getTimeout($key);
    }

    public function updateObjectTimeout(string $key, int $timeout): void
    {
        $this->updateTimeout($key, $timeout);
    }

    // --------------------- 会话管理 ---------------------

    public function searchData(string $prefix, string $keyword, int $start, int $size, bool $sortType): array
    {
        $fullPrefix = $this->getKey($prefix);
        $keys = $this->getClient()->keys($fullPrefix . '*' . $keyword . '*');
        if (!is_array($keys)) {
            return [];
        }
        return SaFoxUtil::searchList($keys, $fullPrefix, $keyword, $start, $size, $sortType);
    }

    // --------------------- 生命周期 ---------------------

    public function init(): void
    {
    }

    public function destroy(): void
    {
    }
}
