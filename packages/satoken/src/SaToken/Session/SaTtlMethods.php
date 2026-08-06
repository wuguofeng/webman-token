<?php

namespace SaToken\Session;

use SaToken\Dao\SaTokenDao;

/**
 * TTL 计算相关方法（临时 Token、Same-Token 等模块复用）
 *
 * @author click33
 * @since 1.37.0
 */
trait SaTtlMethods
{
    /**
     * 新建 token 值列表
     */
    public function newTokenValueList(): array
    {
        return [];
    }

    /**
     * 新建 token 索引 Map
     */
    public function newTokenIndexMap(): array
    {
        return [];
    }

    /**
     * 从一批 ttl 中获取最大值（存在 -1 则返回 -1）
     */
    public function getMaxTtl(array $ttlList): int
    {
        $maxTtl = 0;
        foreach ($ttlList as $ttl) {
            if ($ttl === SaTokenDao::NEVER_EXPIRE) {
                $maxTtl = SaTokenDao::NEVER_EXPIRE;
                break;
            }
            if ($ttl > $maxTtl) {
                $maxTtl = $ttl;
            }
        }
        return $maxTtl;
    }

    /**
     * 从一批过期时间戳中获取最大的 ttl
     */
    public function getMaxTtlByExpireTime(array $expireTimeList): int
    {
        $maxTtl = 0;
        foreach ($expireTimeList as $expireTime) {
            $ttl = $this->expireTimeToTtl($expireTime);
            if ($ttl === SaTokenDao::NEVER_EXPIRE) {
                $maxTtl = SaTokenDao::NEVER_EXPIRE;
                break;
            }
            if ($ttl > $maxTtl) {
                $maxTtl = $ttl;
            }
        }
        return $maxTtl;
    }

    /**
     * ttl 转过期时间戳
     */
    public function ttlToExpireTime(int $ttl): int
    {
        if ($ttl === SaTokenDao::NEVER_EXPIRE) {
            return SaTokenDao::NEVER_EXPIRE;
        }
        return time() + $ttl;
    }

    /**
     * 过期时间戳转 ttl
     */
    public function expireTimeToTtl(int $expireTime): int
    {
        if ($expireTime === SaTokenDao::NEVER_EXPIRE) {
            return SaTokenDao::NEVER_EXPIRE;
        }
        return $expireTime - time();
    }
}
