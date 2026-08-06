<?php

namespace SaToken\Application;

/**
 * Sa-Token 权限数据源接口
 *
 * <p> 在 Sa-Token 中，所有账号的权限、角色、封禁信息等数据，均由此接口提供（默认无任何数据，需自行实现并注入） </p>
 *
 * @author click33
 * @since 1.18.0
 */
interface StpInterface
{
    /**
     * 返回指定账号 id 所拥有的权限码集合
     */
    public function getPermissionList(mixed $loginId, string $loginType): array;

    /**
     * 返回指定账号 id 所拥有的角色标识集合
     */
    public function getRoleList(mixed $loginId, string $loginType): array;

    /**
     * 返回指定账号 id 是否被封禁（默认未封禁）
     */
    public function isDisabled(mixed $loginId, string $service): SaDisableWrapperInfo;
}
