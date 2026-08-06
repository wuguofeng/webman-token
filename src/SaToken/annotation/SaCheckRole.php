<?php

namespace SaToken\Annotation;

use Attribute;

/**
 * 角色校验注解
 *
 * <p> 被标注的方法/类在被访问时需要先通过角色校验 </p>
 *
 * @author click33
 * @since 1.27.0
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
class SaCheckRole
{
    public function __construct(
        /**
         * 需要校验的角色标识 [ 数组 ]
         */
        public array $value = [],
        /**
         * 验证模式：AND | OR，默认 AND
         */
        public SaMode $mode = SaMode::AND,
        /**
         * 多账号体系下所属的账号体系标识，非多账号体系无需关注此值
         */
        public string $type = '',
    ) {
    }
}
