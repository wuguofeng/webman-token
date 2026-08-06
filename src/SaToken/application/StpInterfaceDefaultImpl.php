<?php

namespace SaToken\Application;

/**
 * 权限数据源默认实现（默认不做权限校验，返回空集合）
 *
 * @author click33
 * @since 1.18.0
 */
class StpInterfaceDefaultImpl implements StpInterface
{
    public function getPermissionList(mixed $loginId, string $loginType): array
    {
        return [];
    }

    public function getRoleList(mixed $loginId, string $loginType): array
    {
        return [];
    }

    public function isDisabled(mixed $loginId, string $service): SaDisableWrapperInfo
    {
        return SaDisableWrapperInfo::createNotDisabled();
    }
}
