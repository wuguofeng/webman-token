<?php

namespace SaToken\Exception;

use SaToken\Stp\StpUtil;

/**
 * 一个异常：代表会话未能通过角色认证校验
 *
 * @author click33
 * @since 1.10.0
 */
class NotRoleException extends SaTokenException
{
    private string $role;
    private string $loginType;

    public function getRole(): string
    {
        return $this->role;
    }

    public function getLoginType(): string
    {
        return $this->loginType;
    }

    public function __construct(string $role, ?string $loginType = null)
    {
        $loginType = $loginType ?? StpUtil::getStpLogic()->getLoginType();
        parent::__construct('无此角色：' . $role, -1);
        $this->role = $role;
        $this->loginType = $loginType;
    }
}
