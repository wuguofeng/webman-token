<?php

namespace SaToken\Stp;

use SaToken\Listener\SaTokenEventCenter;
use SaToken\SaManager;
use SaToken\Session\SaSession;
use SaToken\Session\SaTerminalInfo;
use SaToken\Stp\Parameter\SaLoginParameter;
use SaToken\Stp\Parameter\SaLogoutParameter;
use SaToken\Stp\Parameter\SaTokenInfo;

/**
 * Sa-Token 权限认证工具类
 *
 * <p>
 *     默认面向 [ login ] 账号体系，多账号体系下可派生子类，
 *     并指定不同 TYPE 与 $stpLogic，例如：
 * </p>
 * <pre>
 *     class StpUserUtil extends StpUtil {
 *         public const string TYPE = 'user';
 *         public static StpLogic $stpLogic;
 *     }
 *     StpUserUtil::$stpLogic = new StpLogic(StpUserUtil::TYPE);
 * </pre>
 *
 * @author click33
 * @since 1.0.0
 */
class StpUtil
{
    private function __construct()
    {
    }

    /**
     * 多账号体系下的类型标识
     */
    public const string TYPE = 'login';

    /**
     * 底层使用的 StpLogic 对象
     */
    public static StpLogic $stpLogic;

    /**
     * 获取当前 StpLogic 的账号类型
     */
    public static function getLoginType(): string
    {
        return static::$stpLogic->getLoginType();
    }

    /**
     * 安全的重置 StpLogic 对象
     *
     * <br> 1、更改此账户的 StpLogic 对象
     * <br> 2、put 到全局 StpLogic 集合中
     * <br> 3、发送事件
     *
     * @param StpLogic $newStpLogic /
     */
    public static function setStpLogic(StpLogic $newStpLogic): void
    {
        // 1、重置此账户的 StpLogic 对象
        static::$stpLogic = $newStpLogic;

        // 2、添加到全局 StpLogic 集合中
        //    以便可以通过 SaManager.getStpLogic(type) 的方式来全局获取到这个 StpLogic
        SaManager::putStpLogic($newStpLogic);

        // 3、$$ 发布事件：更新了 stpLogic 对象
        SaTokenEventCenter::doSetStpLogic($newStpLogic);
    }

    /**
     * 获取 StpLogic 对象
     */
    public static function getStpLogic(): StpLogic
    {
        return static::$stpLogic;
    }

    // ------------------- 获取 token 相关 -------------------

    /**
     * 返回 token 名称，此名称在以下地方体现：Cookie 保存 token 时的名称、提交 token 时参数的名称、存储 token 时的 key 前缀
     */
    public static function getTokenName(): string
    {
        return static::$stpLogic->getTokenName();
    }

    /**
     * 在当前会话写入指定 token 值（重载分发）
     *
     * @param string $tokenValue token 值
     * @param int|SaLoginParameter|null $arg 可选：Cookie存活时间(秒) 或 登录参数
     */
    public static function setTokenValue(string $tokenValue, int|SaLoginParameter|null $arg = null): void
    {
        if ($arg === null) {
            static::$stpLogic->setTokenValue($tokenValue);
        } elseif ($arg instanceof SaLoginParameter) {
            static::$stpLogic->setTokenValueWithLoginParameter($tokenValue, $arg);
        } else {
            static::$stpLogic->setTokenValueWithCookieTimeout($tokenValue, $arg);
        }
    }

    /**
     * 将 token 写入到当前请求的 Storage 存储器里
     *
     * @param string $tokenValue 要保存的 token 值
     */
    public static function setTokenValueToStorage(string $tokenValue): void
    {
        static::$stpLogic->setTokenValueToStorage($tokenValue);
    }

    /**
     * 获取当前请求的 token 值
     */
    public static function getTokenValue(): ?string
    {
        return static::$stpLogic->getTokenValue();
    }

    /**
     * 获取当前请求的 token 值 （不裁剪前缀）
     */
    public static function getTokenValueNotCut(): ?string
    {
        return static::$stpLogic->getTokenValueNotCut();
    }

    /**
     * 获取当前会话的 token 参数信息
     */
    public static function getTokenInfo(): SaTokenInfo
    {
        return static::$stpLogic->getTokenInfo();
    }

