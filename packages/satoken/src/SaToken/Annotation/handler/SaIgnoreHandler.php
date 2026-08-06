<?php

namespace SaToken\Annotation\Handler;

use SaToken\Annotation\SaAnnotationHandlerInterface;
use SaToken\Annotation\SaIgnore;
use SaToken\Router\SaRouter;

/**
 * 注解 SaIgnore 的处理器
 *
 * <p> 自 v1.43.0 版本起，SaIgnore 注解处理逻辑已转移到全局策略中，此处理器代码仅做留档 </p>
 *
 * @author click33
 * @since 1.27.0
 */
class SaIgnoreHandler implements SaAnnotationHandlerInterface
{
    public function getHandlerAnnotationClass(): string
    {
        return SaIgnore::class;
    }

    public function check(object $at, mixed $element): void
    {
        $this->checkMethod($at, $element);
    }

    public function checkMethod(object $at, mixed $element): void
    {
        static::_checkMethod();
    }

    public static function _checkMethod(): void
    {
        SaRouter::stop();
    }
}
