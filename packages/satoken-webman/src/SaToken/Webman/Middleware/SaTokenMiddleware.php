<?php

namespace SaToken\Webman\Middleware;

use ReflectionMethod;
use SaToken\Dao\SaTokenDao;
use SaToken\Exception\BackResultException;
use SaToken\Exception\StopMatchException;
use SaToken\SaManager;
use SaToken\Strategy\SaAnnotationStrategy;
use SaToken\Strategy\SaStrategy;
use SaToken\Webman\Model\SaRequestForWebman;
use SaToken\Webman\Model\SaResponseForWebman;
use SaToken\Webman\Model\SaStorageForWebman;
use SaToken\Webman\SaTokenContextForWebman;
use SaToken\Webman\Util\SaAntPathMatcher;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

/**
 * Sa-Token webman 中间件
 *
 * <p> 提供四合一能力：上下文初始化、路由拦截（SaRouter）、注解鉴权、跨域（CORS） </p>
 *
 * <p> 未显式传入构造参数时，自动读取插件配置 config('plugin.satoken.app')，
 * 并一次性初始化 SaManager（核心配置 / 持久层 / 权限数据源 / 路由匹配器）</p>
 *
 * <pre>
 * // 直接使用（或注册为全局中间件）
 * new SaTokenMiddleware([
 *     'auth'       => function () {
 *         SaRouter::match('/**')->notMatch(['/login', '/register'])->check(fn() => StpUtil::checkLogin());
 *     },
 *     'annotation' => true,
 *     'cors'       => true,
 * ])
 * </pre>
 *
 * @author click33
 * @since 1.10.0
 */
class SaTokenMiddleware implements MiddlewareInterface
{
    /**
     * 标记：当前进程是否已完成 SaManager 初始化
     */
    protected bool $managerInitialized = false;

    /**
     * @param array{
     *     config?: array,
     *     dao?: SaTokenDao|callable|string|null,
     *     stp?: object|callable|null,
     *     auth?: callable,
     *     annotation?: bool,
     *     cors?: bool|array,
     *     routeMatcher?: callable|null
     * } $options
     */
    public function __construct(protected array $options = [])
    {
    }

    public function process(Request $request, callable $handler): Response
    {
        $this->options = $this->loadOptions();

        // 0. 初始化 SaManager（仅首次，进程内一次性）
        $this->initManager($this->options);

        $saReq = new SaRequestForWebman($request);
        $saRes = new SaResponseForWebman($request->response ?? new Response());
        $saStg = new SaStorageForWebman();
        $context = new SaTokenContextForWebman();

        SaManager::setSaTokenContext($context);
        $context->setContext($saReq, $saRes, $saStg);

        try {
            // 1. 跨域
            if ($this->isCors()) {
                $this->applyCors($saRes, $saReq);
                if (strtoupper($saReq->getMethod()) === 'OPTIONS') {
                    return $saRes->finish(new Response(204));
                }
            }

            // 2. 路由拦截
            $auth = $this->options['auth'] ?? null;
            if (is_callable($auth)) {
                try {
                    $auth();
                } catch (StopMatchException $e) {
                    // 命中 stop()，跳出拦截，继续执行后续
                } catch (BackResultException $e) {
                    return $saRes->finish($this->buildResponse($e->result));
                }
            }

            // 3. 注解鉴权
            if ($this->options['annotation'] ?? false) {
                try {
                    $this->checkAnnotation($request);
                } catch (StopMatchException $e) {
                    // @SaIgnore 命中，跳过注解校验
                } catch (BackResultException $e) {
                    return $saRes->finish($this->buildResponse($e->result));
                }
            }

            // 4. 执行业务
            $response = $handler($request);
        } finally {
            // 将 Sa-Token 累积的 cookie / header / status 应用到最终响应，并清理上下文
            $response ??= new Response();
            $response = $saRes->finish($response);
            $context->clearContext();
        }

        return $response;
    }

