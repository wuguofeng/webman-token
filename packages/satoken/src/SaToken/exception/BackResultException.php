<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表停止匹配，进入 Controller
 *
 * <p> 在 SaRouter 中调用 back() 方法时，直接返回指定结果，不再继续匹配 </p>
 *
 * @author click33
 * @since 1.10.0
 */
class BackResultException extends SaTokenException
{
    public mixed $result;

    public function __construct(mixed $result)
    {
        parent::__construct((string)$result, -1);
        $this->result = $result;
    }
}
