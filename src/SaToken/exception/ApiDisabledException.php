<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表 API 已被禁用，禁止调用
 *
 * @author click33
 * @since 1.27.0
 */
class ApiDisabledException extends SaTokenException
{
    public function __construct(string $message = 'API 已被禁用，禁止调用')
    {
        parent::__construct($message, -1);
    }
}
