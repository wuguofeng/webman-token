<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表当前不是 Web 上下文
 *
 * <p> 在非 Web 上下文（如纯函数、定时任务、消息队列）中调用需要 Web 上下文的 API 时抛出 </p>
 *
 * @author click33
 * @since 1.19.0
 */
class NotWebContextException extends SaTokenException
{
    public function __construct(string $message = '当前环境并非 Web 上下文，无法调用此方法')
    {
        parent::__construct($message, -1);
    }
}
