<?php

namespace SaToken\Dao;

use SaToken\SaManager;
use SaToken\Session\SaSession;
use SaToken\Strategy\SaStrategy;

/**
 * Sa-Token 持久层 SaSession 读写默认实现
 *
 * <p> SaSession 的读写默认复用 Object 读写方法，在反序列化时借助类型信息重建对象 </p>
 *
 * @author click33
 * @since 1.37.0
 */
trait SaTokenDaoBySessionFollowObject
{
    public function getSession(string $sessionId): ?SaSession
    {
        return $this->getObjectByType($sessionId, SaStrategy::instance()->sessionClassType);
    }

    public function setSession(SaSession $session, int $timeout): void
    {
        $this->setObject($session->getId(), $session, $timeout);
    }

    public function updateSession(SaSession $session): void
    {
        $this->updateObject($session->getId(), $session);
    }

    public function deleteSession(string $sessionId): void
    {
        $this->deleteObject($sessionId);
    }

    public function getSessionTimeout(string $sessionId): int
    {
        return $this->getObjectTimeout($sessionId);
    }

    public function updateSessionTimeout(string $sessionId, int $timeout): void
    {
        $this->updateObjectTimeout($sessionId, $timeout);
    }

    /**
     * 获取 Object，并指定其类型
     */
    abstract public function getObjectByType(string $key, string $classType): mixed;
}
