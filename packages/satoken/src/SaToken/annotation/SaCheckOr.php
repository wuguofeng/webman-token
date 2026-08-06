<?php

namespace SaToken\Annotation;

use Attribute;

/**
 * 注解校验合集，只要其内部指定的任意一个注解校验通过，即可通过校验
 *
 * @author click33
 * @since 1.27.0
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
class SaCheckOr
{
    public function __construct(
        /**
         * 设定 @SaCheckLogin，参考 {@see SaCheckLogin}
         */
        public array $login = [],
        /**
         * 设定 @SaCheckRole，参考 {@see SaCheckRole}
         */
        public array $role = [],
        /**
         * 设定 @SaCheckPermission，参考 {@see SaCheckPermission}
         */
        public array $permission = [],
        /**
         * 设定 @SaCheckSafe，参考 {@see SaCheckSafe}
         */
        public array $safe = [],
        /**
         * 设定 @SaCheckDisable，参考 {@see SaCheckDisable}
         */
        public array $disable = [],
        /**
         * 需要追加抓取的注解 Class (只能填写 Sa-Token 相关注解类型)
         */
        public array $append = [],
    ) {
    }
}