    // ------------------- 登录相关操作 -------------------

    // --- 登录

    /**
     * 会话登录（重载分发）
     *
     * @param mixed $id 账号id，建议的类型：（long | int | String）
     * @param mixed $arg 可选：设备类型 | 是否为持久Cookie | 有效期(秒) | SaLoginParameter
     */
    public static function login(mixed $id, mixed $arg = null): void
    {
        static::$stpLogic->login($id, $arg);
    }

    /**
     * 创建指定账号 id 的登录会话数据
     *
     * @param mixed $id 账号id，建议的类型：（long | int | String）
     * @param SaLoginParameter|null $loginParameter 此次登录的参数Model
     */
    public static function createLoginSession(mixed $id, ?SaLoginParameter $loginParameter = null): string
    {
        return static::$stpLogic->createLoginSession($id, $loginParameter);
    }

    /**
     * 获取指定账号 id 的登录会话数据，如果获取不到则创建并返回
     *
     * @param mixed $id 账号id，建议的类型：（long | int | String）
     */
    public static function getOrCreateLoginSession(mixed $id): string
    {
        return static::$stpLogic->getOrCreateLoginSession($id);
    }

    // --- 注销 (根据 token)

    /**
     * 在当前客户端会话注销（重载分发）
     *
     * @param SaLogoutParameter|mixed|null $arg 可选：注销参数 或 账号id（此时代表根据账号id注销）
     */
    public static function logout(mixed $arg = null): void
    {
        if ($arg === null) {
            static::$stpLogic->logout();
        } elseif ($arg instanceof SaLogoutParameter) {
            static::$stpLogic->logout($arg);
        } else {
            static::$stpLogic->logoutByLoginId($arg);
        }
    }

    /**
     * 注销下线，根据指定 token
     *
     * @param string $tokenValue 指定 token
     * @param SaLogoutParameter|null $logoutParameter /
     */
    public static function logoutByTokenValue(string $tokenValue, ?SaLogoutParameter $logoutParameter = null): void
    {
        static::$stpLogic->logoutByTokenValue($tokenValue, $logoutParameter);
    }

    /**
     * 踢人下线，根据指定 token
     * <p> 当对方再次访问系统时，会抛出 NotLoginException 异常，场景值=-5 </p>
     *
     * @param string $tokenValue 指定 token
     * @param SaLogoutParameter|null $logoutParameter 注销参数
     */
    public static function kickoutByTokenValue(string $tokenValue, ?SaLogoutParameter $logoutParameter = null): void
    {
        static::$stpLogic->kickoutByTokenValue($tokenValue, $logoutParameter);
    }

    /**
     * 顶人下线，根据指定 token
     * <p> 当对方再次访问系统时，会抛出 NotLoginException 异常，场景值=-4 </p>
     *
     * @param string $tokenValue 指定 token
     * @param SaLogoutParameter|null $logoutParameter /
     */
    public static function replacedByTokenValue(string $tokenValue, ?SaLogoutParameter $logoutParameter = null): void
    {
        static::$stpLogic->replacedByTokenValue($tokenValue, $logoutParameter);
    }

    // --- 注销 (根据 loginId)

    /**
     * 会话注销，根据账号id 和 设备类型或注销参数（重载分发）
     *
     * @param mixed $loginId 账号id
     * @param mixed $arg 可选：设备类型 | 注销参数
     */
    public static function logoutByLoginId(mixed $loginId, mixed $arg = null): void
    {
        static::$stpLogic->logoutByLoginId($loginId, $arg);
    }

    /**
     * 踢人下线，根据账号id 和 设备类型或注销参数（重载分发）
     * <p> 当对方再次访问系统时，会抛出 NotLoginException 异常，场景值=-5 </p>
     *
     * @param mixed $loginId 账号id
     * @param mixed $arg 可选：设备类型 | 注销参数
     */
    public static function kickout(mixed $loginId, mixed $arg = null): void
    {
        static::$stpLogic->kickoutByLoginId($loginId, $arg);
    }

