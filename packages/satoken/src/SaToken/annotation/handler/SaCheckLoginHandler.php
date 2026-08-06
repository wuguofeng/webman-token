<?php

namespace SaToken\Annotation\Handler;

use SaToken\Annotation\SaCheckLogin;
use SaToken\Annotation\SaAnnotationHandlerInterface;
use SaToken\SaManager;

/**
 * 注解 SaCheckLogin 的处理器
 *
 * @author click33
 * @since 1.27.0
 */
class SaCheckLoginHandler implements SaAnnotationHandlerInterface
{
    public function getHandlerAnnotationClass(): string
    {
        return SaCheckLogin::class;
    }

    public function check(object $at, mixed $element): void
    {
        $this->checkMethod($at, $element);
    }

    public function checkMethod(object $at, mixed $element): void
    {
        static::_checkMethod($at->type);
    }

    public static function _checkMethod(string $type): void
    {
        $stpLogic = SaManager::getStpLogicByCreate($type, false);

        $stpLogic->checkLogin();
    }
}
