<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表未能获取到有效的上下文
 *
 * @author click33
 * @since 1.19.0
 */
class SaTokenContextException extends SaTokenException
{
    public function __construct(string $message = '未能获取到有效的上下文')
    {
        parent::__construct($message, -1);
    }
}