    /**
     * 顶人下线，根据账号id 和 设备类型或注销参数（重载分发）
     * <p> 当对方再次访问系统时，会抛出 NotLoginException 异常，场景值=-4 </p>
     *
     * @param mixed $loginId 账号id
     * @param mixed $arg 可选：设备类型 | 注销参数
     */
    public static function replaced(mixed $loginId, mixed $arg = null): void
    {
        static::$stpLogic->replacedByLoginId($loginId, $arg);
    }

    // --- 注销 (会话管理辅助方法)

    /**
     * 在 Account-Session 上移除 Terminal 信息 (注销下线方式)
     */
    public static function removeTerminalByLogout(SaSession $session, SaTerminalInfo $terminal): void
    {
        static::$stpLogic->removeTerminalByLogout($session, $terminal);
    }

    /**
     * 在 Account-Session 上移除 Terminal 信息 (踢人下线方式)
     */
    public static function removeTerminalByKickout(SaSession $session, SaTerminalInfo $terminal): void
    {
        static::$stpLogic->removeTerminalByKickout($session, $terminal);
    }

    /**
     * 在 Account-Session 上移除 Terminal 信息 (顶人下线方式)
     */
    public static function removeTerminalByReplaced(SaSession $session, SaTerminalInfo $terminal): void
    {
        static::$stpLogic->removeTerminalByReplaced($session, $terminal);
    }

    // 会话查询

    /**
     * 判断当前会话是否已经登录
     */
    public static function isLogin(mixed $loginId = null): bool
    {
        if (func_num_args() === 0) {
            return static::$stpLogic->isLogin();
        }
        return static::$stpLogic->isLoginById($loginId);
    }

    /**
     * 检验当前会话是否已经登录，如未登录，则抛出异常
     */
    public static function checkLogin(): void
    {
        static::$stpLogic->checkLogin();
    }

    /**
     * 获取当前会话账号id，如果未登录，则抛出异常；传入默认值时，未登录返回默认值
     *
     * @param mixed $defaultValue 默认值
     */
    public static function getLoginId(mixed $defaultValue = null): mixed
    {
        if (func_num_args() === 0) {
            return static::$stpLogic->getLoginId();
        }
        return static::$stpLogic->getLoginIdOrDefault($defaultValue);
    }

    /**
     * 获取当前会话账号id, 如果未登录，则返回null
     */
    public static function getLoginIdDefaultNull(): mixed
    {
        return static::$stpLogic->getLoginIdDefaultNull();
    }

    /**
     * 获取当前会话账号id, 并转换为 String 类型
     */
    public static function getLoginIdAsString(): string
    {
        return static::$stpLogic->getLoginIdAsString();
    }

    /**
     * 获取当前会话账号id, 并转换为 int 类型
     */
    public static function getLoginIdAsInt(): int
    {
        return static::$stpLogic->getLoginIdAsInt();
    }

    /**
     * 获取当前会话账号id, 并转换为 long 类型
     */
    public static function getLoginIdAsLong(): int
    {
        return static::$stpLogic->getLoginIdAsLong();
    }

    /**
     * 获取指定 token 对应的账号id，如果 token 无效或 token 处于被踢、被顶、被冻结等状态，则返回 null
     */
    public static function getLoginIdByToken(string $tokenValue): mixed
    {
        return static::$stpLogic->getLoginIdByToken($tokenValue);
    }

    /**
     * 获取指定 token 对应的账号id，如果 token 无效或 token 处于被踢、被顶等状态 (不考虑被冻结)，则返回 null
     */
    public static function getLoginIdByTokenNotThinkFreeze(string $tokenValue): mixed
    {
        return static::$stpLogic->getLoginIdByTokenNotThinkFreeze($tokenValue);
    }

    /**
     * 获取当前 Token 的扩展信息（此函数只在jwt模式下生效）
     *
     * @param string $tokenValueOrKey 键值 或 指定的 Token 值
     * @param string|null $key 键值
     */
    public static function getExtra(string $tokenValueOrKey, ?string $key = null): mixed
    {
        if ($key === null) {
            return static::$stpLogic->getExtra($tokenValueOrKey);
        }
        return static::$stpLogic->getExtraByToken($tokenValueOrKey, $key);
    }

