<?php

namespace SaToken\Annotation\Handler;

use SaToken\Annotation\SaAnnotationHandlerInterface;
use SaToken\Annotation\SaCheckSafe;
use SaToken\SaManager;

/**
 * 注解 SaCheckSafe 的处理器
 *
 * @author click33
 * @since 1.27.0
 */
class SaCheckSafeHandler implements SaAnnotationHandlerInterface
{
    public function getHandlerAnnotationClass(): string
    {
        return SaCheckSafe::class;
    }

    public function check(object $at, mixed $element): void
    {
        $this->checkMethod($at, $element);
    }

    public function checkMethod(object $at, mixed $element): void
    {
        static::_checkMethod($at->type, $at->value);
    }

    public static function _checkMethod(string $type, string $value): void
    {
        $stpLogic = SaManager::getStpLogicByCreate($type, false);

        $stpLogic->checkSafeByService($value);
    }
}
