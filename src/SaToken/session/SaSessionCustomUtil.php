<?php

namespace SaToken\Session;

use SaToken\SaManager;
use SaToken\Strategy\SaStrategy;
use SaToken\Util\SaTokenConsts;

/**
 * Sa-Token 自定义会话（Session）工具类
 *
 * <p> 所谓自定义 Session，即用户可以完全自主操控的会话，常用于数据持久化 </p>
 *
 * @author click33
 * @since 1.20.0
 */
class SaSessionCustomUtil
{
    public static string $sessionKey = 'custom';

    private function __construct()
    {
    }

    /**
     * 拼接 key：session 的 key 前缀
     */
    public static function splicingSessionKey(string $sessionId): string
    {
        return SaManager::getConfig()->getTokenName() . ':' . static::$sessionKey . ':session:' . $sessionId;
    }

    /**
     * 判断此 session 是否在持久化库中
     */
    public static function isExists(string $sessionId): bool
    {
        return SaManager::getSaTokenDao()->getSession(static::splicingSessionKey($sessionId)) !== null;
    }

    /**
     * 获取指定 session（不存在时创建）
     */
    public static function getSessionById(string $sessionId, bool $isCreate = true): ?SaSession
    {
        $session = SaManager::getSaTokenDao()->getSession(static::splicingSessionKey($sessionId));
        if ($session === null && $isCreate) {
            $session = (SaStrategy::instance()->createSession)(static::splicingSessionKey($sessionId));
            $session->setType(SaTokenConsts::SESSION_TYPE__CUSTOM);
            SaManager::getSaTokenDao()->setSession($session, SaManager::getConfig()->getTimeout());
        }
        return $session;
    }

    /**
     * 删除指定 session
     */
    public static function deleteSessionById(string $sessionId): void
    {
        SaManager::getSaTokenDao()->deleteSession(static::splicingSessionKey($sessionId));
    }
}
