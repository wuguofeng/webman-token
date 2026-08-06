<?php

namespace SaToken\Annotation\Handler;

use SaToken\Annotation\SaAnnotationHandlerInterface;
use SaToken\Annotation\SaCheckDisable;
use SaToken\SaManager;

/**
 * 注解 SaCheckDisable 的处理器
 *
 * @author click33
 * @since 1.27.0
 */
class SaCheckDisableHandler implements SaAnnotationHandlerInterface
{
    public function getHandlerAnnotationClass(): string
    {
        return SaCheckDisable::class;
    }

    public function check(object $at, mixed $element): void
    {
        $this->checkMethod($at, $element);
    }

    public function checkMethod(object $at, mixed $element): void
    {
        static::_checkMethod($at->type, $at->value, $at->level);
    }

    public static function _checkMethod(string $type, array $value, int $level): void
    {
        $stpLogic = SaManager::getStpLogicByCreate($type, false);

        $loginId = $stpLogic->getLoginId();
        foreach ($value as $service) {
            $stpLogic->checkDisableLevel($loginId, $service, $level);
        }
    }
}
