<?php

namespace SaToken\Annotation\Handler;

use SaToken\Annotation\SaAnnotationHandlerInterface;
use SaToken\Annotation\SaCheckRole;
use SaToken\Annotation\SaMode;
use SaToken\SaManager;

/**
 * 注解 SaCheckRole 的处理器
 *
 * @author click33
 * @since 1.27.0
 */
class SaCheckRoleHandler implements SaAnnotationHandlerInterface
{
    public function getHandlerAnnotationClass(): string
    {
        return SaCheckRole::class;
    }

    public function check(object $at, mixed $element): void
    {
        $this->checkMethod($at, $element);
    }

    public function checkMethod(object $at, mixed $element): void
    {
        static::_checkMethod($at->type, $at->value, $at->mode);
    }

    public static function _checkMethod(string $type, array $value, SaMode $mode): void
    {
        $stpLogic = SaManager::getStpLogicByCreate($type, false);

        $roleArray = $value;
        if ($mode === SaMode::AND) {
            $stpLogic->checkRoleAnd(...$roleArray);
        } else {
            $stpLogic->checkRoleOr(...$roleArray);
        }
    }
}
