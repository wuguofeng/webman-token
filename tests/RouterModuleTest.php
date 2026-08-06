<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use SaToken\Context\Mock\SaRequestForMock;
use SaToken\Context\Mock\SaTokenContextMockUtil;
use SaToken\Context\SaHolder;
use SaToken\Error\SaErrorCode;
use SaToken\Exception\BackResultException;
use SaToken\Exception\NotImplException;
use SaToken\Exception\SaTokenException;
use SaToken\Exception\StopMatchException;
use SaToken\Router\SaHttpMethod;
use SaToken\Router\SaRouter;
use SaToken\Router\SaRouterStaff;
use SaToken\Strategy\SaStrategy;
use SaToken\Util\SaFoxUtil;

/**
 * 路由匹配（SaRouter / SaRouterStaff / SaHttpMethod）测试
 */
class RouterModuleTest extends TestCase
{
    protected function setUp(): void
    {
        SaTokenContextMockUtil::init();
        // 测试环境实现 ant 风格路由匹配策略
        SaStrategy::instance()->setRouteMatcher(function (string $pattern, string $path): bool {
            return SaFoxUtil::vagueMatch($pattern, $path);
        });
    }

    protected function tearDown(): void
    {
        // 恢复默认（抛异常）的路由匹配策略
        SaStrategy::instance()->setRouteMatcher(function (string $pattern, string $path): bool {
            throw (new NotImplException('未实现具体路由匹配策略'))->setCode(SaErrorCode::CODE_12401);
        });
    }

    /**
     * 模拟一个指定 path / method 的请求
     */
    private function mockRequest(string $path, string $method = 'GET'): void
    {
        SaTokenContextMockUtil::init();
        /** @var SaRequestForMock $request */
        $request = SaHolder::getRequest();
        $request->setRequestPath($path)->setMethod($method);
    }

    // ------------------- SaHttpMethod -------------------

    public function testToEnum(): void
    {
        self::assertSame(SaHttpMethod::GET, SaHttpMethod::toEnum('get'));
        self::assertSame(SaHttpMethod::POST, SaHttpMethod::toEnum('POST'));
        self::assertSame(SaHttpMethod::ALL, SaHttpMethod::toEnum('all'));
        self::assertSame([SaHttpMethod::GET, SaHttpMethod::POST], SaHttpMethod::toEnumArray(['get', 'POST']));
    }

    public function testToEnumInvalid(): void
    {
        try {
            SaHttpMethod::toEnum(null);
            self::fail('应该抛出 SaTokenException');
        } catch (SaTokenException $e) {
            self::assertSame(SaErrorCode::CODE_10321, $e->getCode());
        }

        try {
            SaHttpMethod::toEnum('FOO');
            self::fail('应该抛出 SaTokenException');
        } catch (SaTokenException $e) {
            self::assertSame(SaErrorCode::CODE_10321, $e->getCode());
        }
    }

    public function testIsMatchMethods(): void
    {
        self::assertTrue(SaRouter::isMatchMethods([SaHttpMethod::ALL], 'PATCH'));
        self::assertTrue(SaRouter::isMatchMethods([SaHttpMethod::GET], 'get'));
        self::assertFalse(SaRouter::isMatchMethods([SaHttpMethod::GET], 'post'));
        self::assertFalse(SaRouter::isMatchMethods([], 'get'));
    }

    // ------------------- 路由匹配 -------------------

    public function testIsMatch(): void
    {
        self::assertTrue(SaRouter::isMatch('/user/**', '/user/list'));
        self::assertFalse(SaRouter::isMatch('/user/**', '/admin/list'));
        self::assertTrue(SaRouter::isMatch(['/user/**', '/admin/**'], '/admin/list'));
        self::assertFalse(SaRouter::isMatch([], '/admin/list'));
    }

    public function testIsMatchCurrURI(): void
    {
        $this->mockRequest('/user/detail');
        self::assertTrue(SaRouter::isMatchCurrURI('/user/**'));
        self::assertFalse(SaRouter::isMatchCurrURI('/order/**'));
    }

