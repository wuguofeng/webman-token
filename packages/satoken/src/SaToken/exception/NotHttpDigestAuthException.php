<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表未能通过 Http Digest 认证校验
 *
 * @author click33
 * @since 1.42.0
 */
class NotHttpDigestAuthException extends SaTokenException
{
    public function __construct(string $message = '未能通过 Http Digest 认证校验')
    {
        parent::__construct($message, -1);
    }
}
