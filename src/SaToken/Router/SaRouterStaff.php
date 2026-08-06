<?php

namespace SaToken\Router;

use SaToken\Exception\BackResultException;
use SaToken\Exception\StopMatchException;

/**
 * 路由匹配操作对象
 *
 * @author click33
 * @since 1.27.0
 */
class SaRouterStaff
{
    /**
     * 是否命中的标记变量
     */
    public bool $isHit = true;

    /**
     * @return 是否命中
     */
    public function isHit(): bool
    {
        return $this->isHit;
    }

    /**
     * @param bool $isHit 命中标记
     */
    public function setHit(bool $isHit): static
    {
        $this->isHit = $isHit;
        return $this;
    }

    /**
     * 重置命中标记为 true
     */
    public function reset(): static
    {
        $this->isHit = true;
        return $this;
    }

    // ----------------- path匹配

    /**
     * 路由匹配
     *
     * @param SaHttpMethod|string|bool|array|callable ...$args 路由匹配参数
     */
    public function match(SaHttpMethod|string|bool|array|callable ...$args): static
    {
        $count = count($args);
        // pattern(, excludePattern), fun 快捷写法
        if ($count >= 2 && is_string($args[0]) && is_callable($args[$count - 1])) {
            if ($count === 3) {
                return $this->match($args[0])->notMatch($args[1])->check($args[2]);
            }
            return $this->match($args[0])->check($args[1]);
        }
        if ($this->isHit) {
            $this->isHit = $this->calcMatch($args);
        }
        return $this;
    }

    /**
     * 路由匹配排除
     */
    public function notMatch(SaHttpMethod|string|bool|array|callable ...$args): static
    {
        if ($this->isHit) {
            $this->isHit = !$this->calcMatch($args);
        }
        return $this;
    }

    /**
     * 计算是否命中（内部方法）
     */
    private function calcMatch(array $args): bool
    {
        if (count($args) === 1) {
            $first = $args[0];
            if (is_bool($first)) {
                return $first;
            }
            if (is_callable($first)) {
                return (bool)$first($this);
            }
            if (is_array($first)) {
                return SaRouter::isMatchCurrURI($first);
            }
        }
        if ($args[0] instanceof SaHttpMethod) {
            return SaRouter::isMatchCurrMethod($args);
        }
        return SaRouter::isMatchCurrURI(array_map('strval', $args));
    }

    // ----------------- Method匹配

    /**
     * Http请求方法匹配 (String)
     */
    public function matchMethod(string ...$methods): static
    {
        if ($this->isHit) {
            $this->isHit = SaRouter::isMatchCurrMethod(SaHttpMethod::toEnumArray($methods));
        }
        return $this;
    }

    /**
     * Http请求方法匹配排除 (String)
     */
    public function notMatchMethod(string ...$methods): static
    {
        if ($this->isHit) {
            $this->isHit = !SaRouter::isMatchCurrMethod(SaHttpMethod::toEnumArray($methods));
        }
        return $this;
    }

    // ----------------- 函数校验执行

    /**
     * 执行校验函数
     */
    public function check(callable $fun): static
    {
        if ($this->isHit) {
            $fun($this);
        }
        return $this;
    }

    /**
     * 自由匹配 （在 free 作用域里执行 stop() 不会跳出 Auth 函数，而是仅仅跳出 free 代码块）
     */
    public function free(callable $fun): static
    {
        if ($this->isHit) {
            try {
                $fun($this);
            } catch (StopMatchException $e) {
                // 跳出 free 自由匹配代码块
            }
        }
        return $this;
    }

    // ----------------- 提前退出

    /**
     * 停止匹配，跳出函数 (在多个匹配链中一次性跳出 Auth 函数)
     */
    public function stop(): static
    {
        if ($this->isHit) {
            throw new StopMatchException();
        }
        return $this;
    }

    /**
     * 停止匹配，结束执行，向前端返回结果
     *
     * @param mixed $result 要输出的结果
     */
    public function back(mixed $result = ''): static
    {
        if ($this->isHit) {
            throw new BackResultException($result);
        }
        return $this;
    }
}
