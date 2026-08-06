<?php

namespace SaToken\Exception;

/**
 * 一个异常：代表当前账号未通过服务封禁校验
 *
 * @author click33
 * @since 1.10.0
 */
class DisableServiceException extends SaTokenException
{
    /** 异常提示语 */
    public const string BE_MESSAGE = '此账号已被禁止访问服务：';

    private string $loginType;
    private mixed $loginId;
    private string $service;
    private int $level;
    private int $limitLevel;
    private int $disableTime;

    public function getLoginType(): string
    {
        return $this->loginType;
    }

    public function getLoginId(): mixed
    {
        return $this->loginId;
    }

    public function getService(): string
    {
        return $this->service;
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function getLimitLevel(): int
    {
        return $this->limitLevel;
    }

    public function getDisableTime(): int
    {
        return $this->disableTime;
    }

    public function __construct(string $loginType, mixed $loginId, string $service, int $level, int $limitLevel, int $disableTime)
    {
        parent::__construct(self::BE_MESSAGE . $service, -1);
        $this->loginId = $loginId;
        $this->loginType = $loginType;
        $this->service = $service;
        $this->level = $level;
        $this->limitLevel = $limitLevel;
        $this->disableTime = $disableTime;
    }
}
