<?php

namespace SaToken\ApiKey\Annotation;

use Attribute;
use SaToken\Annotation\SaMode;

/**
 * API Key 校验：指定请求中必须包含有效的 ApiKey ，并且包含指定的 scope
 *
 * <p> 可标注在方法、类上（效果等同于标注在此类的所有方法上） </p>
 *
 * @author click33
 * @since 1.42.0
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
class SaCheckApiKey
{
    public function __construct(
        /**
         * 指定 API key 必须包含的权限 [ 数组 ]
         */
        public array $scope = [],
        /**
         * 验证模式：AND | OR，默认AND
         */
        public SaMode $mode = SaMode::AND,
    ) {
    }
}
