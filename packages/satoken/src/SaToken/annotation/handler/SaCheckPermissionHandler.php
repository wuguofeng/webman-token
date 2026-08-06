<?php

namespace SaToken\Annotation\Handler;

use SaToken\Annotation\SaAnnotationHandlerInterface;
use SaToken\Annotation\SaCheckPermission;
use SaToken\Annotation\SaMode;
use SaToken\Exception\NotPermissionException;
use SaToken\SaManager;
use SaToken\Util\SaFoxUtil;

/**
 * 注解 SaCheckPermission 的处理器
 *
 * @author click33
 * @since 1.27.0
 */
class SaCheckPermissionHandler implements SaAnnotationHandlerInterface
{
    public function getHandlerAnnotationClass(): string
    {
        return SaCheckPermission::class;
    }

    public function check(object $at, mixed $element): void
    {
        $this->checkMethod($at, $element);
    }

    public function checkMethod(object $at, mixed $element): void
    {
        static::_checkMethod($at->type, $at->value, $at->mode, $at->orRole);
    }

    public static function _checkMethod(string $type, array $value, SaMode $mode, array $orRole): void
    {
        $stpLogic = SaManager::getStpLogicByCreate($type, false);

        $permissionArray = $value;
        try {
            if ($mode === SaMode::AND) {
                $stpLogic->checkPermissionAnd(...$permissionArray);
            } else {
                $stpLogic->checkPermissionOr(...$permissionArray);
            }
        } catch (NotPermissionException $e) {
            // 权限认证校验未通过，再开始角色认证校验
            foreach ($orRole as $role) {
                $rArr = SaFoxUtil::convertStringToArray($role);
                // 某一项 role 认证通过，则可以提前退出了，代表通过
                if ($stpLogic->hasRoleAnd(...$rArr)) {
                    return;
                }
            }
            throw $e;
        }
    }
}