    /**
     * 将 SaRouter::back() 返回的结果包装为 webman 响应
     */
    protected function buildResponse(mixed $result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }
        if (is_string($result) || is_numeric($result) || is_bool($result) || $result === null) {
            return new Response(200, ['Content-Type' => 'text/plain; charset=utf-8'], (string)$result);
        }
        return new Response(200, ['Content-Type' => 'application/json; charset=utf-8'], json_encode($result, JSON_UNESCAPED_UNICODE));
    }

    // ----------------------- 配置加载 -----------------------

    /**
     * 合并插件配置与构造参数（构造参数优先）
     */
    protected function loadOptions(): array
    {
        $pluginOptions = [];
        if (function_exists('config')) {
            $pluginOptions = (array)config('plugin.satoken.app', []);
        }
        return array_merge($pluginOptions, $this->options);
    }

    /**
     * 一次性初始化 SaManager：核心配置 / 持久层 / 权限数据源 / 路由匹配器
     */
    protected function initManager(array $options): void
    {
        if ($this->managerInitialized) {
            return;
        }
        $this->managerInitialized = true;

        // 核心配置
        if (isset($options['config']) && is_array($options['config'])) {
            SaManager::setConfig(\SaToken\Config\SaTokenConfig::create($options['config']));
        }

        // 持久层
        if (array_key_exists('dao', $options)) {
            $dao = $options['dao'];
            if (is_callable($dao)) {
                $dao = $dao();
            }
            if ($dao === 'redis') {
                $dao = new \SaToken\Webman\Dao\SaTokenDaoForRedis();
            }
            if ($dao instanceof SaTokenDao) {
                SaManager::setSaTokenDao($dao);
            }
        }

        // 权限数据源
        if (array_key_exists('stp', $options)) {
            $stp = $options['stp'];
            if (is_callable($stp)) {
                $stp = $stp();
            }
            if (is_object($stp)) {
                SaManager::setStpInterface($stp);
            }
        }

        // 路由匹配器（SaRouter 依赖；未显式指定时使用内置 ant 风格匹配器）
        if (isset($options['routeMatcher']) && is_callable($options['routeMatcher'])) {
            SaStrategy::instance()->setRouteMatcher($options['routeMatcher']);
        } else {
            SaStrategy::instance()->setRouteMatcher(
                static fn(string $pattern, string $path): bool => SaAntPathMatcher::match($pattern, $path)
            );
        }
    }

    // ----------------------- 跨域 -----------------------

    protected function isCors(): bool
    {
        return (bool)($this->options['cors'] ?? false);
    }

    protected function applyCors(SaResponseForWebman $res, SaRequestForWebman $req): void
    {
        $cors = $this->options['cors'];
        $options = is_array($cors) ? $cors : [];

        $origin = $options['origin'] ?? '*';
        $res->setHeader('Access-Control-Allow-Origin', $origin);
        $res->setHeader('Access-Control-Allow-Credentials', 'true');
        $res->setHeader('Access-Control-Allow-Headers', $options['allowHeaders'] ?? '*');
        $res->setHeader('Access-Control-Allow-Methods', $options['allowMethods'] ?? '*');
        if (!empty($options['maxAge'])) {
            $res->setHeader('Access-Control-Max-Age', (string)$options['maxAge']);
        }
    }

    // ----------------------- 注解鉴权 -----------------------

    /**
     * 注解鉴权：反射出当前路由对应的控制器类与方法，执行注解校验
     */
    protected function checkAnnotation(Request $request): void
    {
        $element = $this->resolveControllerAction($request);
        if ($element === null) {
            return;
        }
        $method = new ReflectionMethod($element[0], $element[1]);
        SaAnnotationStrategy::get()->checkMethodAnnotation->__invoke($method);
    }

    /**
     * 解析当前路由的控制器类与方法
     *
     * @return array{0: string, 1: string}|null
     */
    protected function resolveControllerAction(Request $request): ?array
    {
        $route = $request->route;
        if ($route === null) {
            return null;
        }
        $callback = $route->getCallback();
        if (is_array($callback) && count($callback) === 2) {
            $class = is_object($callback[0]) ? $callback[0]::class : (string)$callback[0];
            return [ltrim($class, '\\'), (string)$callback[1]];
        }
        if (is_string($callback) && str_contains($callback, '@')) {
            [$class, $action] = explode('@', $callback, 2);
            return [ltrim($class, '\\'), $action];
        }
        if (is_string($callback) && str_contains($callback, '::')) {
            [$class, $action] = explode('::', $callback, 2);
            return [ltrim($class, '\\'), $action];
        }
        if (is_object($callback) && $callback instanceof \Closure) {
            $ref = new \ReflectionFunction($callback);
            $class = $ref->getClosureScopeClass();
            if ($class === null) {
                return null;
            }
            return [$class->getName(), $ref->getName()];
        }
        return null;
    }
}