    // ------------------- Account-Session 相关 -------------------

    /**
     * 获取指定账号 id 的 Account-Session, 如果该 SaSession 尚未创建，isCreate=是否新建并返回
     */
    public static function getSessionByLoginId(mixed $loginId, bool $isCreate = true): ?SaSession
    {
        return static::$stpLogic->getSessionByLoginId($loginId, $isCreate);
    }

    /**
     * 获取指定 key 的 SaSession, 如果该 SaSession 尚未创建，则返回 null
     */
    public static function getSessionBySessionId(string $sessionId): ?SaSession
    {
        return static::$stpLogic->getSessionBySessionIdDefault($sessionId);
    }

    /**
     * 获取当前已登录账号的 Account-Session, 如果该 SaSession 尚未创建，isCreate=是否新建并返回
     */
    public static function getSession(bool $isCreate = true): SaSession
    {
        return static::$stpLogic->getSession($isCreate);
    }

    // ------------------- Token-Session 相关 -------------------

    /**
     * 获取指定 token 的 Token-Session，如果该 SaSession 尚未创建，则新建并返回
     */
    public static function getTokenSessionByToken(string $tokenValue, bool $isCreate = true): ?SaSession
    {
        return static::$stpLogic->getTokenSessionByToken($tokenValue, $isCreate);
    }

    /**
     * 获取当前 token 的 Token-Session，如果该 SaSession 尚未创建，则新建并返回
     */
    public static function getTokenSession(bool $isCreate = true): SaSession
    {
        return static::$stpLogic->getTokenSession($isCreate);
    }

    /**
     * 获取当前匿名 Token-Session （可在未登录情况下使用的Token-Session）
     */
    public static function getAnonTokenSession(bool $isCreate = true): ?SaSession
    {
        return static::$stpLogic->getAnonTokenSession($isCreate);
    }

    // ------------------- Active-Timeout token 最低活跃度 验证相关 -------------------

    /**
     * 续签当前 token：(将 [最后操作时间] 更新为当前时间戳)
     * <h2>
     *     请注意: 即使 token 已被冻结 也可续签成功，
     *     如果此场景下需要提示续签失败，可在此之前调用 checkActiveTimeout() 强制检查是否冻结即可
     * </h2>
     */
    public static function updateLastActiveToNow(): void
    {
        static::$stpLogic->updateLastActiveToNowByCurrent();
    }

    /**
     * 检查当前 token 是否已被冻结，如果是则抛出异常
     */
    public static function checkActiveTimeout(): void
    {
        static::$stpLogic->checkActiveTimeoutByCurrentToken();
    }

    /**
     * 获取当前 token 的最后活跃时间（13位时间戳），如果不存在则返回 -2
     */
    public static function getTokenLastActiveTime(): int
    {
        return static::$stpLogic->getTokenLastActiveTimeByCurrent();
    }

    // ------------------- 过期时间相关 -------------------

    /**
     * 获取当前会话 token 剩余有效时间（单位: 秒，返回 -1 代表永久有效，-2 代表没有这个值）
     */
    public static function getTokenTimeout(?string $token = null): int
    {
        if ($token === null) {
            return static::$stpLogic->getTokenTimeout();
        }
        return static::$stpLogic->getTokenTimeoutByToken($token);
    }

    /**
     * 获取当前登录账号的 Account-Session 剩余有效时间（单位: 秒，返回 -1 代表永久有效，-2 代表没有这个值）
     */
    public static function getSessionTimeout(): int
    {
        return static::$stpLogic->getSessionTimeout();
    }

    /**
     * 获取当前 token 的 Token-Session 剩余有效时间（单位: 秒，返回 -1 代表永久有效，-2 代表没有这个值）
     */
    public static function getTokenSessionTimeout(): int
    {
        return static::$stpLogic->getTokenSessionTimeout();
    }

    /**
     * 获取当前 token 剩余活跃有效期：当前 token 距离被冻结还剩多少时间（单位: 秒，返回 -1 代表永不冻结，-2 代表没有这个值或 token 已被冻结了）
     */
    public static function getTokenActiveTimeout(): int
    {
        return static::$stpLogic->getTokenActiveTimeout();
    }

