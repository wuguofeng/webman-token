<?php

namespace SaToken\Session;

/**
 * 原生 Session 委托器
 *
 * <p> 以一个命名空间（type）为粒度，操作该命名空间下所有原始 Session </p>
 *
 * @author click33
 * @since 1.37.0
 */
class SaRawSessionDelegator
{
    public string $type;

    public function __construct(string $type)
    {
        $this->type = $type;
    }

    public function isExists(mixed $valueId): bool
    {
        return SaRawSessionUtil::isExists($this->type, $valueId);
    }

    public function getSessionById(mixed $valueId, bool $isCreate = true): ?SaSession
    {
        return SaRawSessionUtil::getSessionById($this->type, $valueId, $isCreate);
    }

    public function deleteSessionById(mixed $valueId): void
    {
        SaRawSessionUtil::deleteSessionById($this->type, $valueId);
    }
}
