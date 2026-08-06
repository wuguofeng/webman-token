<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表同源认证校验失败
 *
 * @author click33
 * @since 1.10.0
 */
class SameTokenInvalidException extends SaTokenException
{
    public const string BE_MESSAGE = 'SaSame-Token 校验失败';

    private string $token;

    public function getToken(): string
    {
        return $this->token;
    }

    public function __construct(string $token)
    {
        parent::__construct(self::BE_MESSAGE . '：' . $token, -1);
        $this->token = $token;
    }
}