    /**
     * 对当前 token 的 timeout 值进行续期（重载分发）
     *
     * @param int|string $timeoutOrToken 要修改成为的有效时间 (单位: 秒) 或 指定 token
     * @param int|null $timeout 要修改成为的有效时间 (单位: 秒，填 -1 代表要续为永久有效)
     */
    public static function renewTimeout(int|string $timeoutOrToken, ?int $timeout = null): void
    {
        static::$stpLogic->renewTimeout($timeoutOrToken, $timeout);
    }

    // ------------------- 角色认证操作 -------------------

    /**
     * 获取：当前账号的角色集合（可传入账号id）
     */
    public static function getRoleList(mixed $loginId = null): array
    {
        if (func_num_args() === 0) {
            return static::$stpLogic->getRoleList();
        }
        return static::$stpLogic->getRoleListByLoginId($loginId);
    }

    /**
     * 判断：当前账号是否拥有指定角色, 返回 true 或 false（可传入账号id）
     */
    public static function hasRole(mixed $role, mixed $loginId = null): bool
    {
        if (func_num_args() === 1) {
            return static::$stpLogic->hasRole($role);
        }
        return static::$stpLogic->hasRoleByLoginId($loginId, $role);
    }

    /**
     * 判断：当前账号是否含有指定角色标识 [ 指定多个，必须全部验证通过 ]
     */
    public static function hasRoleAnd(...$roleArray): bool
    {
        return static::$stpLogic->hasRoleAnd(...$roleArray);
    }

    /**
     * 判断：当前账号是否含有指定角色标识 [ 指定多个，只要其一验证通过即可 ]
     */
    public static function hasRoleOr(...$roleArray): bool
    {
        return static::$stpLogic->hasRoleOr(...$roleArray);
    }

    /**
     * 校验：当前账号是否含有指定角色标识, 如果验证未通过，则抛出异常: NotRoleException
     */
    public static function checkRole(string $role): void
    {
        static::$stpLogic->checkRole($role);
    }

    /**
     * 校验：当前账号是否含有指定角色标识 [ 指定多个，必须全部验证通过 ]
     */
    public static function checkRoleAnd(...$roleArray): void
    {
        static::$stpLogic->checkRoleAnd(...$roleArray);
    }

    /**
     * 校验：当前账号是否含有指定角色标识 [ 指定多个，只要其一验证通过即可 ]
     */
    public static function checkRoleOr(...$roleArray): void
    {
        static::$stpLogic->checkRoleOr(...$roleArray);
    }

    // ------------------- 权限认证操作 -------------------

    /**
     * 获取：当前账号的权限码集合（可传入账号id）
     */
    public static function getPermissionList(mixed $loginId = null): array
    {
        if (func_num_args() === 0) {
            return static::$stpLogic->getPermissionList();
        }
        return static::$stpLogic->getPermissionListByLoginId($loginId);
    }

    /**
     * 判断：当前账号是否含有指定权限, 返回 true 或 false（可传入账号id）
     */
    public static function hasPermission(mixed $permission, mixed $loginId = null): bool
    {
        if (func_num_args() === 1) {
            return static::$stpLogic->hasPermission($permission);
        }
        return static::$stpLogic->hasPermissionByLoginId($loginId, $permission);
    }

    /**
     * 判断：当前账号是否含有指定权限 [ 指定多个，必须全部具有 ]
     */
    public static function hasPermissionAnd(...$permissionArray): bool
    {
        return static::$stpLogic->hasPermissionAnd(...$permissionArray);
    }

    /**
     * 判断：当前账号是否含有指定权限 [ 指定多个，只要其一验证通过即可 ]
     */
    public static function hasPermissionOr(...$permissionArray): bool
    {
        return static::$stpLogic->hasPermissionOr(...$permissionArray);
    }

    /**
     * 校验：当前账号是否含有指定权限, 如果验证未通过，则抛出异常: NotPermissionException
     */
    public static function checkPermission(string $permission): void
    {
        static::$stpLogic->checkPermission($permission);
    }

    /**
     * 校验：当前账号是否含有指定权限 [ 指定多个，必须全部验证通过 ]
     */
    public static function checkPermissionAnd(...$permissionArray): void
    {
        static::$stpLogic->checkPermissionAnd(...$permissionArray);
    }

