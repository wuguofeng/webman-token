<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表上下文处理器无效
 *
 * @author click33
 * @since 1.19.0
 */
class InvalidContextException extends SaTokenException
{
    public function __construct(string $message = '上下文处理器无效')
    {
        parent::__construct($message, -1);
    }
}
