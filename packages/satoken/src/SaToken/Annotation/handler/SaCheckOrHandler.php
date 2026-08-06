<?php

namespace SaToken\Annotation\Handler;

use SaToken\Annotation\SaAnnotationHandlerInterface;
use SaToken\Annotation\SaCheckOr;
use SaToken\Exception\SaTokenException;
use SaToken\Strategy\SaAnnotationStrategy;

/**
 * 注解 SaCheckOr 的处理器
 *
 * @author click33
 * @since 1.27.0
 */
class SaCheckOrHandler implements SaAnnotationHandlerInterface
{
    public function getHandlerAnnotationClass(): string
    {
        return SaCheckOr::class;
    }

    public function check(object $at, mixed $element): void
    {
        $this->checkMethod($at, $element);
    }

    public function checkMethod(object $at, mixed $element): void
    {
        static::_checkMethod($at->login, $at->role, $at->permission, $at->safe, $at->disable, $at->append, $element);
    }

    public static function _checkMethod(
        array $login,
        array $role,
        array $permission,
        array $safe,
        array $disable,
        array $append,
        mixed $element
    ): void {
        // 先把所有注解塞到一个 list 里
        $annotationList = [];
        foreach ([$login, $role, $permission, $safe, $disable] as $list) {
            foreach ($list as $item) {
                $annotationList[] = $item;
            }
        }
        foreach ($append as $annotationClass) {
            $annotation = (SaAnnotationStrategy::instance()->getAnnotation)($element, $annotationClass);
            if ($annotation !== null) {
                $annotationList[] = $annotation;
            }
        }

        // 如果 annotationList 为空，说明 SaCheckOr 上不包含任何注解校验，我们直接跳过即可
        if (count($annotationList) === 0) {
            return;
        }

        // 逐个开始校验
        $errorList = [];
        foreach ($annotationList as $item) {
            try {
                $handler = SaAnnotationStrategy::instance()->annotationHandlerMap[get_class($item)] ?? null;
                if ($handler === null) {
                    throw new SaTokenException('未注册的注解处理器：' . get_class($item));
                }
                $handler->check($item, $element);
                // 只要有一个校验通过，就可以直接返回了
                return;
            } catch (SaTokenException $e) {
                $errorList[] = $e;
            }
        }

        // 执行至此，说明所有注解校验都通过不了，此时 errorList 里面会有多个异常，我们随便抛出一个即可
        throw $errorList[0];
    }
}
