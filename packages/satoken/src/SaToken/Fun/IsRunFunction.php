<?php

namespace SaToken\Fun;

/**
 * lambda 表达式辅助封装：根据 Boolean 变量，决定是否执行一个函数
 *
 * @author click33
 * @since 1.13.0
 */
class IsRunFunction
{
/**

     * 变量
     */
    public readonly bool $isRun;

/**

     * 设定一个变量，如果为true，则执行exe函数
     *
     * @param bool $isRun 变量
     */
    public function __construct(bool $isRun)
    {
        $this->isRun = $isRun;
    }

/**

     * 当 isRun == true 时执行此函数
     *
     * @param SaFunction|\Closure $function 函数
     * @return $this 对象自身
     */
    public function exe(SaFunction|\Closure $function): static
    {
        if ($this->isRun) {
            $this->runFunction($function);
        }
        return $this;
    }

/**

     * 当 isRun == false 时执行此函数
     *
     * @param SaFunction|\Closure $function 函数
     * @return $this 对象自身
     */
    public function noExe(SaFunction|\Closure $function): static
    {
        if (!$this->isRun) {
            $this->runFunction($function);
        }
        return $this;
    }

/**

     * 执行函数（兼容 SaFunction 与闭包两种传参方式）
     */
    protected function runFunction(SaFunction|\Closure $function): void
    {
        if ($function instanceof SaFunction) {
            $function->run();
        } else {
            $function();
        }
    }
}
