<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use SaToken\Annotation\SaCheckLogin;
use SaToken\Annotation\SaIgnore;
use SaToken\Exception\NotLoginException;
use SaToken\Router\SaRouter;
use SaToken\SaManager;
use SaToken\Stp\StpUtil;
use SaToken\Webman\Middleware\SaTokenMiddleware;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\Route\Route;

/**
 * SaTokenMiddleware 集成测试（真实 Webman\Request / Response / support\Context）
 */
class SaTokenMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        \support\Context::reset();
        SaManager::setSaTokenContext(null);
    }

    protected function buildRequest(string $buffer, ?Route $route = null): Request
    {
        $request = new Request($buffer);
        $request->route = $route;
        return $request;
    }

    public function testHandlerCalledWithContext(): void
    {
        $middleware = new SaTokenMiddleware();
        $request = $this->buildRequest(
            "GET /user/info HTTP/1.1\r\nHost: localhost\r\nConnection: keep-alive\r\n\r\n"
        );

        $response = $middleware->process($request, function ($req) {
            // 处理器内应能获取到 Sa-Token 上下文
            self::assertTrue(SaManager::getSaTokenContext()->isValid());
            self::assertSame('/user/info', SaManager::getSaTokenContext()->getRequest()->getRequestPath());
            return new Response(200, [], 'hello');
        });

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('hello', $response->rawBody());
        // 处理结束后上下文已清理
        self::assertFalse(SaManager::getSaTokenContext()->isValid());
    }

    public function testAuthStopSwallowed(): void
    {
        $middleware = new SaTokenMiddleware([
            'auth' => function () {
                // stop() 抛出 StopMatchException，应被中间件吞掉并继续执行
                SaRouter::match('/**')->check(fn() => SaRouter::stop());
            },
        ]);
        $request = $this->buildRequest(
            "GET /x HTTP/1.1\r\nHost: localhost\r\nConnection: keep-alive\r\n\r\n"
        );
        $called = false;
        $response = $middleware->process($request, function ($req) use (&$called) {
            $called = true;
            return new Response(200, [], 'ok');
        });
        self::assertTrue($called);
        self::assertSame('ok', $response->rawBody());
    }

    public function testAuthBackReturnsResult(): void
    {
        $middleware = new SaTokenMiddleware([
            'auth' => function () {
                SaRouter::match('/**')->check(fn() => SaRouter::back('forbidden'));
            },
        ]);
        $request = $this->buildRequest(
            "GET /x HTTP/1.1\r\nHost: localhost\r\nConnection: keep-alive\r\n\r\n"
        );
        $called = false;
        $response = $middleware->process($request, function ($req) use (&$called) {
            $called = true;
            return new Response(200, [], 'handler');
        });
        self::assertFalse($called);
        self::assertSame('forbidden', $response->rawBody());
    }

    public function testAuthNotLoginThrows(): void
    {
        $middleware = new SaTokenMiddleware([
            'auth' => function () {
                SaRouter::match('/**')->check(fn() => StpUtil::checkLogin());
            },
        ]);
        $request = $this->buildRequest(
            "GET /x HTTP/1.1\r\nHost: localhost\r\nConnection: keep-alive\r\n\r\n"
        );
        $this->expectException(NotLoginException::class);
        $middleware->process($request, fn($req) => new Response());
    }

    public function testCorsPreflight(): void
    {
        $middleware = new SaTokenMiddleware(['cors' => true]);
        $request = $this->buildRequest(
            "OPTIONS /x HTTP/1.1\r\nHost: localhost\r\nOrigin: http://localhost:8080\r\nConnection: keep-alive\r\n\r\n"
        );
        $response = $middleware->process($request, fn($req) => new Response(200, [], 'handler'));
        self::assertSame(204, $response->getStatusCode());
        self::assertSame('*', $response->getHeader('Access-Control-Allow-Origin'));
        self::assertSame('true', $response->getHeader('Access-Control-Allow-Credentials'));
    }

    // ------------------- 注解鉴权 -------------------

    public function testAnnotationCheckLoginThrowsWhenNotLoggedIn(): void
    {
        $middleware = new SaTokenMiddleware(['annotation' => true]);
        $route = new Route(['GET'], '/anno/login', [WebmanAnnoController::class, 'needLogin']);
        $request = $this->buildRequest(
            "GET /anno/login HTTP/1.1\r\nHost: localhost\r\nConnection: keep-alive\r\n\r\n",
            $route
        );
        $this->expectException(NotLoginException::class);
        $middleware->process($request, fn($req) => new Response());
    }

    public function testAnnotationIgnoreSkipsCheck(): void
    {
        $middleware = new SaTokenMiddleware(['annotation' => true]);
        $route = new Route(['GET'], '/anno/ignore', [WebmanAnnoController::class, 'ignored']);
        $request = $this->buildRequest(
            "GET /anno/ignore HTTP/1.1\r\nHost: localhost\r\nConnection: keep-alive\r\n\r\n",
            $route
        );
        $response = $middleware->process($request, fn($req) => new Response(200, [], 'ok'));
        self::assertSame('ok', $response->rawBody());
    }
}

/**
 * 注解鉴权测试用控制器
 */
class WebmanAnnoController
{
    #[SaCheckLogin]
    public function needLogin(): void
    {
    }

    #[SaIgnore]
    #[SaCheckLogin]
    public function ignored(): void
    {
    }
}