    /**
     * 校验：当前账号是否含有指定权限 [ 指定多个，只要其一验证通过即可 ]
     */
    public static function checkPermissionOr(...$permissionArray): void
    {
        static::$stpLogic->checkPermissionOr(...$permissionArray);
    }

    // ------------------- id 反查 token 相关操作 -------------------

    /**
     * 获取指定账号 id 的 token
     * <p>
     *     在配置为允许并发登录时，此方法只会返回队列的最后一个 token，
     *     如果你需要返回此账号 id 的所有 token，请调用 getTokenValueListByLoginId
     * </p>
     */
    public static function getTokenValueByLoginId(mixed $loginId, ?string $deviceType = null): ?string
    {
        return static::$stpLogic->getTokenValueByLoginId($loginId, $deviceType);
    }

    /**
     * 获取指定账号 id 的 token 集合
     */
    public static function getTokenValueListByLoginId(mixed $loginId, ?string $deviceType = null): array
    {
        return static::$stpLogic->getTokenValueListByLoginId($loginId, $deviceType);
    }

    /**
     * 获取指定账号 id 已登录设备信息集合
     */
    public static function getTerminalListByLoginId(mixed $loginId, ?string $deviceType = null): array
    {
        return static::$stpLogic->getTerminalListByLoginId($loginId, $deviceType);
    }

    /**
     * 获取指定账号 id 已登录设备信息集合，执行特定函数
     */
    public static function forEachTerminalList(mixed $loginId, callable $function): void
    {
        static::$stpLogic->forEachTerminalList($loginId, $function);
    }

    /**
     * 返回当前 token 指向的 SaTerminalInfo 设备信息，如果 token 无效则返回 null
     */
    public static function getTerminalInfo(): ?SaTerminalInfo
    {
        return static::$stpLogic->getTerminalInfo();
    }

    /**
     * 返回指定 token 指向的 SaTerminalInfo 设备信息，如果 Token 无效则返回 null
     */
    public static function getTerminalInfoByToken(string $tokenValue): ?SaTerminalInfo
    {
        return static::$stpLogic->getTerminalInfoByToken($tokenValue);
    }

    /**
     * 返回当前会话的登录设备类型
     */
    public static function getLoginDeviceType(): ?string
    {
        return static::$stpLogic->getLoginDeviceType();
    }

    /**
     * 返回指定 token 会话的登录设备类型
     */
    public static function getLoginDeviceTypeByToken(string $tokenValue): ?string
    {
        return static::$stpLogic->getLoginDeviceTypeByToken($tokenValue);
    }

    /**
     * 返回当前会话的登录设备 ID
     */
    public static function getLoginDeviceId(): ?string
    {
        return static::$stpLogic->getLoginDeviceId();
    }

    /**
     * 返回指定 token 会话的登录设备 ID
     */
    public static function getLoginDeviceIdByToken(string $tokenValue): ?string
    {
        return static::$stpLogic->getLoginDeviceIdByToken($tokenValue);
    }

    /**
     * 判断对于指定 loginId 来讲，指定设备 id 是否为可信任设备
     */
    public static function isTrustDeviceId(mixed $userId, string $deviceId): bool
    {
        return static::$stpLogic->isTrustDeviceId($userId, $deviceId);
    }

    // ------------------- 会话管理 -------------------

    /**
     * 根据条件查询缓存中所有的 token
     *
     * @param ?string $keyword 关键字
     * @param int $start 开始处索引
     * @param int $size 获取数量 (-1代表一直获取到末尾)
     * @param bool $sortType 排序类型（true=正序，false=反序）
     */
    public static function searchTokenValue(?string $keyword, int $start, int $size, bool $sortType): array
    {
        return static::$stpLogic->searchTokenValue($keyword, $start, $size, $sortType);
    }

    /**
     * 根据条件查询缓存中所有的 SessionId
     */
    public static function searchSessionId(?string $keyword, int $start, int $size, bool $sortType): array
    {
        return static::$stpLogic->searchSessionId($keyword, $start, $size, $sortType);
    }

