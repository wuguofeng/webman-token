<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use SaToken\Application\SaDisableWrapperInfo;
use SaToken\Application\StpInterface;
use SaToken\Context\Mock\SaRequestForMock;
use SaToken\Context\Mock\SaTokenContextMockUtil;
use SaToken\Context\SaHolder;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\Exception\NotPermissionException;
use SaToken\Exception\NotRoleException;
use SaToken\SaManager;
use SaToken\Stp\StpLogic;
use SaToken\Stp\StpUtil;

/**
 * 多账号体系门面（派生 StpUtil）+ 角色 / 权限认证测试
 */
class StpMultiAccountModuleTest extends TestCase
{
    protected function setUp(): void
    {
        SaManager::setSaTokenDao(new SaTokenDaoDefaultImpl());
        SaTokenContextMockUtil::init();
        StpUtil::getStpLogic()->getConfigOrGlobal()->setTimeout(3600);
        StpUserUtil::getStpLogic()->getConfigOrGlobal()->setTimeout(3600);
        SaManager::setStpInterface(new StpInterfaceMock());
    }

    /**
     * 模拟一个新的客户端请求（携带指定 token 的 header 请求）
     */
    private function newRequest(string $tokenValue): void
    {
        SaTokenContextMockUtil::init();
        /** @var SaRequestForMock $request */
        $request = SaHolder::getRequest();
        $request->setHeaderMap([StpUtil::getTokenName() => $tokenValue]);
    }

    /**
     * 模拟一个新的客户端请求（携带 user 体系 token 的 header 请求）
     */
    private function newRequestForUser(string $tokenValue): void
    {
        SaTokenContextMockUtil::init();
        /** @var SaRequestForMock $request */
        $request = SaHolder::getRequest();
        $request->setHeaderMap([StpUserUtil::getTokenName() => $tokenValue]);
    }

    /**
     * 获取当前响应中写入的 token（从 Cookie 中读取）
     */
    private function currentTokenFromCookie(): ?string
    {
        $cookieMap = SaHolder::getResponse()->getCookieMap();
        $cookie = $cookieMap[StpUtil::getTokenName()] ?? null;
        return $cookie?->getValue();
    }

    /**
     * 获取当前响应中写入的 user 体系 token（从 Cookie 中读取）
     */
    private function currentUserTokenFromCookie(): ?string
    {
        $cookieMap = SaHolder::getResponse()->getCookieMap();
        $cookie = $cookieMap[StpUserUtil::getTokenName()] ?? null;
        return $cookie?->getValue();
    }

    // ------------------- 多账号体系 -------------------

    public function testMultiAccountLoginTypeIsolated(): void
    {
        StpUtil::login(10001);
        $tokenA = $this->currentTokenFromCookie();

        // 模拟新请求，登录 user 体系
        SaTokenContextMockUtil::init();
        StpUserUtil::login(20002);
        $tokenB = $this->currentUserTokenFromCookie();

        // 两个体系同时在线，账号id互不影响
        $this->newRequest((string)$tokenA);
        self::assertSame('10001', StpUtil::getLoginId());
        self::assertSame('login', StpUtil::getLoginType());

        $this->newRequestForUser((string)$tokenB);
        self::assertSame('20002', StpUserUtil::getLoginId());
        self::assertSame('user', StpUserUtil::getLoginType());
    }

    public function testMultiAccountTokenNamespaceIsolated(): void
    {
        StpUserUtil::login(30001);
        $userToken = $this->currentUserTokenFromCookie();

        // user 体系的 token 使用独立的 key 前缀
        $list = StpUserUtil::searchTokenValue(null, 0, -1, true);
        self::assertContains('satoken:user:token:' . $userToken, $list);
        self::assertNotContains('satoken:login:token:' . $userToken, $list);
    }

    public function testMultiAccountNewRequestIsolation(): void
    {
        // 用 user 体系登录，然后用携带该 token 的请求访问 login 体系，应判为未登录
        StpUserUtil::login(40001);
        $userToken = $this->currentUserTokenFromCookie();

        $this->newRequest((string)$userToken);
        self::assertFalse(StpUtil::isLogin());
        self::assertNull(StpUtil::getLoginIdDefaultNull());

        // 同一 token 在 user 体系下正常
        $this->newRequestForUser((string)$userToken);
        self::assertTrue(StpUserUtil::isLogin());
        self::assertSame('40001', StpUserUtil::getLoginId());
    }

