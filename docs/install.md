# 安装与配置

## 环境要求

- PHP >= 8.1（推荐 8.2+）
- 扩展：`hash`、`openssl`（AES 加密）
- 可选扩展：`redis`（Redis 持久层）、`event`（webman 高性能事件循环）

## 安装

本仓库为 Monorepo，包含两个 Composer 包：

```text
packages/
├── satoken/        # 核心包（框架无关），包名 satoken/satoken，命名空间 SaToken\
└── satoken-webman/ # webman 集成包，包名 satoken/webman，命名空间 SaToken\Webman\
```

### 通过 Composer 安装（webman 项目）

```bash
composer require satoken/satoken satoken/webman
```

`satoken/webman` 自带 webman 插件机制，安装后会把插件配置发布到项目根目录：

```text
config/plugin/satoken/app.php          # Sa-Token 全部配置
config/plugin/satoken/middleware.php   # 全局中间件注册
```

### Monorepo 本地开发

```bash
# 根目录
composer install
composer test        # 运行全部 PHPUnit 测试
```

## 全局中间件

安装后 `config/plugin/satoken/middleware.php` 会自动注册 `SaTokenMiddleware` 为全局中间件：

```php
return [
    '@' => [SaToken\Webman\Middleware\SaTokenMiddleware::class],
];
```

它提供四合一能力：

1. **上下文初始化** — 为当前请求建立 Sa-Token 上下文（`support\Context` 协程安全）
2. **路由拦截** — 执行 `config('plugin.satoken.app')['auth']` 回调（`SaRouter`）
3. **注解鉴权** — 反射当前控制器，校验 `#[SaCheckLogin]` 等 PHP Attributes
4. **跨域 CORS** — 按 `cors` 配置输出 CORS 头

> 注意：webman 容器直接 `new` 中间件（不做构造参数解析），因此中间件行为完全由
> `config('plugin.satoken.app')` 驱动，无需也不应传构造参数。

## 核心配置（config/plugin/satoken/app.php）

```php
return [
    // 是否启用插件（false 时中间件仍注册，但不做任何鉴权动作）
    'enable' => true,

    // ---- Sa-Token 核心配置（SaToken\Config\SaTokenConfig）----
    'config' => [
        'tokenName'    => 'satoken',   // token 名称（cookie 名 / 数据前缀）
        'timeout'      => 2592000,     // token 有效期（秒），-1 永久
        'isConcurrent' => true,        // 是否允许同一账号并发登录
        'isShare'      => false,       // 同账号同终端是否复用 token
        'isReadBody'   => true,        // 从请求体读取 token
        'isReadHeader' => true,        // 从 header 读取 token
        'isReadCookie' => true,        // 从 cookie 读取 token
        'isLastingCookie' => true,     // 登录后写 cookie
        'isWriteHeader'  => false,     // 登录后写响应头
        'tokenStyle'   => 'uuid',      // uuid / simple-uuid / random-32/64/128 / tik
    ],

    // ---- 持久层（SaTokenDao）----
    'dao' => 'default',   // 'default' 内存 | 'redis' Redis | 实例 / 工厂闭包

    // ---- 权限数据源（StpInterface）----
    'stp' => null,        // StpInterface 实例 或 工厂闭包

    // ---- 路由拦截 ----
    'auth' => null,       // 每个请求进入时执行的回调，null 表示不启用全局拦截

    // ---- 注解鉴权 ----
    'annotation' => true, // 是否校验控制器上的 PHP Attributes

    // ---- 跨域 CORS ----
    'cors' => false,      // false 关闭 | true 默认策略 | 数组自定义

    // ---- 路由匹配器 ----
    'routeMatcher' => null, // null 使用内置 Ant 风格匹配器，或自定义 callable
];
```

### 注入权限数据源

Sa-Token 的角色 / 权限 / 封禁信息由 `StpInterface` 提供，需要在 `app.php` 中注入实现：

```php
'stp' => fn() => new \app\application\SaTokenStpInterface(),
```

```php
// app/application/SaTokenStpInterface.php
class SaTokenStpInterface implements \SaToken\Application\StpInterface
{
    public function getPermissionList(mixed $loginId, string $loginType): array
    {
        // 从你自己的用户表/权限表查询
        return ['user:add', 'user:delete'];
    }

    public function getRoleList(mixed $loginId, string $loginType): array
    {
        return ['admin'];
    }

    public function isDisabled(mixed $loginId, string $service): \SaToken\Application\SaDisableWrapperInfo
    {
        return \SaToken\Application\SaDisableWrapperInfo::createNotDisabled();
    }
}
```

### 路由拦截示例

```php
'auth' => function () {
    \SaToken\Router\SaRouter::match('/**')              // 匹配所有路径
        ->notMatch(['/login', '/register', '/satoken/**']) // 白名单
        ->check(fn() => \SaToken\Stp\StpUtil::checkLogin()); // 未登录抛异常
},
```

## 快速开始

```php
use SaToken\Stp\StpUtil;

// 1. 会话登录
StpUtil::login(10001);

// 2. 当前会话是否登录
if (StpUtil::isLogin()) { /* ... */ }

// 3. 校验登录（未登录抛 NotLoginException -> 401）
StpUtil::checkLogin();

// 4. 获取当前登录账号 id
$id = StpUtil::getLoginId();

// 5. 权限 / 角色校验（未通过抛 NotPermissionException / NotRoleException -> 403）
StpUtil::checkPermission('user:add');
StpUtil::checkRole('admin');

// 6. 登出
StpUtil::logout();
```

## 异常处理

建议在 `config/exception.php` 注册异常处理器，将 Sa-Token 异常映射为规范状态码：

| 异常 | HTTP 状态码 |
|---|---|
| `NotLoginException`（未登录 / token 无效 / 已过期） | 401 |
| `NotPermissionException`（无权限） | 403 |
| `NotRoleException`（无角色） | 403 |
| `DisableServiceException`（账号封禁） | 403 |
| `NotSafeException`（二级认证未通过） | 403 |
| `SameTokenInvalidException`（同源认证失败） | 403 |

参考 `webman-demo/app/exception/SaTokenExceptionHandler.php`。