    public function testMatchAndCheck(): void
    {
        $this->mockRequest('/user/list');
        $count = 0;
        SaRouter::match('/user/**')->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(1, $count);
    }

    public function testMatchNotHitSkipsCheck(): void
    {
        $this->mockRequest('/order/list');
        $count = 0;
        SaRouter::match('/user/**')->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(0, $count);
    }

    public function testNotMatch(): void
    {
        $this->mockRequest('/user/doLogin');
        $count = 0;
        SaRouter::match('/user/**')->notMatch('/user/doLogin')->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(0, $count);

        $this->mockRequest('/user/list');
        SaRouter::match('/user/**')->notMatch('/user/doLogin')->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(1, $count);
    }

    public function testMatchMultiplePatterns(): void
    {
        $this->mockRequest('/admin/list');
        $count = 0;
        SaRouter::match('/user/**', '/admin/**')->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(1, $count);
    }

    public function testMatchMethodString(): void
    {
        $this->mockRequest('/user/list', 'POST');
        $count = 0;
        SaRouter::matchMethod('POST')->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(1, $count);

        $this->mockRequest('/user/list', 'GET');
        SaRouter::matchMethod('POST')->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(1, $count);
    }

    public function testMatchEnum(): void
    {
        $this->mockRequest('/user/list', 'GET');
        $count = 0;
        SaRouter::match(SaHttpMethod::GET)->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(1, $count);

        $this->mockRequest('/user/list', 'POST');
        SaRouter::match(SaHttpMethod::GET)->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(1, $count);
    }

    public function testMatchFlag(): void
    {
        $count = 0;
        SaRouter::match(true)->check(function () use (&$count) {
            $count++;
        });
        SaRouter::match(false)->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(1, $count);
    }

    public function testMatchFun(): void
    {
        $count = 0;
        SaRouter::match(function (SaRouterStaff $staff) {
            return $staff->isHit();
        })->check(function () use (&$count) {
            $count++;
        });
        SaRouter::match(function () {
            return false;
        })->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(1, $count);
    }

    public function testMatchPatternWithFun(): void
    {
        $this->mockRequest('/user/list');
        $count = 0;
        SaRouter::match('/user/**', function () use (&$count) {
            $count++;
        });
        self::assertSame(1, $count);
    }

    public function testMatchPatternExcludeWithFun(): void
    {
        $this->mockRequest('/user/doLogin');
        $count = 0;
        SaRouter::match('/user/**', '/user/doLogin', function () use (&$count) {
            $count++;
        });
        self::assertSame(0, $count);
    }

    public function testRouterStaffIsHitAndReset(): void
    {
        $this->mockRequest('/user/list');
        $staff = SaRouter::newMatch()->match('/user/**');
        self::assertTrue($staff->isHit());
        self::assertFalse($staff->setHit(false)->isHit());
        self::assertTrue($staff->reset()->isHit());
    }

    // ------------------- 提前退出 -------------------

    public function testStop(): void
    {
        try {
            SaRouter::stop();
            self::fail('应该抛出 StopMatchException');
        } catch (StopMatchException $e) {
        }

        // 未命中时 stop 不抛异常
        $staff = SaRouter::newMatch()->notMatch('/**')->stop();
        self::assertFalse($staff->isHit());
    }

    public function testBack(): void
    {
        try {
            SaRouter::back('result');
            self::fail('应该抛出 BackResultException');
        } catch (BackResultException $e) {
            self::assertSame('result', $e->result);
        }

        // 未命中时 back 不抛异常
        SaRouter::newMatch()->notMatch('/**')->back('result');

        // 命中时 back 抛出结果
        try {
            SaRouter::newMatch()->match('/**')->back(['a' => 1]);
            self::fail('应该抛出 BackResultException');
        } catch (BackResultException $e) {
            self::assertSame(['a' => 1], $e->result);
        }
    }

    public function testFree(): void
    {
        $count = 0;
        // free 作用域内 stop 仅跳出 free 代码块
        SaRouter::newMatch()->free(function () {
            SaRouter::stop();
        })->check(function () use (&$count) {
            $count++;
        });
        self::assertSame(1, $count);
    }
}
