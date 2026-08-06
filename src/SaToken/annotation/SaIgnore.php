<?php

namespace SaToken\Annotation;

use Attribute;

/**
 * 注解鉴权忽略注解
 *
 * <p> 被标注的方法/类在注解鉴权时被直接跳过，不做任何校验 </p>
 *
 * @author click33
 * @since 1.27.0
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
class SaIgnore
{
}
