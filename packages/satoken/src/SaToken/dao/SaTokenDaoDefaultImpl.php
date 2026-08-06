<?php

namespace SaToken\Dao;

use SaToken\SaManager;
use SaToken\Session\SaSession;
use SaToken\Util\SaFoxUtil;

/**
 * Sa-Token 持久层实现 [ 内存存储 ]
 *
 * <p>
 *     所有数据保存在进程内存中，适用于单机、非分布式、不需要持久化的场景。
 *     workerman 多进程环境下，各进程内存相互独立，如需多进程共享数据请使用 Redis 实现。
 * </p>
 *
 * @author click33
 * @since 1.10.0
 */
class SaTokenDaoDefaultImpl implements SaTokenDao
{
    use SaTokenDaoBySessionFollowObject;

    /**
     * 数据集合：key -> [value, expireAt]（expireAt 为过期时间戳，-1 表示永不过期）
     */
    protected array $dataMap = [];

    /**
     * 数据操作锁
     */
    protected array $lock = [];

    /**
     * 标记：当前实例是否已销毁
     */
    protected bool $isDestroy = false;

    // --------------------- 字符串读写 ---------------------

    public function get(string $key): ?string
    {
        $data = $this->getData($key);
        return $data['value'] ?? null;
    }

    public function set(string $key, string $value, int $timeout): void
    {
        if ($timeout === 0 || $timeout <= self::NOT_VALUE_EXPIRE) {
            return;
        }
        $this->setData($key, $value, $timeout);
    }

    public function update(string $key, string $value): void
    {
        $data = $this->getData($key);
        if ($data === null) {
            return;
        }
        $this->setData($key, $value, $data['timeout']);
    }

    public function delete(string $key): void
    {
        unset($this->dataMap[$key]);
    }

    public function getTimeout(string $key): int
    {
        $data = $this->getData($key);
        if ($data === null) {
            return self::NOT_VALUE_EXPIRE;
        }
        if ($data['expireAt'] === self::NEVER_EXPIRE) {
            return self::NEVER_EXPIRE;
        }
        return max(0, $data['expireAt'] - time());
    }

    public function updateTimeout(string $key, int $timeout): void
    {
        $data = $this->getData($key);
        if ($data === null) {
            return;
        }
        // 判断是否想要设置为永久
        if ($timeout === self::NEVER_EXPIRE) {
            $data['expireAt'] = self::NEVER_EXPIRE;
            $data['timeout'] = self::NEVER_EXPIRE;
            $this->dataMap[$key] = $data;
            return;
        }
        $data['expireAt'] = time() + $timeout;
        $this->dataMap[$key] = $data;
    }

    // --------------------- 对象读写 ---------------------

    public function getObject(string $key): mixed
    {
        $value = $this->get($key);
        if ($value === null) {
            return null;
        }
        return SaManager::getSerializer()->stringToObject($value);
    }

    public function getObjectByType(string $key, string $classType): mixed
    {
        $value = $this->get($key);
        if ($value === null) {
            return null;
        }
        return SaManager::getSerializer()->stringToObjectByType($value, $classType);
    }

    public function setObject(string $key, mixed $object, int $timeout): void
    {
        $this->set($key, SaManager::getSerializer()->objectToString($object), $timeout);
    }

    public function updateObject(string $key, mixed $object): void
    {
        $this->update($key, SaManager::getSerializer()->objectToString($object));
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

    // --------------------- SaSession 读写 （默认复用 Object 读写方法，见 trait SaTokenDaoBySessionFollowObject） ---------------------

    // --------------------- 会话管理 ---------------------

    public function searchData(string $prefix, string $keyword, int $start, int $size, bool $sortType): array
    {
        return SaFoxUtil::searchList(array_keys($this->dataMap), $prefix, $keyword, $start, $size, $sortType);
    }

    // --------------------- 生命周期 ---------------------

    public function init(): void
    {
    }

    public function destroy(): void
    {
        $this->dataMap = [];
        $this->isDestroy = true;
    }

    public function isDestroy(): bool
    {
        return $this->isDestroy;
    }

    // --------------------- 内部方法 ---------------------

    /**
     * 读取数据（附带惰性过期清理）
     */
    protected function getData(string $key): ?array
    {
        if (!isset($this->dataMap[$key])) {
            return null;
        }
        $data = $this->dataMap[$key];
        // 判断是否已过期
        if ($data['expireAt'] !== self::NEVER_EXPIRE && $data['expireAt'] < time()) {
            unset($this->dataMap[$key]);
            return null;
        }
        return $data;
    }

    /**
     * 写入数据
     */
    protected function setData(string $key, string $value, int $timeout): void
    {
        if ($timeout === self::NEVER_EXPIRE) {
            $this->dataMap[$key] = ['value' => $value, 'timeout' => $timeout, 'expireAt' => self::NEVER_EXPIRE];
        } else {
            $this->dataMap[$key] = ['value' => $value, 'timeout' => $timeout, 'expireAt' => time() + $timeout];
        }
    }
}
