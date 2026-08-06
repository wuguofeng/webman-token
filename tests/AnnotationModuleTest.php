<?php

namespace SaToken\Tests;

use Attribute;
use PHPUnit\Framework\TestCase;
use SaToken\Annotation\SaAnnotationHandlerInterface;
use SaToken\Annotation\SaCheckDisable;
use SaToken\Annotation\SaCheckLogin;
use SaToken\Annotation\SaCheckOr;
use SaToken\Annotation\SaCheckPermission;
use SaToken\Annotation\SaCheckRole;
use SaToken\Annotation\SaCheckSafe;
use SaToken\Annotation\SaIgnore;
use SaToken\Annotation\SaMode;
use SaToken\Application\SaDisableWrapperInfo;
use SaToken\Application\StpInterface;
use SaToken\Context\Mock\SaTokenContextMockUtil;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\Exception\DisableServiceException;
use SaToken\Exception\NotLoginException;
use SaToken\Exception\NotPermissionException;
use SaToken\Exception\NotRoleException;
use SaToken\Exception\NotSafeException;
use SaToken\Exception\StopMatchException;
use SaToken\SaManager;
use SaToken\Stp\StpUtil;
use SaToken\Strategy\SaAnnotationStrategy;

/**
 * 注解鉴权（SaCheckLogin / SaCheckPermission / SaCheckRole / SaCheckSafe / SaCheckDisable / SaCheckOr / SaIgnore）测试
 */
class AnnotationModuleTest extends TestCase
{
    protected function setUp(): void
    {
        SaManager::setSaTokenDao(new SaTokenDaoDefaultImpl());
        SaTokenContextMockUtil::init();
        StpUtil::getStpLogic()->getConfigOrGlobal()->setTimeout(3600);
        SaManager::setStpInterface(new AnnoStpInterfaceMock());
        SaAnnotationStrategy::instance()->registerDefaultAnnotationHandler();
    }

    protected function tearDown(): void
    {
        SaAnnotationStrategy::instance()->removeAnnotationHandler(AnnoMockPerm::class);
    }

    /**
     * 对目标方法执行注解鉴权
     */
    private function checkMethod(object|string $class, string $method): void
    {
        $refMethod = is_string($class) ? new \ReflectionMethod($class, $method) : $class;
        (SaAnnotationStrategy::instance()->checkMethodAnnotation)($refMethod);
    }

    // ------------------- SaCheckLogin -------------------

    public function testCheckLoginNotLoginThrows(): void
    {
        $this->expectException(NotLoginException::class);
        $this->checkMethod(AnnoController::class, 'needLogin');
    }

    public function testCheckLoginPass(): void
    {
        StpUtil::login(10001);
        $this->checkMethod(AnnoController::class, 'needLogin');
        self::assertTrue(true);
    }

    // ------------------- SaCheckPermission -------------------

    public function testCheckPermissionPass(): void
    {
        StpUtil::login(10001);
        $this->checkMethod(AnnoController::class, 'needPerm');
        self::assertTrue(true);
    }

    public function testCheckPermissionFail(): void
    {
        StpUtil::login(10001);
        $this->expectException(NotPermissionException::class);
        $this->checkMethod(AnnoController::class, 'needPermFail');
    }

    public function testCheckPermissionAndMode(): void
    {
        StpUtil::login(10001);
        $this->checkMethod(AnnoController::class, 'needPermAnd');
        self::assertTrue(true);
    }

    public function testCheckPermissionOrRole(): void
    {
        StpUtil::login(10001);
        // 权限 user-add 不满足，但 orRole 满足（拥有 admin 角色）=> 通过
        $this->checkMethod(AnnoController::class, 'permOrRolePass');
        self::assertTrue(true);

        // 权限与 orRole 都不满足 => 抛出异常
        try {
            $this->checkMethod(AnnoController::class, 'permOrRoleFail');
            self::fail('应该抛出 NotPermissionException');
        } catch (NotPermissionException $e) {
            self::assertSame('order:add', $e->getPermission());
        }
    }

    public function testCheckPermissionOrRoleCommaAnd(): void
    {
        StpUtil::login(10001);
        // orRole 中逗号分隔代表必须同时具备 => admin, super 都满足 => 通过
        $this->checkMethod(AnnoController::class, 'permOrRoleCommaAndPass');
        self::assertTrue(true);

        try {
            $this->checkMethod(AnnoController::class, 'permOrRoleCommaAndFail');
            self::fail('应该抛出 NotPermissionException');
        } catch (NotPermissionException $e) {
        }
    }

