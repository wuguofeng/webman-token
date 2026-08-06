<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表未实现具体的业务模块
 *
 * @author click33
 * @since 1.10.0
 */
class NotImplException extends SaTokenException
{
    public function __construct(string $message = '未实现具体的业务模块')
    {
        parent::__construct($message, -1);
    }
}
