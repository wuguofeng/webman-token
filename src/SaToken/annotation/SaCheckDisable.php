<?php

namespace SaToken\Annotation;

use Attribute;
use SaToken\Util\SaTokenConsts;

/**
 * 账号封禁校验注解
 *
 * <p> 被标注的方法/类在被访问时需要先通过封禁校验 </p>
 *
 * @author click33
 * @since 1.27.0
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
class SaCheckDisable
{
    public function __construct(
        /**
         * 服务标识 （具体你要校验是否禁用的服务名称）
         */
        public array $value = [SaTokenConsts::DEFAULT_DISABLE_SERVICE],
        /**
         * 封禁等级（如果当前账号的被封禁等级 ≥ 此值，请求就无法进入方法）
         */
        public int $level = SaTokenConsts::DEFAULT_DISABLE_LEVEL,
        /**
         * 多账号体系下所属的账号体系标识，非多账号体系无需关注此值
         */
        public string $type = '',
    ) {
    }
}
