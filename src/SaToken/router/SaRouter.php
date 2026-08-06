<?php

namespace SaToken\Router;

use SaToken\Context\SaHolder;
use SaToken\Exception\BackResultException;
use SaToken\Exception\StopMatchException;
use SaToken\Strategy\SaStrategy;

/**
 * 路由匹配操作工具类
 *
 * <p> 提供了一系列的路由匹配操作方法，一般用在全局拦截器、过滤器做路由拦截鉴权。 </p>
 * <p> 简单示例： </p>
 * <pre>
 *     // 指定一条 match 规则
 *     SaRouter::match('/**')
 *         ->notMatch('/user/doLogin')        // 排除掉的 path 列表，可以写多个
 *         ->check(function () {
 *             StpUtil::checkLogin();         // 要执行的校验动作
 *         });
 * </pre>
 *
 * @author click33
 * @since 1.27.0
 */
final class SaRouter
{
    private function __construct()
    {
    }

    // -------------------- 路由匹配相关 --------------------

    /**
     * 路由匹配
     *
     * @param string|array $patterns 路由匹配符（单个字符串或字符串集合）
     * @param string $path 被匹配的路由
     */
    public static function isMatch(string|array $patterns, string $path): bool
    {
        if (is_array($patterns)) {
            if (count($patterns) === 0) {
                return false;
            }
            foreach ($patterns as $pattern) {
                if (self::isMatch((string)$pattern, $path)) {
                    return true;
                }
            }
            return false;
        }
        return (SaStrategy::instance()->routeMatcher)($patterns, $path);
    }

    /**
     * Http请求方法匹配
     *
     * @param SaHttpMethod[] $methods Http请求方法断言数组
     * @param string $methodString Http请求方法
     */
    public static function isMatchMethods(array $methods, string $methodString): bool
    {
        if (count($methods) === 0) {
            return false;
        }
        foreach ($methods as $method) {
            if ($method === SaHttpMethod::ALL || ($method !== null && strcasecmp($method->name, $methodString) === 0)) {
                return true;
            }
        }
        return false;
    }

    // ------ 使用当前URI匹配

    /**
     * 路由匹配 (使用当前URI)
     */
    public static function isMatchCurrURI(string|array $patterns): bool
    {
        return self::isMatch($patterns, SaHolder::getRequest()->getRequestPath());
    }

    /**
     * Http请求方法匹配 (使用当前请求方式)
     *
     * @param SaHttpMethod[] $methods Http请求方法断言数组
     */
    public static function isMatchCurrMethod(array $methods): bool
    {
        return self::isMatchMethods($methods, SaHolder::getRequest()->getMethod());
    }

    // -------------------- 开始匹配 --------------------

    /**
     * 初始化一个 SaRouterStaff，开始匹配
     */
    public static function newMatch(): SaRouterStaff
    {
        return new SaRouterStaff();
    }

    // ----------------- path匹配

    /**
     * 路由匹配
     */
    public static function match(SaHttpMethod|string|bool|array|callable ...$args): SaRouterStaff
    {
        return (new SaRouterStaff())->match(...$args);
    }

    /**
     * 路由匹配排除
     */
    public static function notMatch(SaHttpMethod|string|bool|array|callable ...$args): SaRouterStaff
    {
        return (new SaRouterStaff())->notMatch(...$args);
    }

    /**
     * Http请求方法匹配 (String)
     */
    public static function matchMethod(string ...$methods): SaRouterStaff
    {
        return (new SaRouterStaff())->matchMethod(...$methods);
    }

    /**
     * Http请求方法匹配排除 (String)
     */
    public static function notMatchMethod(string ...$methods): SaRouterStaff
    {
        return (new SaRouterStaff())->notMatchMethod(...$methods);
    }

    // -------------------- 提前退出 --------------------

    /**
     * 停止匹配，跳出函数 (在多个匹配链中一次性跳出 Auth 函数)
     */
    public static function stop(): SaRouterStaff
    {
        throw new StopMatchException();
    }

    /**
     * 停止匹配，结束执行，向前端返回结果
     *
     * @param mixed $result 要输出的结果
     */
    public static function back(mixed $result = ''): SaRouterStaff
    {
        throw new BackResultException($result);
    }
}
