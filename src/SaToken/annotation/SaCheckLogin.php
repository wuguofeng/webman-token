<?php

namespace SaToken\Annotation;

use Attribute;

/**
 * 登录校验注解
 *
 * <p> 被标注的方法/类在被访问时需要先通过登录校验 </p>
 *
 * @author click33
 * @since 1.27.0
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
class SaCheckLogin
{
    public function __construct(
        /**
         * 多账号体系下所属的账号体系标识，非多账号体系无需关注此值
         */
        public string $type = '',
    ) {
    }
}
