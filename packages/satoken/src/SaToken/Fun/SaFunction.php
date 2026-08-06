<?php

namespace SaToken\Fun;

/**
 * 无形参、无返回值的函数式接口，方便开发者进行闭包风格调用
 *
 * @author click33
 * @since 1.13.0
 */
interface SaFunction
{
    /**
     * 执行的方法
     */
    public function run(): void;
}
