# 注解鉴权（PHP Attributes）

Sa-Token 提供一组 PHP 8 Attributes，可标注在控制器类或方法上，由
`SaTokenMiddleware`（全局中间件）在请求进入时自动反射校验，实现鉴权与业务解耦。

> 前置条件：`config/plugin/satoken/app.php` 中 `'annotation' => true`（默认开启），
> 且路由必须使用控制器 `[Controller::class, 'method']` 形式注册（中间件通过路由回调反射出类与方法）。

## 基础注解

| Attribute | 说明 |
|---|---|
| `#[SaCheckLogin]` | 必须登录，未登录抛 `NotLoginException`（401） |
| `#[SaCheckRole(['admin'])]` | 必须拥有指定角色，否则抛 `NotRoleException`（403） |
| `#[SaCheckPermission(['user:add'])]` | 必须拥有指定权限，否则抛 `NotPermissionException`（403） |
| `#[SaCheckSafe]` | 必须通过二级认证，否则抛 `NotSafeException` |
| `#[SaCheckDisable]` | 账号不能被封禁，否则抛 `DisableServiceException` |
| `#[SaIgnore]` | 忽略（覆盖）下方的其它校验注解 |

## 使用方法

```php
use SaToken\Annotation\SaCheckLogin;
use SaToken\Annotation\SaCheckPermission;
use SaToken\Annotation\SaCheckRole;

class OrderController
{
    #[SaCheckLogin]                              // 登录即可
    public function list() {}

    #[SaCheckLogin]
    #[SaCheckPermission(['order:create'])]        // 登录 + 权限
    public function create() {}

    #[SaCheckRole(['admin'])]                     // 仅管理员
    public function delete() {}

    #[SaIgnore]                                  // 放行（覆盖上面的校验）
    #[SaCheckLogin]
    public function health() {}
}
```

多个注解同时存在时**全部**需要校验通过（AND 语义）；`#[SaIgnore]` 可标注在类上放行整个控制器。

## 组合模式（And / Or）

```php
use SaToken\Annotation\SaCheckPermission;
use SaToken\Annotation\SaMode;

// OR 模式：拥有 order:create 或 order:update 任一权限即可
#[SaCheckPermission(value: ['order:create', 'order:update'], mode: SaMode::OR)]

// AND 模式（默认）：两个权限必须同时具备
#[SaCheckPermission(value: ['order:create', 'order:delete'])]

// orRole：拥有权限 或 拥有 admin 角色，其一即可
#[SaCheckPermission(value: ['order:delete'], orRole: ['admin'])]
```

角色同理：

```php
use SaToken\Annotation\SaCheckRole;

#[SaCheckRole(value: ['admin', 'manager'], mode: SaMode::OR)]   // 任一角色
#[SaCheckRole(value: ['admin', 'manager'])]                     // 同时具备（默认 AND）
```

## 或逻辑组合（SaCheckOr）

`#[SaCheckOr]` 将多个条件以「或」关系组合，任一组通过即放行：

```php
use SaToken\Annotation\SaCheckOr;

// 登录 或 拥有 admin 角色 或 拥有 user:delete 权限，其一即可
#[SaCheckOr(login: [true], role: ['admin'], permission: ['user:delete'])]
```

## 注解放行（SaIgnore）

标注 `#[SaIgnore]` 后，当前类 / 方法上的其它注解一律跳过：

```php
#[SaIgnore]
#[SaCheckLogin]
class PublicController
{
    public function index() {}   // 无需登录
}
```

## 多账号体系

每个注解均支持 `type` 参数指定账号体系（默认 `login`）：

```php
#[SaCheckLogin(type: 'admin')]
#[SaCheckPermission(value: ['user:add'], type: 'admin')]
```

## 类级注解

注解可标注在控制器类上，作用于该控制器全部方法；方法上的注解会叠加生效：

```php
#[SaCheckLogin]
class UserController
{
    #[SaCheckPermission(['user:add'])]   // 登录 + user:add
    public function add() {}
}
```

## 原理

`SaTokenMiddleware` 通过路由回调反射出当前控制器类与方法，调用
`SaAnnotationStrategy::get()->checkMethodAnnotation` 逐条校验注解。
校验策略在 `SaAnnotationStrategy` 中为函数式扩展点，可按需替换（见 docs/middleware.md）。
