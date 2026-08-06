<?php

namespace SaToken\Session;

use SaToken\SaManager;
use SaToken\Strategy\SaStrategy;

/**
 * 原生 Session 操作工具类（内部）
 *
 * <p> 用于操作 SaRawSessionDelegator 所指向的原始 Session，常用于临时 Token 等模块的索引记录 </p>
 *
 * @author click33
 * @since 1.37.0
 */
class SaRawSessionUtil
{
    private function __construct()
    {
    }

    /**
     * 拼接 session 的 key
     */
    public static function splicingSessionKey(string $type, mixed $valueId): string
    {
        return SaManager::getConfig()->getTokenName() . ':raw-session:' . $type . ':' . $valueId;
    }

    /**
     * 判断此 session 是否存在
     */
    public static function isExists(string $type, mixed $valueId): bool
    {
        return SaManager::getSaTokenDao()->getSession(self::splicingSessionKey($type, $valueId)) !== null;
    }

    /**
     * 获取 session（不存在时创建）
     */
    public static function getSessionById(string $type, mixed $valueId, bool $isCreate = true): ?SaSession
    {
        $sessionId = self::splicingSessionKey($type, $valueId);
        $session = SaManager::getSaTokenDao()->getSession($sessionId);
        if ($session === null && $isCreate) {
            $session = (SaStrategy::instance()->createSession)($sessionId);
            $session->setType($type);
            SaManager::getSaTokenDao()->setSession($session, SaManager::getConfig()->getTimeout());
        }
        return $session;
    }

    /**
     * 删除 session
     */
    public static function deleteSessionById(string $type, mixed $valueId): void
    {
        SaManager::getSaTokenDao()->deleteSession(self::splicingSessionKey($type, $valueId));
    }
}