    /**
     * 根据条件查询缓存中所有的 Token-Session-Id
     */
    public static function searchTokenSessionId(?string $keyword, int $start, int $size, bool $sortType): array
    {
        return static::$stpLogic->searchTokenSessionId($keyword, $start, $size, $sortType);
    }

    // ------------------- 账号封禁 -------------------

    /**
     * 封禁：指定账号（重载分发，可指定服务）
     * <p> 此方法不会直接将此账号id踢下线，如需封禁后立即掉线，请追加调用 StpUtil.logout(id)
     *
     * @param mixed $loginId 指定账号id
     * @param int|string $timeOrService 封禁时间, 单位: 秒 （-1=永久封禁） 或 指定服务
     * @param int|null $time 封禁时间, 单位: 秒 （-1=永久封禁）
     */
    public static function disable(mixed $loginId, int|string $timeOrService, ?int $time = null): void
    {
        if (is_string($timeOrService)) {
            static::$stpLogic->disableByService($loginId, $timeOrService, $time);
        } else {
            static::$stpLogic->disable($loginId, $timeOrService);
        }
    }

    /**
     * 判断：指定账号是否已被封禁 (true=已被封禁, false=未被封禁)（可指定服务）
     */
    public static function isDisable(mixed $loginId, ?string $service = null): bool
    {
        if ($service === null) {
            return static::$stpLogic->isDisable($loginId);
        }
        return static::$stpLogic->isDisableByService($loginId, $service);
    }

    /**
     * 校验：指定账号是否已被封禁，如果被封禁则抛出异常（可指定服务）
     */
    public static function checkDisable(mixed $loginId, ...$services): void
    {
        if (empty($services)) {
            static::$stpLogic->checkDisable($loginId);
        } else {
            static::$stpLogic->checkDisableByServices($loginId, ...$services);
        }
    }

    /**
     * 获取：指定账号剩余封禁时间，单位：秒（-1=永久封禁，-2=未被封禁）（可指定服务）
     */
    public static function getDisableTime(mixed $loginId, ?string $service = null): int
    {
        if ($service === null) {
            return static::$stpLogic->getDisableTime($loginId);
        }
        return static::$stpLogic->getDisableTimeByService($loginId, $service);
    }

    /**
     * 解封：指定账号（可指定多个服务）
     */
    public static function untieDisable(mixed $loginId, ...$services): void
    {
        static::$stpLogic->untieDisable($loginId, ...$services);
    }

    // ------------------- 阶梯封禁 -------------------

    /**
     * 封禁：指定账号，并指定封禁等级（重载分发，可指定服务）
     *
     * @param mixed $loginId 指定账号id
     * @param int|string $levelOrService 封禁等级 或 指定服务
     * @param int $levelOrTime 封禁时间 或 封禁等级
     * @param int|null $time 封禁时间, 单位: 秒 （-1=永久封禁）
     */
    public static function disableLevel(mixed $loginId, int|string $levelOrService, int $levelOrTime, ?int $time = null): void
    {
        if ($time === null) {
            static::$stpLogic->disableLevelByLoginId($loginId, $levelOrService, $levelOrTime);
        } else {
            static::$stpLogic->disableLevel($loginId, $levelOrService, $levelOrTime, $time);
        }
    }

    /**
     * 判断：指定账号是否已被封禁到指定等级（重载分发，可指定服务）
     */
    public static function isDisableLevel(mixed $loginId, int|string $serviceOrLevel, ?int $level = null): bool
    {
        if ($level === null) {
            return static::$stpLogic->isDisableLevelByLoginId($loginId, $serviceOrLevel);
        }
        return static::$stpLogic->isDisableLevel($loginId, $serviceOrLevel, $level);
    }

    /**
     * 校验：指定账号是否已被封禁到指定等级（重载分发，可指定服务）（如果已经达到，则抛出异常）
     */
    public static function checkDisableLevel(mixed $loginId, int|string $serviceOrLevel, ?int $level = null): void
    {
        if ($level === null) {
            static::$stpLogic->checkDisableLevelByLoginId($loginId, $serviceOrLevel);
        } else {
            static::$stpLogic->checkDisableLevel($loginId, $serviceOrLevel, $level);
        }
    }

