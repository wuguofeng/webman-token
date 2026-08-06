<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表 JSON 转换时出现了错误
 *
 * @author click33
 * @since 1.25.0
 */
class SaJsonConvertException extends SaTokenException
{
    public function __construct(string $message = 'JSON 转换异常')
    {
        parent::__construct($message, -1);
    }
}
