<?php

namespace SaToken\Exception;

use SaToken\Stp\StpUtil;

/**
 * 一个异常：代表会话未能通过权限认证校验
 *
 * @author click33
 * @since 1.10.0
 */
class NotPermissionException extends SaTokenException
{
    private string $permission;
    private string $loginType;

    public function getPermission(): string
    {
        return $this->permission;
    }

    public function getLoginType(): string
    {
        return $this->loginType;
    }

    public function __construct(string $permission, ?string $loginType = null)
    {
        $loginType = $loginType ?? StpUtil::getStpLogic()->getLoginType();
        parent::__construct('无此权限：' . $permission, -1);
        $this->permission = $permission;
        $this->loginType = $loginType;
    }
}
