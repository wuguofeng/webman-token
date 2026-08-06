<?php

namespace SaToken\Annotation;

/**
 * 鉴权校验模式
 *
 * @author click33
 * @since 1.27.0
 */
enum SaMode
{
    /**
     * 必须具有所有的元素
     */
    case AND;

    /**
     * 只需具有其中一个元素
     */
    case OR;
}
