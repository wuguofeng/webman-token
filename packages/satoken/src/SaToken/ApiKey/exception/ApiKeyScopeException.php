<?php

namespace SaToken\ApiKey\Exception;

/**
 * 一个异常：代表 ApiKey Scope 相关错误
 *
 * @author click33
 * @since 1.42.0
 */
class ApiKeyScopeException extends ApiKeyException
{
    /**
     * 具体引起异常的 scope 值
     */
    public ?string $scope = null;

    public function getScope(): ?string
    {
        return $this->scope;
    }

    public function setScope(?string $scope): static
    {
        $this->scope = $scope;
        return $this;
    }

    /**
     * 如果 flag==true，则抛出 message 异常
     */
    public static function throwBy(bool $flag, string $message, int $code): void
    {
        if ($flag) {
            throw (new ApiKeyScopeException($message))->setCode($code);
        }
    }
}
