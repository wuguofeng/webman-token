<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use SaToken\Context\Mock\SaRequestForMock;
use SaToken\Context\Mock\SaTokenContextMockUtil;
use SaToken\Context\SaHolder;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\Exception\DisableServiceException;
use SaToken\Exception\NotLoginException;
use SaToken\Exception\NotSafeException;
use SaToken\SaManager;
use SaToken\Stp\StpUtil;

/**
 * 核心登录逻辑 StpLogic / StpUtil 模块测试
 */
class StpLogicModuleTest extends TestCase
{
    protected function setUp(): void
    {
        SaManager::setSaTokenDao(new SaTokenDaoDefaultImpl());
        SaTokenContextMockUtil::init();
        StpUtil::getStpLogic()->getConfigOrGlobal()->setTimeout(3600);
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
     * 获取当前响应中写入的 token（从 Cookie 中读取）
     */
    private function currentTokenFromCookie(): ?string
    {
        $cookieMap = SaHolder::getResponse()->getCookieMap();
        $cookie = $cookieMap[StpUtil::getTokenName()] ?? null;
        return $cookie?->getValue();
    }

    public function testLoginAndLogout(): void
    {
        self::assertFalse(StpUtil::isLogin());
        self::assertNull(StpUtil::getLoginIdDefaultNull());

        StpUtil::login(1001);

        self::assertTrue(StpUtil::isLogin());
        self::assertSame('1001', StpUtil::getLoginId());
        self::assertSame(1001, StpUtil::getLoginIdAsInt());
        self::assertSame('1001', StpUtil::getLoginIdAsString());
        self::assertSame('login', StpUtil::getLoginType());
        self::assertSame('satoken', StpUtil::getTokenName());

        $token = $this->currentTokenFromCookie();
        self::assertNotNull($token);

        StpUtil::logout();

        self::assertFalse(StpUtil::isLogin());
        self::assertNull(StpUtil::getLoginIdDefaultNull());
    }

    public function testNotLoginThrows(): void
    {
        $this->expectException(NotLoginException::class);
        StpUtil::getLoginId();
    }

    public function testTokenReadFromHeaderByNewRequest(): void
    {
        StpUtil::login(2001);
        $token = $this->currentTokenFromCookie();

        // 模拟另一个新的客户端请求
        $this->newRequest((string)$token);

        self::assertTrue(StpUtil::isLogin());
        self::assertSame('2001', StpUtil::getLoginId());
        self::assertSame($token, StpUtil::getTokenValue());

        // 通过 token 反查账号
        self::assertSame('2001', StpUtil::getLoginIdByToken((string)$token));
        self::assertSame('2001', StpUtil::getLoginIdByTokenNotThinkFreeze((string)$token));

        // 查询当前账号已登录的 token 列表
        self::assertContains($token, StpUtil::getTokenValueListByLoginId(2001));
    }

    public function testLogoutByTokenValue(): void
    {
        StpUtil::login(3001);
        $token = $this->currentTokenFromCookie();

        StpUtil::logoutByTokenValue((string)$token);

        // 注销后该 token 应失效
        $this->newRequest((string)$token);
        self::assertFalse(StpUtil::isLogin());
    }

    public function testKickoutByTokenValue(): void
    {
        StpUtil::login(4001);
        $token = $this->currentTokenFromCookie();

        StpUtil::kickoutByTokenValue((string)$token);

        $this->newRequest((string)$token);
        try {
            StpUtil::getLoginId();
            self::fail('应该抛出 NotLoginException');
        } catch (NotLoginException $e) {
            self::assertSame(NotLoginException::KICK_OUT, $e->getType());
        }
    }

    public function testReplacedByTokenValue(): void
    {
        StpUtil::login(5001);
        $token = $this->currentTokenFromCookie();

        StpUtil::replacedByTokenValue((string)$token);

        $this->newRequest((string)$token);
        try {
            StpUtil::getLoginId();
            self::fail('应该抛出 NotLoginException');
        } catch (NotLoginException $e) {
            self::assertSame(NotLoginException::BE_REPLACED, $e->getType());
        }
    }

    public function testConcurrentLoginAndLogoutByLoginId(): void
    {
        StpUtil::login(6001);
        $tokenA = $this->currentTokenFromCookie();

        // 并发登录，第二次登录会创建新 token（isShare 默认 false）
        StpUtil::login(6001);
        $tokenB = $this->currentTokenFromCookie();

        self::assertNotSame($tokenA, $tokenB);
        $tokenList = StpUtil::getTokenValueListByLoginId(6001);
        self::assertCount(2, $tokenList);

        $terminalList = StpUtil::getTerminalListByLoginId(6001);
        self::assertCount(2, $terminalList);

        // 根据 loginId 注销后，所有 token 失效
        StpUtil::logout(6001);
        $this->newRequest((string)$tokenA);
        self::assertFalse(StpUtil::isLogin());
        $this->newRequest((string)$tokenB);
        self::assertFalse(StpUtil::isLogin());
    }

    public function testLoginWithDeviceType(): void
    {
        StpUtil::login(7001, 'PC');
        self::assertSame('PC', StpUtil::getLoginDeviceType());

        $terminalInfo = StpUtil::getTerminalInfo();
        self::assertNotNull($terminalInfo);
        self::assertSame('PC', $terminalInfo->getDeviceType());
        self::assertSame('7001', StpUtil::getLoginId());
    }

    public function testSession(): void
    {
        StpUtil::login(8001);
        $token = $this->currentTokenFromCookie();

        // Account-Session
        StpUtil::getSession()->set('name', '张三');
        $loaded = StpUtil::getSessionByLoginId(8001, false);
        self::assertNotNull($loaded);
        self::assertSame('张三', $loaded->get('name'));

        // Token-Session
        StpUtil::getTokenSessionByToken((string)$token)->set('key', 'value');
        $tokenSession = StpUtil::getTokenSession();
        self::assertSame('value', $tokenSession->get('key'));
    }

    public function testSessionTimeout(): void
    {
        StpUtil::login(9001, 100);
        self::assertLessThanOrEqual(100, StpUtil::getSessionTimeout());
        self::assertGreaterThan(0, StpUtil::getSessionTimeout());

        $session = StpUtil::getSessionByLoginId(9001, false);
        self::assertNotNull($session);
        self::assertSame(9001, $session->getLoginId());
        self::assertSame('Account-Session', $session->getType());
    }

    public function testRenewTimeout(): void
    {
        StpUtil::login(10001, 100);
        $token = $this->currentTokenFromCookie();
        self::assertLessThanOrEqual(100, StpUtil::getTokenTimeout());

        // 续期当前 token
        StpUtil::renewTimeout(600);
        self::assertGreaterThan(100, StpUtil::getTokenTimeout());
        self::assertLessThanOrEqual(600, StpUtil::getTokenTimeout());

        // 续期指定 token
        StpUtil::renewTimeout((string)$token, 900);
        self::assertLessThanOrEqual(900, StpUtil::getTokenTimeout((string)$token));
    }

    public function testTokenInfo(): void
    {
        StpUtil::login(11001);
        $info = StpUtil::getTokenInfo();

        self::assertSame('satoken', $info->getTokenName());
        self::assertTrue($info->getIsLogin());
        self::assertSame('11001', $info->getLoginId());
        self::assertSame('login', $info->getLoginType());
        self::assertNotNull($info->getTokenValue());
        self::assertGreaterThan(0, $info->getTokenTimeout());
    }

    public function testDisable(): void
    {
        StpUtil::disable(12001, 1000);
        self::assertTrue(StpUtil::isDisable(12001));
        self::assertGreaterThan(0, StpUtil::getDisableTime(12001));

        try {
            StpUtil::checkDisable(12001);
            self::fail('应该抛出 DisableServiceException');
        } catch (DisableServiceException $e) {
            self::assertSame(12001, $e->getLoginId());
        }

        StpUtil::untieDisable(12001);
        self::assertFalse(StpUtil::isDisable(12001));
    }

    public function testDisableByService(): void
    {
        StpUtil::disable(13001, 'comment', 1000);
        self::assertTrue(StpUtil::isDisable(13001, 'comment'));
        self::assertFalse(StpUtil::isDisable(13001, 'login'));

        StpUtil::untieDisable(13001, 'comment');
        self::assertFalse(StpUtil::isDisable(13001, 'comment'));
    }

    public function testDisableLevel(): void
    {
        StpUtil::disableLevel(14001, 3, 1000);
        self::assertTrue(StpUtil::isDisableLevel(14001, 3));
        self::assertFalse(StpUtil::isDisableLevel(14001, 4));
        self::assertSame(3, StpUtil::getDisableLevel(14001));

        StpUtil::disableLevel(14001, 'comment', 2, 1000);
        self::assertTrue(StpUtil::isDisableLevel(14001, 'comment', 2));
        self::assertSame(2, StpUtil::getDisableLevel(14001, 'comment'));
    }

    public function testSwitchTo(): void
    {
        StpUtil::login(15001);
        self::assertFalse(StpUtil::isSwitch());

        StpUtil::switchTo(999);
        self::assertTrue(StpUtil::isSwitch());
        self::assertSame(999, StpUtil::getLoginId());
        StpUtil::endSwitch();
        self::assertFalse(StpUtil::isSwitch());
        self::assertSame('15001', StpUtil::getLoginId());

        // lambda 临时切换
        StpUtil::switchTo(888, function () {
            self::assertSame(888, StpUtil::getLoginId());
        });
        self::assertSame('15001', StpUtil::getLoginId());
    }

    public function testSafeAuth(): void
    {
        StpUtil::login(16001);
        self::assertFalse(StpUtil::isSafe());

        StpUtil::openSafe(600);
        self::assertTrue(StpUtil::isSafe());
        StpUtil::checkSafe();
        self::assertGreaterThan(0, StpUtil::getSafeTime());

        // 指定业务标识
        StpUtil::openSafe('pay', 600);
        self::assertTrue(StpUtil::isSafe('pay'));
        self::assertFalse(StpUtil::isSafe('other'));

        StpUtil::closeSafe('pay');
        self::assertFalse(StpUtil::isSafe('pay'));

        StpUtil::closeSafe();
        self::assertFalse(StpUtil::isSafe());
    }

    public function testCheckSafeNotPassedThrows(): void
    {
        StpUtil::login(17001);
        $this->expectException(NotSafeException::class);
        StpUtil::checkSafe();
    }

    public function testNotConcurrentLoginReplaced(): void
    {
        StpUtil::getStpLogic()->getConfigOrGlobal()->setIsConcurrent(false);

        StpUtil::login(18001);
        $tokenA = $this->currentTokenFromCookie();

        // 再次登录，将旧 token 顶下线
        StpUtil::login(18001);
        $tokenB = $this->currentTokenFromCookie();
        self::assertNotSame($tokenA, $tokenB);

        $this->newRequest((string)$tokenA);
        try {
            StpUtil::getLoginId();
            self::fail('应该抛出 NotLoginException');
        } catch (NotLoginException $e) {
            self::assertSame(NotLoginException::BE_REPLACED, $e->getType());
        }

        // 新 token 正常
        $this->newRequest((string)$tokenB);
        self::assertSame('18001', StpUtil::getLoginId());
    }

    public function testSearchTokenValue(): void
    {
        StpUtil::login(19001);
        $token = $this->currentTokenFromCookie();

        $list = StpUtil::searchTokenValue(null, 0, -1, true);
        self::assertContains('satoken:login:token:' . $token, $list);
    }
}
