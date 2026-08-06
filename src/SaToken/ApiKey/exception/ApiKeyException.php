<?php

namespace SaToken\ApiKey\Exception;

use SaToken\Exception\SaTokenException;

/**
 * 一个异常：代表 ApiKey 相关错误
 *
 * @author click33
 * @since 1.42.0
 */
class ApiKeyException extends SaTokenException
{
    /**
     * 具体引起异常的 ApiKey 值
     */
    public ?string $apiKey = null;

    public function getApiKey(): ?string
    {
        return $this->apiKey;
    }

    public function setApiKey(?string $apiKey): static
    {
        $this->apiKey = $apiKey;
        return $this;
    }

    /**
     * 如果 flag==true，则抛出 message 异常
     */
    public static function throwBy(bool $flag, string $message, int $code): void
    {
        if ($flag) {
            throw (new ApiKeyException($message))->setCode($code);
        }
    }
}
