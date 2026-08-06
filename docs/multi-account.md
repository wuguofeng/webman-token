# 多账号体系

Sa-Token 支持多套账号体系（如 User / Admin）并行鉴权，各体系拥有**独立的 token、Session、
角色权限、封禁数据**。

## 概念

每个账号体系由一个 `StpLogic` 实例承载，以 `loginType` 标识：

| loginType | 用途 | token 数据前缀 |
|---|---|---|
| `login` | 默认体系（`StpUtil` 下挂） | `satoken:login:*` |
| `admin` | 后台管理员体系（示例） | `satoken:admin:*` |

`StpUtil` 是 `login` 体系的便捷门面；其它体系通过 `SaManager::getStpLogic($loginType)` 获取。

## 使用

```php
use SaToken\SaManager;
use SaToken\Stp\StpUtil;

// 1. 用户端登录（login 体系）
StpUtil::login(10001);

// 2. 管理端登录（admin 体系）
$adminLogic = SaManager::getStpLogic('admin');
$adminLogic->login(1);
$adminLogic->getLoginId();        // 1
$adminLogic->checkPermission('admin:manage');

// 3. 两套体系互不影响
StpUtil::checkLogin();            // 校验的是 login 体系的登录态
SaManager::getStpLogic('admin')->checkLogin();  // 校验 admin 体系
```

## 自定义多体系门面（可选）

可以像 `StpUtil` 一样为 `admin` 体系封装静态门面：

```php
// app/satoken/StpAdminUtil.php
class StpAdminUtil
{
    public static function login(mixed $id): void
    {
        SaManager::getStpLogic('admin')->login($id);
    }

    public static function checkLogin(): void
    {
        SaManager::getStpLogic('admin')->checkLogin();
    }

    public static function getLoginId(mixed $defaultValue = null): mixed
    {
        return SaManager::getStpLogic('admin')->getLoginId($defaultValue);
    }

    public static function logout(): void
    {
        SaManager::getStpLogic('admin')->logout();
    }
}
```

## 注解与路由拦截指定体系

```php
use SaToken\Annotation\SaCheckLogin;
use SaToken\Annotation\SaCheckPermission;

#[SaCheckLogin(type: 'admin')]
#[SaCheckPermission(value: ['admin:manage'], type: 'admin')]
public function manage() {}
```

```php
// 路由拦截中按体系分别拦截
'auth' => function () {
    \SaToken\Router\SaRouter::match('/admin/**')
        ->check(fn() => \SaToken\SaManager::getStpLogic('admin')->checkLogin());
    \SaToken\Router\SaRouter::match('/user/**')
        ->check(fn() => \SaToken\Stp\StpUtil::checkLogin());
},
```

## 数据隔离

不同体系的 key 前缀不同，天然隔离：

```
satoken:login:token:xxx        # login 体系 token
satoken:admin:token:xxx        # admin 体系 token
satoken:login:session:xxx
satoken:admin:session:xxx
```

封禁、二级认证等同样按 `loginType` 隔离，可分别控制。
