# Java Sa-Token 与 PHP 版本 API 对照表

> 对照 Java 版 [Sa-Token](https://github.com/dromara/sa-token) **v1.45.0**。
> Java 命名空间 `cn.dev33.satoken.*`，PHP 命名空间 `SaToken\*`，类名与方法名一一对应。

## 类名对照

| Java | PHP |
|---|---|
| `cn.dev33.satoken.stp.StpUtil` | `SaToken\Stp\StpUtil` |
| `cn.dev33.satoken.stp.StpLogic` | `SaToken\Stp\StpLogic` |
| `cn.dev33.satoken.SaManager` | `SaToken\SaManager` |
| `cn.dev33.satoken.context.SaHolder` | `SaToken\Context\SaHolder` |
| `cn.dev33.satoken.config.SaTokenConfig` | `SaToken\Config\SaTokenConfig` |
| `cn.dev33.satoken.dao.SaTokenDao` | `SaToken\Dao\SaTokenDao` |
| `cn.dev33.satoken.session.SaSession` | `SaToken\Session\SaSession` |
| `cn.dev33.satoken.session.SaTerminalInfo` | `SaToken\Session\SaTerminalInfo` |
| `cn.dev33.satoken.router.SaRouter` | `SaToken\Router\SaRouter` |
| `cn.dev33.satoken.strategy.SaStrategy` | `SaToken\Strategy\SaStrategy` |
| `cn.dev33.satoken.secure.SaSecureUtil` | `SaToken\Secure\SaSecureUtil` |
| `cn.dev33.satoken.temp.SaTempUtil` | `SaToken\Temp\SaTempUtil` |
| `cn.dev33.satoken.listener.SaTokenEventCenter` | `SaToken\Listener\SaTokenEventCenter` |
| `cn.dev33.satoken.exception.NotLoginException` | `SaToken\Exception\NotLoginException` |
| `cn.dev33.satoken.exception.NotPermissionException` | `SaToken\Exception\NotPermissionException` |
| `cn.dev33.satoken.exception.NotRoleException` | `SaToken\Exception\NotRoleException` |

## StpUtil 常用方法对照

| Java（`StpUtil.xxx`） | PHP（`StpUtil::xxx`） | 说明 |
|---|---|---|
| `login(id)` | `login(mixed $id)` | 会话登录 |
| `logout()` | `logout()` | 当前会话登出 |
| `logout(loginId)` | `logout(mixed $loginId)` | 指定账号登出 |
| `kickout(loginId)` | `kickout(mixed $loginId)` | 踢人下线 |
| `replaced(loginId)` | `replaced(mixed $loginId)` | 顶人下线 |
| `isLogin()` | `isLogin(?mixed $loginId = null)` | 是否登录 |
| `checkLogin()` | `checkLogin()` | 校验登录 |
| `getLoginId()` | `getLoginId(mixed $defaultValue = null)` | 获取登录 id |
| `getLoginIdAsString()/AsInt()/AsLong()` | `getLoginIdAsString()/AsInt()/AsLong()` | 类型化 id |
| `getTokenValue()` | `getTokenValue()` | 当前 token 值 |
| `getTokenInfo()` | `getTokenInfo(): SaTokenInfo` | token 信息（名称/值/过期时间等） |
| `getTokenTimeout()` | `getTokenTimeout(?string $token = null)` | token 剩余有效期 |
| `renewTimeout(timeout)` | `renewTimeout(int\|string $timeoutOrToken, ?int $timeout = null)` | 续期 |
| `getSession()` | `getSession(bool $isCreate = true): SaSession` | 获取账号 Session |
| `getTokenSession()` | `getTokenSession(bool $isCreate = true)` | 获取 Token Session |
| `getSessionByLoginId(id)` | `getSessionByLoginId(mixed $loginId, bool $isCreate = true)` | 指定账号 Session |
| `getRoleList()` | `getRoleList(mixed $loginId = null): array` | 角色列表 |
| `hasRole(role)` | `hasRole(mixed $role, mixed $loginId = null)` | 是否拥有角色 |
| `checkRole(role)` | `checkRole(string $role)` | 校验角色（无则抛 `NotRoleException`） |
| `checkRoleAnd(...)/checkRoleOr(...)` | `checkRoleAnd(...)/checkRoleOr(...)` | 组合校验 |
| `getPermissionList()` | `getPermissionList(mixed $loginId = null): array` | 权限列表 |
| `hasPermission(p)` | `hasPermission(mixed $permission, mixed $loginId = null)` | 是否拥有权限 |
| `checkPermission(p)` | `checkPermission(string $permission)` | 校验权限（无则抛 `NotPermissionException`） |
| `checkPermissionAnd(...)/Or(...)` | `checkPermissionAnd(...)/Or(...)` | 组合校验 |
| `disable(id, service, time)` | `disable(mixed $loginId, int\|string $timeOrService, ?int $time = null)` | 封禁账号 |
| `isDisable(id, service)` | `isDisable(mixed $loginId, ?string $service = null)` | 是否被封禁 |
| `checkDisable(id, ...)` | `checkDisable(mixed $loginId, ...$services)` | 校验封禁 |
| `untieDisable(id, ...)` | `untieDisable(mixed $loginId, ...$services)` | 解封 |
| `disableLevel(...)` | `disableLevel(mixed $loginId, ...)` | 阶梯封禁 |
| `openSafe(service, time)` | `openSafe(int\|string $safeTimeOrService, ?int $safeTime = null)` | 开启二级认证 |
| `isSafe(service)` | `isSafe(?string $serviceOrToken = null, ?string $service = null)` | 二级认证是否通过 |
| `checkSafe(service)` | `checkSafe(?string $service = null)` | 校验二级认证 |
| `closeSafe(service)` | `closeSafe(?string $service = null)` | 关闭二级认证 |
| `switchTo(id)` | `switchTo(mixed $loginId, ?callable $function = null)` | 身份切换 |
| `endSwitch()` | `endSwitch()` | 结束身份切换 |
| `getTokenValueByLoginId(id)` | `getTokenValueByLoginId(mixed $loginId, ?string $deviceType = null)` | 查询账号 token |

## 多账号体系

Java 中通过 `StpUtil`（loginType=`login`）与 `StpAdminUtil`（loginType=`admin`）区分账号体系；
PHP 中通过 `StpUtil` 与其下挂的 `StpLogic` 集合实现（`SaManager::getStpLogic($loginType)`）。

```php
use SaToken\Stp\StpUtil;

// 默认体系（loginType=login）
StpUtil::login(10001);

// admin 体系（独立 token / Session / 数据前缀）
SaManager::getStpLogic('admin')->login(20001);
SaManager::getStpLogic('admin')->getLoginId();

// 注解指定体系
#[SaCheckLogin(type: 'admin')]
#[SaCheckPermission(value: ['user:add'], type: 'admin')]
```

各体系的 token、Session、封禁数据均以 `satoken:login:` / `satoken:admin:` 等前缀隔离。
详见 [多账号体系](multi-account.md)。

## 注解（PHP Attributes）对照

| Java 注解 | PHP Attribute | 参数 |
|---|---|---|
| `@SaCheckLogin` | `#[SaCheckLogin]` | `type` |
| `@SaCheckPermission` | `#[SaCheckPermission]` | `value`, `mode`, `orRole`, `type` |
| `@SaCheckRole` | `#[SaCheckRole]` | `value`, `mode`, `type` |
| `@SaCheckSafe` | `#[SaCheckSafe]` | `value`（service）, `type` |
| `@SaCheckDisable` | `#[SaCheckDisable]` | `value`（service）, `level`, `type` |
| `@SaCheckOr` | `#[SaCheckOr]` | 组合子注解 |
| `@SaIgnore` | `#[SaIgnore]` | 忽略下方注解 |
| `@SaMode.AND / OR` | `SaToken\Annotation\SaMode::AND / OR` | 校验模式 |

## 路由拦截（SaRouter）

| Java | PHP |
|---|---|
| `SaRouter.match(pattern)` | `SaRouter::match(string $pattern)` |
| `.notMatch(pattern)` | `->notMatch(array\|string $pattern)` |
| `.check(fn)` | `->check(callable $fn)` |
| `SaRouter.stop()` | `SaRouter::stop()` |
| `SaRouter.back(result)` | `SaRouter::back(mixed $result)` |
| Ant 匹配：`*` `**` `?` | 同（`SaToken\Webman\Util\SaAntPathMatcher`） |

## 会话（SaSession）对照

| Java | PHP |
|---|---|
| `session.getId()` | `$session->getId()` |
| `session.set(key, value)` | `$session->set(string $key, mixed $value)` |
| `session.get(key)` | `$session->get(string $key)` |
| `session.delete(key)` | `$session->delete(string $key)` |
| `session.has(key)` | `$session->has(string $key)` |
| `session.timeout()` | `$session->timeout()` |
| `session.updateTimeout(t)` | `$session->updateTimeout(int $timeout)` |
| `SaSessionCustomUtil.*` | `SaSessionCustomUtil::*` |

## 工具类对照

| Java | PHP |
|---|---|
| `SaSecureUtil.md5/sha1/sha256/sha384/sha512` | `SaSecureUtil::md5/sha1/sha256/sha384/sha512` |
| `SaSecureUtil.md5BySalt/sha256BySalt` | `SaSecureUtil::md5BySalt/sha256BySalt` |
| `SaSecureUtil.aesEncrypt/aesDecrypt` | `SaSecureUtil::aesEncrypt/aesDecrypt` |
| `SaTempUtil.createToken/parseToken` | `SaTempUtil::createToken/parseToken` |
| `SaTempUtil.getTimeout/deleteToken` | `SaTempUtil::getTimeout/deleteToken` |
| `SaResult.ok/error` | `SaToken\Util\SaResult::ok/error` |

> **已知差异**：Java AES 密钥由 SHA1PRNG 派生（Java 特有，PHP 不可复刻），本实现改用确定性
> `md5($key, true)` 派生 16 字节密钥（AES-128-ECB）。同一语言内加解密互通，跨语言密文互通不在支持范围。
> Java 版已标记 `@Deprecated` 的 RSA 系列方法未移植。
