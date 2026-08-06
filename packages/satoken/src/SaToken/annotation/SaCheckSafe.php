<?php

namespace SaToken\Annotation;

use Attribute;
use SaToken\Util\SaTokenConsts;

/**
 * 二级认证校验注解
 *
 * <p> 被标注的方法/类在被访问时需要先通过二级认证校验 </p>
 *
 * @author click33
 * @since 1.27.0
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
class SaCheckSafe
{
    public function __construct(
        /**
         * 要校验的服务
         */
        public string $value = SaTokenConsts::DEFAULT_SAFE_AUTH_SERVICE,
        /**
         * 多账号体系下所属的账号体系标识，非多账号体系无需关注此值
         */
        public string $type = '',
    ) {
    }
}
