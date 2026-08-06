<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表会话未能通过二级认证校验
 *
 * @author click33
 * @since 1.10.0
 */
class NotSafeException extends SaTokenException
{
    /** 异常提示语 */
    public const string BE_MESSAGE = '二级认证校验失败';

    private string $loginType;
    private string $tokenValue;
    private string $service;

    public function getLoginType(): string
    {
        return $this->loginType;
    }

    public function getTokenValue(): string
    {
        return $this->tokenValue;
    }

    public function getService(): string
    {
        return $this->service;
    }

    public function __construct(string $loginType, string $tokenValue, string $service)
    {
        parent::__construct(self::BE_MESSAGE . '：' . $service, -1);
        $this->tokenValue = $tokenValue;
        $this->loginType = $loginType;
        $this->service = $service;
    }
}
