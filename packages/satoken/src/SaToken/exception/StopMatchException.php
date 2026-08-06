<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表停止匹配，进入 Controller
 *
 * @author click33
 * @since 1.10.0
 */
class StopMatchException extends SaTokenException
{
    public function __construct()
    {
        parent::__construct('stop match', -1);
    }
}
