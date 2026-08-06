<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表 TOTP 动态口令校验失败
 *
 * @author click33
 * @since 1.44.0
 */
class TotpAuthException extends SaTokenException
{
    public function __construct(string $message = 'TOTP 动态口令校验失败')
    {
        parent::__construct($message, -1);
    }
}
