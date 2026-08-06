<?php

namespace SaToken\Application;

use SaToken\Dao\SaTokenDao;
use SaToken\SaManager;
use SaToken\Util\SaFoxUtil;

/**
 * Application Model，全局作用域的读取值对象。
 *
 * <p> 在应用全局范围内: 存值、取值。数据在应用重启后失效，如果集成了 Redis，则在 Redis 重启后失效。
 *
 * @author click33
 * @since 1.31.0
 */
class SaApplication implements SaSetValueInterface
{
    /**
     * 默认实例
     */
    public static SaApplication $defaultInstance;

    public static function getDefaultInstance(): SaApplication
    {
        return self::$defaultInstance ??= new self();
    }

    // ---- 实现接口存取值方法

    /**
     * 取值
     */
    public function get(string $key): mixed
    {
        return SaManager::getSaTokenDao()->getObject($this->splicingDataKey($key));
    }

    /**
     * 写值
     */
    public function set(string $key, mixed $value): mixed
    {
        return $this->setByTtl($key, $value, SaTokenDao::NEVER_EXPIRE);
    }

    /**
     * 写值
     *
     * @param int $ttl 有效时间（单位：秒）
     */
    public function setByTtl(string $key, mixed $value, int $ttl): static
    {
        SaManager::getSaTokenDao()->setObject($this->splicingDataKey($key), $value, $ttl);
        return $this;
    }

    /**
     * 删值
     */
    public function delete(string $key): mixed
    {
        SaManager::getSaTokenDao()->deleteObject($this->splicingDataKey($key));
        return $this;
    }

    /**
     * 写值（只有在此 key 原本无值的情况下才会写入）
     */
    public function setByNull(string $key, mixed $value): mixed
    {
        if (!$this->has($key)) {
            $this->set($key, $value);
        }
        return $this;
    }

    // ---- 便捷取值方法

    /**
     * 取值（如果值为 null，则执行 fun 函数获取值，并把函数返回值写入缓存）
     */
    public function getByFun(string $key, callable $fun): mixed
    {
        $value = $this->get($key);
        if ($value === null) {
            $value = $fun();
            $this->set($key, $value);
        }
        return $value;
    }

    /**
     * 取值（指定默认值）
     */
    public function getOrDefault(string $key, mixed $defaultValue = null): mixed
    {
        $value = $this->get($key);
        if ($this->valueIsNull($value)) {
            return is_callable($defaultValue) ? $defaultValue() : $defaultValue;
        }
        return $this->getValueByDefaultValue($value, $defaultValue);
    }

    /**
     * 取值（转 string 类型）
     */
    public function getString(string $key): ?string
    {
        $value = $this->get($key);
        if ($value === null) {
            return null;
        }
        return (string)$value;
    }

    /**
     * 取值（转 int 类型）
     */
    public function getInt(string $key): int
    {
        return $this->getValueByDefaultValue($this->get($key), 0);
    }

    /**
     * 取值（转 long 类型）
     */
    public function getLong(string $key): int
    {
        return $this->getValueByDefaultValue($this->get($key), 0);
    }

    /**
     * 取值（转 double 类型）
     */
    public function getDouble(string $key): float
    {
        return $this->getValueByDefaultValue($this->get($key), 0.0);
    }

    /**
     * 取值（转 float 类型）
     */
    public function getFloat(string $key): float
    {
        return $this->getValueByDefaultValue($this->get($key), 0.0);
    }

    /**
     * 取值（指定转换类型）
     */
    public function getModel(string $key, string $cs): mixed
    {
        return SaFoxUtil::getValueByType($this->get($key), $cs);
    }

    /**
     * 取值（指定转换类型，并指定值为 null 时返回的默认值）
     */
    public function getModelWithDefault(string $key, string $cs, mixed $defaultValue): mixed
    {
        $model = $this->getModel($key, $cs);
        return $this->valueIsNull($model) ? $defaultValue : $model;
    }

    /**
     * 是否含有某个 key
     */
    public function has(string $key): bool
    {
        return !$this->valueIsNull($this->get($key));
    }

    // ---- 其它方法

    /**
     * 返回当前存入的所有 key
     */
    public function keys(): array
    {
        $prefix = $this->splicingDataKey('');
        $list = SaManager::getSaTokenDao()->searchData($prefix, '', 0, -1, true);
        $prefixLength = strlen($prefix);
        return array_map(fn(string $key) => substr($key, $prefixLength), $list);
    }

    /**
     * 清空当前存入的所有 key
     */
    public function clear(): void
    {
        foreach ($this->keys() as $key) {
            $this->delete($key);
        }
    }

    /**
     * 拼接 key：当存入一个变量时，应该使用的 key
     */
    public function splicingDataKey(string $key): string
    {
        return SaManager::getConfig()->getTokenName() . ':var:' . $key;
    }

    // ---- 内部工具方法

    /**
     * 判断一个值是否为 null
     */
    public function valueIsNull(mixed $value): bool
    {
        return $value === null || $value === '';
    }

    /**
     * 根据默认值来获取值
     */
    public function getValueByDefaultValue(mixed $value, mixed $defaultValue): mixed
    {
        if ($this->valueIsNull($value)) {
            return $defaultValue;
        }
        return SaFoxUtil::getValueByType($value, get_debug_type($defaultValue));
    }
}