    public function testMultiAccountLogoutIsolated(): void
    {
        StpUtil::login(50001);
        $tokenA = $this->currentTokenFromCookie();

        // 模拟新请求，登录 user 体系
        SaTokenContextMockUtil::init();
        StpUserUtil::login(60001);
        $tokenB = $this->currentUserTokenFromCookie();

        // 在 user 会话中注销，不影响 login 体系
        $this->newRequestForUser((string)$tokenB);
        StpUserUtil::logout();

        $this->newRequest((string)$tokenA);
        self::assertTrue(StpUtil::isLogin());
        self::assertFalse(StpUserUtil::isLogin());
    }

    public function testSaManagerGetStpLogicByType(): void
    {
        StpUtil::login(70001);
        $token = $this->currentTokenFromCookie();

        // 通过 SaManager 按类型获取到同一个 StpLogic 实例
        $loginLogic = SaManager::getStpLogic('login');
        $userLogic = SaManager::getStpLogic('user');
        self::assertSame(StpUtil::getStpLogic(), $loginLogic);
        self::assertSame(StpUserUtil::getStpLogic(), $userLogic);
        self::assertNotSame($loginLogic, $userLogic);
        self::assertInstanceOf(StpLogic::class, $userLogic);

        // 通过 SaManager 取到的 user StpLogic 也可以直接登录、校验
        $userLogic->login(71001);
        $userToken = $this->currentUserTokenFromCookie();
        $this->newRequestForUser((string)$userToken);
        self::assertSame('71001', $userLogic->getLoginId());

        // login 体系的会话不受影响
        $this->newRequest((string)$token);
        self::assertSame('70001', StpUtil::getLoginId());
    }

    public function testMultiAccountDisableIsolated(): void
    {
        StpUtil::disable(80001, 1000);
        StpUserUtil::disable(81001, 1000);

        self::assertTrue(StpUtil::isDisable(80001));
        self::assertFalse(StpUserUtil::isDisable(80001));
        self::assertTrue(StpUserUtil::isDisable(81001));
        self::assertFalse(StpUtil::isDisable(81001));
    }

    // ------------------- 角色认证 -------------------

    public function testRoleList(): void
    {
        // login 体系
        StpUtil::login(10001);
        $tokenA = $this->currentTokenFromCookie();
        $this->newRequest((string)$tokenA);
        self::assertSame(['admin', 'super'], StpUtil::getRoleList());

        // user 体系使用各自的数据源角色集合
        StpUserUtil::login(10001);
        $tokenB = $this->currentUserTokenFromCookie();
        $this->newRequestForUser((string)$tokenB);
        self::assertSame(['user'], StpUserUtil::getRoleList());

        self::assertSame(['admin', 'super'], StpUtil::getRoleList(10001));
    }

    public function testHasRole(): void
    {
        StpUtil::login(10001);
        self::assertTrue(StpUtil::hasRole('admin'));
        self::assertFalse(StpUtil::hasRole('user'));
        self::assertTrue(StpUtil::hasRole('admin', 10001));
        self::assertFalse(StpUtil::hasRole('user', 10001));
    }

    public function testHasRoleAndOr(): void
    {
        StpUtil::login(10001);
        self::assertTrue(StpUtil::hasRoleAnd('admin', 'super'));
        self::assertFalse(StpUtil::hasRoleAnd('admin', 'user'));
        self::assertTrue(StpUtil::hasRoleOr('user', 'super'));
        self::assertFalse(StpUtil::hasRoleOr('user', 'none'));
    }

    public function testCheckRole(): void
    {
        StpUtil::login(10001);
        StpUtil::checkRole('admin');
        StpUtil::checkRoleAnd('admin', 'super');
        StpUtil::checkRoleOr('user', 'admin');

        try {
            StpUtil::checkRole('user');
            self::fail('应该抛出 NotRoleException');
        } catch (NotRoleException $e) {
            self::assertSame('user', $e->getRole());
            self::assertSame('login', $e->getLoginType());
        }

        try {
            StpUtil::checkRoleAnd('admin', 'user');
            self::fail('应该抛出 NotRoleException');
        } catch (NotRoleException $e) {
            self::assertSame('user', $e->getRole());
        }

        try {
            StpUtil::checkRoleOr('user', 'none');
            self::fail('应该抛出 NotRoleException');
        } catch (NotRoleException $e) {
            self::assertSame('user', $e->getRole());
        }
    }

