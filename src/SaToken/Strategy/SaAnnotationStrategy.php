<?php

namespace SaToken\Strategy;

use SaToken\Annotation\Handler\SaCheckDisableHandler;
use SaToken\Annotation\Handler\SaCheckLoginHandler;
use SaToken\Annotation\Handler\SaCheckOrHandler;
use SaToken\Annotation\Handler\SaCheckPermissionHandler;
use SaToken\Annotation\Handler\SaCheckRoleHandler;
use SaToken\Annotation\Handler\SaCheckSafeHandler;
use SaToken\Annotation\SaAnnotationHandlerInterface;
use SaToken\Annotation\SaCheckDisable;
use SaToken\Annotation\SaCheckLogin;
use SaToken\Annotation\SaCheckOr;
use SaToken\Annotation\SaCheckPermission;
use SaToken\Annotation\SaCheckRole;
use SaToken\Annotation\SaCheckSafe;
use SaToken\Annotation\SaIgnore;
use SaToken\Listener\SaTokenEventCenter;
use SaToken\Router\SaRouter;

/**
 * Sa-Token 注解鉴权相关策略
 *
 * @author click33
 * @since 1.27.0
 */
final class SaAnnotationStrategy
{
    private static ?SaAnnotationStrategy $instance = null;

    private function __construct()
    {
        $this->initDefaultStrategies();
        $this->registerDefaultAnnotationHandler();
    }

    /**
     * 获取 SaAnnotationStrategy 对象的单例引用
     */
    public static function instance(): SaAnnotationStrategy
    {
        return static::$instance ??= new static();
    }

    /**
     * 获取 SaAnnotationStrategy 对象的单例引用（兼容别名）
     */
    public static function get(): SaAnnotationStrategy
    {
        return static::instance();
    }

    // ----------------------- 所有策略

    /**
     * 注解处理器集合
     *
     * @var array<string, SaAnnotationHandlerInterface>
     */
    public array $annotationHandlerMap = [];

    /**
     * 注册所有默认的注解处理器
     */
    public function registerDefaultAnnotationHandler(): void
    {
        $this->annotationHandlerMap = [
            SaCheckLogin::class => new SaCheckLoginHandler(),
            SaCheckRole::class => new SaCheckRoleHandler(),
            SaCheckPermission::class => new SaCheckPermissionHandler(),
            SaCheckSafe::class => new SaCheckSafeHandler(),
            SaCheckDisable::class => new SaCheckDisableHandler(),
            SaCheckOr::class => new SaCheckOrHandler(),
        ];
    }

    /**
     * 注册一个注解处理器
     */
    public function registerAnnotationHandler(SaAnnotationHandlerInterface $handler): void
    {
        $this->annotationHandlerMap[$handler->getHandlerAnnotationClass()] = $handler;
        SaTokenEventCenter::doRegisterAnnotationHandler($handler);
    }

    /**
     * 注册一个注解处理器，到首位
     */
    public function registerAnnotationHandlerToFirst(SaAnnotationHandlerInterface $handler): void
    {
        $newMap = [$handler->getHandlerAnnotationClass() => $handler];
        foreach ($this->annotationHandlerMap as $class => $item) {
            $newMap[$class] = $item;
        }
        $this->annotationHandlerMap = $newMap;
        SaTokenEventCenter::doRegisterAnnotationHandler($handler);
    }

    /**
     * 移除一个注解处理器
     */
    public function removeAnnotationHandler(string $cls): void
    {
        unset($this->annotationHandlerMap[$cls]);
    }

    /**
     * 对一个 [方法] 对象进行注解校验 （注解鉴权内部实现）
     */
    public \Closure $checkMethodAnnotation;

    /**
     * 对一个 [元素] 对象进行注解校验 （注解鉴权内部实现）
     */
    public \Closure $checkElementAnnotation;

    /**
     * 从元素上获取注解
     */
    public \Closure $getAnnotation;

    /**
     * 判断一个方法或其所属类是否包含指定注解
     */
    public \Closure $isAnnotationPresent;

    private function initDefaultStrategies(): void
    {
        $this->getAnnotation = function (object $element, string $annotationClass): ?object {
            $attributes = $element->getAttributes($annotationClass);
            if (count($attributes) === 0) {
                return null;
            }
            return $attributes[0]->newInstance();
        };

        $this->isAnnotationPresent = function (object $method, string $annotationClass): bool {
            return ($this->getAnnotation)($method, $annotationClass) !== null
                || ($this->getAnnotation)($method->getDeclaringClass(), $annotationClass) !== null;
        };

        $this->checkElementAnnotation = function (object $element): void {
            // 如果此元素上标注了 @SaCheckOr，则必须在后续判断中忽略掉其指定的 append() 类型注解判断
            $ignoreClassList = [];
            $checkOr = ($this->getAnnotation)($element, SaCheckOr::class);
            if ($checkOr !== null) {
                $ignoreClassList = $checkOr->append;
            }

            // 遍历所有的注解处理器，检查此 element 是否具有这些指定的注解
            foreach ($this->annotationHandlerMap as $atClass => $handler) {
                // 忽略掉在 @SaCheckOr 中 append 字段指定的注解
                if (in_array($atClass, $ignoreClassList, true)) {
                    continue;
                }
                $annotation = ($this->getAnnotation)($element, $atClass);
                if ($annotation !== null) {
                    $handler->check($annotation, $element);
                }
            }
        };

        $this->checkMethodAnnotation = function (object $method): void {
            // 如果方法或其所属类上有 @SaIgnore 注解，则直接跳过整个校验过程
            if (($this->isAnnotationPresent)($method, SaIgnore::class)) {
                SaRouter::stop();
            }

            // 先校验方法所属类上的注解
            ($this->checkElementAnnotation)($method->getDeclaringClass());

            // 再校验方法上的注解
            ($this->checkElementAnnotation)($method);
        };
    }
}