    // ------------------- SaCheckRole -------------------

    public function testCheckRole(): void
    {
        StpUtil::login(10001);
        $this->checkMethod(AnnoController::class, 'needRolePass');
        self::assertTrue(true);

        try {
            $this->checkMethod(AnnoController::class, 'needRoleFail');
            self::fail('应该抛出 NotRoleException');
        } catch (NotRoleException $e) {
            self::assertSame('staff', $e->getRole());
        }
    }

    public function testCheckRoleMode(): void
    {
        StpUtil::login(10001);
        // AND：需同时具备 admin 与 super
        $this->checkMethod(AnnoController::class, 'needRoleAndPass');
        self::assertTrue(true);

        // OR：具备其一即可
        $this->checkMethod(AnnoController::class, 'needRoleOrPass');
        self::assertTrue(true);
    }

    // ------------------- 类级注解 -------------------

    public function testClassLevelCheck(): void
    {
        StpUtil::login(10001);
        // 类上标注 SaCheckRole(admin)，方法未标注，校验方法时同样会校验类注解
        $this->checkMethod(AnnoRoleController::class, 'methodA');
        self::assertTrue(true);
    }

    public function testClassLevelCheckFail(): void
    {
        StpUtil::login(10001);
        try {
            $this->checkMethod(AnnoRoleFailController::class, 'methodA');
            self::fail('应该抛出 NotRoleException');
        } catch (NotRoleException $e) {
            self::assertSame('staff', $e->getRole());
        }
    }

    // ------------------- SaCheckSafe -------------------

    public function testCheckSafe(): void
    {
        StpUtil::login(10001);

        // 未通过二级认证 => 抛出异常
        try {
            $this->checkMethod(AnnoController::class, 'needSafe');
            self::fail('应该抛出 NotSafeException');
        } catch (NotSafeException $e) {
        }

        // 打开二级认证后 => 通过
        StpUtil::openSafe(1000);
        $this->checkMethod(AnnoController::class, 'needSafe');
        self::assertTrue(true);
    }

    // ------------------- SaCheckDisable -------------------

    public function testCheckDisable(): void
    {
        StpUtil::login(10001);

        // 未封禁 => 通过
        $this->checkMethod(AnnoController::class, 'needNotDisabled');
        self::assertTrue(true);

        // 封禁后 => 抛出异常
        StpUtil::disable(10001, 1000);
        try {
            $this->checkMethod(AnnoController::class, 'needNotDisabled');
            self::fail('应该抛出 DisableServiceException');
        } catch (DisableServiceException $e) {
        }
    }

    // ------------------- SaCheckOr -------------------

    public function testCheckOrNotLoginThrows(): void
    {
        // login 与 permission 全部不满足 => 抛出第一个异常（NotLoginException）
        $this->expectException(NotLoginException::class);
        $this->checkMethod(AnnoController::class, 'orCheck');
    }

    public function testCheckOrLoginPass(): void
    {
        // 只要 login 校验通过即可提前返回
        StpUtil::login(10001);
        $this->checkMethod(AnnoController::class, 'orCheck');
        self::assertTrue(true);
    }

    public function testCheckOrAppend(): void
    {
        // 注册自定义注解处理器
        SaAnnotationStrategy::instance()->registerAnnotationHandler(new AnnoMockPermHandler());

        StpUtil::login(10001);
        // 第一个 permission 不满足，append 追加的注解校验满足 => 通过
        $this->checkMethod(AnnoController::class, 'orAppend');
        self::assertTrue(true);
    }

    public function testCheckOrAppendFail(): void
    {
        SaAnnotationStrategy::instance()->registerAnnotationHandler(new AnnoMockPermHandler());

        // 未登录：permission 与 append 追加注解校验均不满足 => 抛出第一个异常（NotLoginException）
        $this->expectException(NotLoginException::class);
        $this->checkMethod(AnnoController::class, 'orAppend');
    }

    // ------------------- SaIgnore -------------------

    public function testIgnoreOnMethod(): void
    {
        // 未登录，但方法标注 SaIgnore => 直接跳过校验（抛出 StopMatchException 代表跳过）
        $this->expectException(StopMatchException::class);
        $this->checkMethod(AnnoLoginClass::class, 'ignoredMethod');
    }