    /**
     * 获取：指定账号被封禁的等级，如果未被封禁则返回-2（可指定服务）
     */
    public static function getDisableLevel(mixed $loginId, ?string $service = null): int
    {
        if ($service === null) {
            return static::$stpLogic->getDisableLevelByLoginId($loginId);
        }
        return static::$stpLogic->getDisableLevel($loginId, $service);
    }

    // ------------------- 临时身份切换 -------------------

    /**
     * 临时切换身份为指定账号id
     */
    public static function switchTo(mixed $loginId, ?callable $function = null): void
    {
        static::$stpLogic->switchTo($loginId, $function);
    }

    /**
     * 结束临时切换身份
     */
    public static function endSwitch(): void
    {
        static::$stpLogic->endSwitch();
    }

    /**
     * 判断当前请求是否正处于 [ 身份临时切换 ] 中
     */
    public static function isSwitch(): bool
    {
        return static::$stpLogic->isSwitch();
    }

    // ------------------- 二级认证 -------------------

    /**
     * 在当前会话 开启二级认证（重载分发，可指定业务标识）
     *
     * @param int|string $safeTimeOrService 维持时间 (单位: 秒) 或 业务标识
     * @param int|null $safeTime 维持时间 (单位: 秒)
     */
    public static function openSafe(int|string $safeTimeOrService, ?int $safeTime = null): void
    {
        if (is_string($safeTimeOrService)) {
            static::$stpLogic->openSafeByService($safeTimeOrService, $safeTime);
        } else {
            static::$stpLogic->openSafe($safeTimeOrService);
        }
    }

    /**
     * 判断：当前会话是否处于二级认证时间内（重载分发，可指定业务标识或token）
     *
     * @param string|null $serviceOrToken 业务标识 或 Token 值
     * @param string|null $service 业务标识
     */
    public static function isSafe(?string $serviceOrToken = null, ?string $service = null): bool
    {
        if (func_num_args() === 0) {
            return static::$stpLogic->isSafe();
        }
        if ($service === null) {
            return static::$stpLogic->isSafeByService($serviceOrToken);
        }
        return static::$stpLogic->isSafeByTokenAndService($serviceOrToken, $service);
    }

    /**
     * 校验：当前会话是否已通过二级认证，如未通过则抛出异常（可指定业务标识）
     */
    public static function checkSafe(?string $service = null): void
    {
        if ($service === null) {
            static::$stpLogic->checkSafe();
        } else {
            static::$stpLogic->checkSafeByService($service);
        }
    }

    /**
     * 获取：当前会话的二级认证剩余有效时间（单位: 秒, 返回-2代表尚未通过二级认证）（可指定业务标识）
     */
    public static function getSafeTime(?string $service = null): int
    {
        if ($service === null) {
            return static::$stpLogic->getSafeTime();
        }
        return static::$stpLogic->getSafeTimeByService($service);
    }

    /**
     * 在当前会话 结束二级认证（可指定业务标识）
     */
    public static function closeSafe(?string $service = null): void
    {
        if ($service === null) {
            static::$stpLogic->closeSafe();
        } else {
            static::$stpLogic->closeSafeByService($service);
        }
    }

    // ------------------- Bean 对象、字段代理 -------------------

    /**
     * 根据当前配置对象创建一个 SaLoginParameter 对象
     */
    public static function createSaLoginParameter(): SaLoginParameter
    {
        return static::$stpLogic->createSaLoginParameter();
    }

    // ------------------- 过期方法 -------------------

    /**
     * <h2>请更换为 getLoginDeviceType </h2>
     * 返回当前会话的登录设备类型
     */
    public static function getLoginDevice(): ?string
    {
        return static::$stpLogic->getLoginDevice();
    }

    /**
     * <h2>请更换为 getLoginDeviceTypeByToken </h2>
     * 返回指定 token 会话的登录设备类型
     */
    public static function getLoginDeviceByToken(string $tokenValue): ?string
    {
        return static::$stpLogic->getLoginDeviceByToken($tokenValue);
    }
}

StpUtil::$stpLogic = new StpLogic(StpUtil::TYPE);
