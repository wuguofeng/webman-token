# Sa-Token PHP 核心包（satoken/satoken）

轻量级 **PHP 权限认证框架**，Java 版 [Sa-Token](https://github.com/dromara/sa-token)（v1.45.0）的 1:1 复刻，框架无关，适配任意 PHP 框架。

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

## 安装

```bash
composer require satoken/satoken
```

## 快速开始

```php
use SaToken\Stp\StpUtil;

// 登录
StpUtil::login(10001);

// 校验当前会话是否已登录
StpUtil::checkLogin();

// 获取当前登录账号 id
$id = StpUtil::getLoginId();

// 退出登录
StpUtil::logout();
```

> 需要存储层时，实现 `SaToken\Dao\SaTokenDao` 接口并注入 `SaManager`；webman 场景请使用 [satoken/webman](https://github.com/wuguofeng/sa-token-webman) 集成包。

## 文档

- 完整文档见 monorepo：[github.com/wuguofeng/webman-token](https://github.com/wuguofeng/webman-token)

## License

[Apache-2.0](LICENSE)