    public function testIgnoreOnClass(): void
    {
        // 未登录，但类上标注 SaIgnore 且同时标注 SaCheckLogin => 跳过校验
        $this->expectException(StopMatchException::class);
        $this->checkMethod(AnnoIgnoreClass::class, 'methodA');
    }

    public function testClassWithoutIgnoreStillChecks(): void
    {
        // 未登录，类上仅有 SaCheckLogin => 抛出 NotLoginException
        $this->expectException(NotLoginException::class);
        $this->checkMethod(AnnoLoginClass::class, 'normalMethod');
    }
}

/**
 * 测试用权限数据源
 */
class AnnoStpInterfaceMock implements StpInterface
{
    public function getPermissionList(mixed $loginId, string $loginType): array
    {
        return ['user:add', 'user:update', 'user:delete'];
    }

    public function getRoleList(mixed $loginId, string $loginType): array
    {
        return ['admin', 'super'];
    }

    public function isDisabled(mixed $loginId, string $service): SaDisableWrapperInfo
    {
        return SaDisableWrapperInfo::createNotDisabled();
    }
}

/**
 * 测试用自定义注解
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
class AnnoMockPerm
{
    public function __construct(public string $value = '')
    {
    }
}

/**
 * 测试用自定义注解处理器
 */
class AnnoMockPermHandler implements SaAnnotationHandlerInterface
{
    public function getHandlerAnnotationClass(): string
    {
        return AnnoMockPerm::class;
    }

    public function check(object $at, mixed $element): void
    {
        $this->checkMethod($at, $element);
    }

    public function checkMethod(object $at, mixed $element): void
    {
        StpUtil::checkPermission($at->value);
    }
}

/**
 * 测试控制器
 */
class AnnoController
{
    #[SaCheckLogin]
    public function needLogin(): void
    {
    }

    #[SaCheckPermission(['user:add'])]
    public function needPerm(): void
    {
    }

    #[SaCheckPermission(['user:add', 'user:update'])]
    public function needPermAnd(): void
    {
    }

    #[SaCheckPermission(['order:add'])]
    public function needPermFail(): void
    {
    }

    #[SaCheckPermission(['order:add'], SaMode::OR, ['admin'])]
    public function permOrRolePass(): void
    {
    }

    #[SaCheckPermission(['order:add'], SaMode::OR, ['staff'])]
    public function permOrRoleFail(): void
    {
    }

    #[SaCheckPermission(['order:add'], SaMode::AND, ['admin, super'])]
    public function permOrRoleCommaAndPass(): void
    {
    }

    #[SaCheckPermission(['order:add'], SaMode::AND, ['admin, staff'])]
    public function permOrRoleCommaAndFail(): void
    {
    }

    #[SaCheckRole(['admin'])]
    public function needRolePass(): void
    {
    }

    #[SaCheckRole(['staff'])]
    public function needRoleFail(): void
    {
    }

    #[SaCheckRole(['admin', 'super'])]
    public function needRoleAndPass(): void
    {
    }

    #[SaCheckRole(['admin', 'staff'], SaMode::OR)]
    public function needRoleOrPass(): void
    {
    }

    #[SaCheckOr(login: [new SaCheckLogin()], permission: [new SaCheckPermission(['order:add'])])]
    public function orCheck(): void
    {
    }

    #[SaCheckOr(permission: [new SaCheckPermission(['order:add'])], append: [AnnoMockPerm::class])]
    #[AnnoMockPerm('user:add')]
    public function orAppend(): void
    {
    }

    #[SaCheckSafe]
    public function needSafe(): void
    {
    }

    #[SaCheckDisable]
    public function needNotDisabled(): void
    {
    }
}

/**
 * 类级角色校验控制器（通过）
 */
#[SaCheckRole(['admin'])]
class AnnoRoleController
{
    public function methodA(): void
    {
    }
}

/**
 * 类级角色校验控制器（失败）
 */
#[SaCheckRole(['staff'])]
class AnnoRoleFailController
{
    public function methodA(): void
    {
    }
}

/**
 * 类级登录校验 + 方法级 SaIgnore
 */
#[SaCheckLogin]
class AnnoLoginClass
{
    #[SaIgnore]
    public function ignoredMethod(): void
    {
    }

    public function normalMethod(): void
    {
    }
}

/**
 * 类级 SaIgnore + SaCheckLogin
 */
#[SaIgnore]
#[SaCheckLogin]
class AnnoIgnoreClass
{
    public function methodA(): void
    {
    }
}