    public function testRoleExceptionLoginTypeFromDataSource(): void
    {
        StpUserUtil::login(10001);
        try {
            StpUserUtil::checkRole('admin');
            self::fail('应该抛出 NotRoleException');
        } catch (NotRoleException $e) {
            self::assertSame('user', $e->getLoginType());
        }
    }

    // ------------------- 权限认证 -------------------

    public function testPermissionList(): void
    {
        // login 体系
        StpUtil::login(10001);
        $tokenA = $this->currentTokenFromCookie();
        $this->newRequest((string)$tokenA);
        self::assertSame(['user:add', 'user:update', 'user:delete'], StpUtil::getPermissionList());

        // user 体系
        StpUserUtil::login(10001);
        $tokenB = $this->currentUserTokenFromCookie();
        $this->newRequestForUser((string)$tokenB);
        self::assertSame(['order:add', 'order:update'], StpUserUtil::getPermissionList());

        self::assertSame(['user:add', 'user:update', 'user:delete'], StpUtil::getPermissionList(10001));
    }

    public function testHasPermission(): void
    {
        StpUtil::login(10001);
        self::assertTrue(StpUtil::hasPermission('user:add'));
        self::assertFalse(StpUtil::hasPermission('order:add'));
        self::assertTrue(StpUtil::hasPermission('user:delete', 10001));
        self::assertFalse(StpUtil::hasPermission('order:delete', 10001));
    }

    public function testHasPermissionAndOr(): void
    {
        StpUtil::login(10001);
        self::assertTrue(StpUtil::hasPermissionAnd('user:add', 'user:update'));
        self::assertFalse(StpUtil::hasPermissionAnd('user:add', 'order:add'));
        self::assertTrue(StpUtil::hasPermissionOr('order:add', 'user:add'));
        self::assertFalse(StpUtil::hasPermissionOr('order:add', 'order:delete'));
    }

    public function testCheckPermission(): void
    {
        StpUtil::login(10001);
        StpUtil::checkPermission('user:add');
        StpUtil::checkPermissionAnd('user:add', 'user:update');
        StpUtil::checkPermissionOr('order:add', 'user:add');

        try {
            StpUtil::checkPermission('order:add');
            self::fail('应该抛出 NotPermissionException');
        } catch (NotPermissionException $e) {
            self::assertSame('order:add', $e->getPermission());
            self::assertSame('login', $e->getLoginType());
        }

        try {
            StpUtil::checkPermissionAnd('user:add', 'order:add');
            self::fail('应该抛出 NotPermissionException');
        } catch (NotPermissionException $e) {
            self::assertSame('order:add', $e->getPermission());
        }

        try {
            StpUtil::checkPermissionOr('order:add', 'order:delete');
            self::fail('应该抛出 NotPermissionException');
        } catch (NotPermissionException $e) {
            self::assertSame('order:add', $e->getPermission());
        }
    }

    public function testPermissionNotLoginReturnsFalse(): void
    {
        // 未登录时 hasPermission / hasRole 返回 false，不抛异常
        self::assertFalse(StpUtil::hasPermission('user:add'));
        self::assertFalse(StpUtil::hasRole('admin'));
        self::assertFalse(StpUtil::hasPermissionAnd('user:add'));
        self::assertFalse(StpUtil::hasPermissionOr('user:add'));
        self::assertFalse(StpUtil::hasRoleAnd('admin'));
        self::assertFalse(StpUtil::hasRoleOr('admin'));
    }
}

/**
 * 多账号体系派生门面示例：user 账号体系
 */
class StpUserUtil extends StpUtil
{
    public const string TYPE = 'user';

    public static StpLogic $stpLogic;
}

StpUserUtil::$stpLogic = new StpLogic(StpUserUtil::TYPE);

/**
 * 测试用权限数据源
 */
class StpInterfaceMock implements StpInterface
{
    public function getPermissionList(mixed $loginId, string $loginType): array
    {
        if ($loginType === 'user') {
            return ['order:add', 'order:update'];
        }
        return ['user:add', 'user:update', 'user:delete'];
    }

    public function getRoleList(mixed $loginId, string $loginType): array
    {
        if ($loginType === 'user') {
            return ['user'];
        }
        return ['admin', 'super'];
    }

    public function isDisabled(mixed $loginId, string $service): SaDisableWrapperInfo
    {
        return SaDisableWrapperInfo::createNotDisabled();
    }
}
