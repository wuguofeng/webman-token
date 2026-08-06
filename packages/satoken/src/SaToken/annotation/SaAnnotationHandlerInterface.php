<?php

namespace SaToken\Annotation;

/**
 * Sa-Token 注解处理器接口
 *
 * <p>
 *     通过实现此接口并注册到 SaTokenEventCenter，即可拦截框架内置注解（SaCheckLogin、SaCheckPermission 等）
 *     或扩展自己的业务注解。
 * </p>
 *
 * @author click33
 * @since 1.36.0
 */
interface SaAnnotationHandlerInterface
{
    /**
     * 获取此处理器绑定的注解 class
     */
    public function getHandlerAnnotationClass(): string;

    /**
     * 注解校验方法（在目标方法执行前调用，校验失败抛异常）
     *
     * @param object $at 注解实例
     * @param mixed $element 被注解的元素（方法、类等）
     */
    public function check(object $at, mixed $element): void;

    /**
     * 注解校验方法（直接对注解执行校验）
     */
    public function checkMethod(object $at, mixed $element): void;
}
