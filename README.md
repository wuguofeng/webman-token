# Sa-Token PHP

轻量级 **PHP 权限认证框架**，Java 版 [Sa-Token](https://github.com/dromara/sa-token)（v1.45.0）的 1:1 复刻，为 PHP 生态带来同样的优雅与简洁。

## 特性

- **登录认证** — 单端/多端登录、同端互斥、记住我、七天免登录
- **权限认证** — 角色认证、权限认证、`And`/`Or` 组合、会话二级认证
- **踢人下线** — 按账号 id / 按 Token 值踢人下线
- **注解式鉴权** — PHP 8 Attributes 优雅分离鉴权与业务
- **路由拦截式鉴权** — 兼容 Restful 风格，SaRouter 一行匹配
- **Session 会话** — 账号 Session / Token Session / 自定义 Session
- **持久层扩展** — 内存 / Redis（`webman/redis`）即插即用
- **Token 风格定制** — uuid / 随机数 / tik 风格，可自定义生成策略
- **账号封禁** — 登录封禁、业务分类封禁、处罚阶梯封禁
- **身份切换** — 临时切换为其它账号操作
- **多账号体系** — User/Admin 多套账号独立鉴权
- **全局侦听器** — 登录/注销/踢人等关键操作 AOP 钩子
- **API Key 授权** — 开放接口秘钥签发 / Scope 授权 / 索引管理 / `#[SaCheckApiKey]` 注解
- **框架无关** — 核心零依赖，适配任意 PHP 框架

## 架构

```
packages/
├── satoken/        # 核心包（框架无关，psr-4: SaToken\）
└── satoken-webman/ # webman 集成包（psr-4: SaToken\Webman\）
```

## 快速开始（webman）

```bash
composer require satoken/satoken satoken/webman
```

实现权限数据源：

```php
namespace app\satoken;

use SaToken\Stp\StpInterface;

class StpInterfaceImpl implements StpInterface
{
    public function getPermissionList($loginId, string $loginType): array { /* 查库 */ }
    public function getRoleList($loginId, string $loginType): array { /* 查库 */ }
}
```

登录 & 校验：

```php
use SaToken\StpUtil;

// 会话登录
StpUtil::login(10001);

// 校验是否登录，未登录抛 NotLoginException
StpUtil::checkLogin();

// 获取当前登录账号 id
$id = StpUtil::getLoginId();

// 权限校验
StpUtil::checkPermission('user:add');

// 注解鉴权
#[SaCheckLogin]
#[SaCheckPermission('user:add')]
public function insert() {}
```

## 与 Java 版对照

详见 [docs/java-php-mapping.md](docs/java-php-mapping.md) 与 [ROADMAP.md](ROADMAP.md)。

## 文档

- [ROADMAP](ROADMAP.md)
- [安装与配置](docs/install.md)
- [API 对照表（Java ↔ PHP）](docs/java-php-mapping.md)
- [注解鉴权](docs/annotation-auth.md)
- [中间件与路由拦截](docs/middleware.md)
- [Redis 持久层](docs/redis-dao.md)
- [多账号体系](docs/multi-account.md)
- [Packagist 发布检查清单](docs/release.md)
- [API Key 秘钥授权](docs/api-key.md)

## License

[Apache-2.0](LICENSE)
