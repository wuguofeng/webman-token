# 中间件与路由拦截

`SaTokenMiddleware`（`SaToken\Webman\Middleware\SaTokenMiddleware`）是 webman 集成的核心，
由插件自动注册为全局中间件，在**每个请求**进入时执行四步：

1. **上下文初始化** — 建立协程安全的 Sa-Token 上下文（`support\Context`）
2. **跨域 CORS** — 命中 OPTIONS 预检直接返回 204
3. **路由拦截** — 执行 `config('plugin.satoken.app')['auth']` 回调
4. **注解鉴权** — 反射控制器校验 PHP Attributes

> 建议在 `config/plugin/satoken/app.php` 设置 `'enable' => false` 可一键关闭全部鉴权动作。

## 路由拦截（SaRouter）

在 `app.php` 的 `auth` 项中编写拦截规则，所有请求进入时都会执行：

```php
'auth' => function () {
    \SaToken\Router\SaRouter::match('/**')
        ->notMatch(['/login', '/register', '/assets/**'])
        ->check(fn() => \SaToken\Stp\StpUtil::checkLogin());
},
```

### 匹配语法（Ant 风格）

| 通配符 | 含义 | 示例 |
|---|---|---|
| `*` | 匹配任意字符（单层） | `/user/*` 匹配 `/user/a`、`/user/1` |
| `**` | 匹配任意层数 | `/user/**` 匹配 `/user/a/b` |
| `?` | 匹配单个字符 | `/user/?` 匹配 `/user/a` |
| Restful 参数 | `{id}` 形式 | `/user/{id}` 由 `SaHttpMethod` 支持 |

### 常用链式方法

```php
SaRouter::match('/**')                    // 匹配规则
    ->notMatch(['/login', '/satoken/**']) // 排除规则（可数组）
    ->check(fn() => StpUtil::checkLogin()); // 校验回调，未通过直接抛异常
```

- `SaRouter::stop()` — 停止后续匹配，直接进入 Controller（跳过后续拦截）
- `SaRouter::back($result)` — 直接返回结果给客户端，不再执行 Controller

### 校验回调

校验回调里可以写任意鉴权逻辑，未通过时抛出对应异常即可：

```php
'auth' => function () {
    SaRouter::match('/admin/**')
        ->check(fn() => StpUtil::checkRole('admin'));

    SaRouter::match('/api/**')
        ->notMatch('/api/public/**')
        ->check(fn() => StpUtil::checkLogin());
},
```

## 注解鉴权

中间件对每个请求自动执行控制器注解校验（`'annotation' => true` 时），
详见 [注解鉴权](annotation-auth.md)。

## 跨域（CORS）

```php
// 关闭
'cors' => false,

// 默认策略（* 全放行）
'cors' => true,

// 自定义
'cors' => [
    'origin'        => 'https://example.com',
    'allowHeaders'  => 'Content-Type, Authorization',
    'allowMethods'  => 'GET, POST, PUT, DELETE',
    'maxAge'        => 3600,
],
```

命中 OPTIONS 预检请求时，中间件直接返回 `204`。

## 路由匹配器

`SaRouter` 的 Ant 路径匹配默认由内置 `SaAntPathMatcher` 提供
（`SaToken\Webman\Util\SaAntPathMatcher`）。可在 `routeMatcher` 项自定义：

```php
'routeMatcher' => fn(string $pattern, string $path): bool => /* 自定义匹配 */,
```

## 与自定义中间件协作

Sa-Token 中间件会包裹后续中间件与控制器执行，期间 `SaHolder` / `StpUtil` 均可安全访问
当前请求的上下文。请求结束后自动清理上下文，避免数据串扰（协程安全）。

## 请求 / 响应适配层

webman 集成包提供与核心上下文模型一一对应的适配：

| 核心模型 | webman 适配 |
|---|---|
| `SaToken\Context\SaRequest` | `SaToken\Webman\Model\SaRequestForWebman` |
| `SaToken\Context\SaResponse` | `SaToken\Webman\Model\SaResponseForWebman` |
| `SaToken\Context\SaStorage` | `SaToken\Webman\Model\SaStorageForWebman` |
| `SaTokenContext` | `SaToken\Webman\SaTokenContextForWebman` |
