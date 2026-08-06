<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表请求路径无效
 *
 * @author click33
 * @since 1.34.0
 */
class RequestPathInvalidException extends SaTokenException
{
    public function __construct(string $message = '请求路径无效')
    {
        parent::__construct($message, -1);
    }
}
