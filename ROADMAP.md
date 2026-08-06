# Sa-Token PHP — 路线图 (ROADMAP)

> 目标：将 [Sa-Token](https://github.com/dromara/sa-token)（v1.45.0，Java）核心功能 1:1 复刻为 PHP
> Composer 包，并深度集成 [webman](https://github.com/walkor/webman)。
> 核心包框架无关（`satoken/satoken`），webman 集成包为 `satoken/webman`。

## 版本规划

| 版本 | 里程碑 | 状态 |
|---|---|---|
| v0.1.0 | 项目骨架 + 核心基础层（异常/工具/配置/上下文/DAO） | ✅ 完成 |
| v0.2.0 | 会话模型 + 核心逻辑（登录/注销/踢人/Token/会话/续期） | ✅ 完成 |
| v0.3.0 | 权限认证（角色/权限/封禁/二级认证/身份切换/多账号） | ✅ 完成 |
| v0.4.0 | 路由鉴权 SaRouter + 注解鉴权 (PHP Attributes) | ✅ 完成 |
| v0.5.0 | 事件监听 + 策略扩展 + Redis DAO + webman starter | ✅ 完成 |
| v1.0.0 | 全量核心 API 对齐 + webman-demo 集成验证 + 文档 | ✅ 已发布（拆分仓库 `wuguofeng/satoken`、`wuguofeng/satoken-webman` + v1.0.0 tag） |
| v1.1.0 | 可选模块：SSO 单点登录 | ⬜ |
| v1.2.0 | 可选模块：OAuth2.0 | ⬜ |
| v1.3.0 | 可选模块：JWT 集成、参数签名、API Key、临时 Token | 🔄 API Key 已提前完成（v1.0.0 起随核心包提供） |

## 实施里程碑

### M1 — 基础层（对应 v0.1.0）
- [x] Monorepo 结构、composer 包、LICENSE (Apache-2.0)、README、ROADMAP
- [x] `SaToken\Exception\*` 全套异常（NotLogin / NotPermission / NotRole / NotSafe / Disable / SaToken 等）
- [x] `SaToken\Util\SaFoxUtil`、`SaHexUtil`、`SaTokenConsts`、`SaResult`、`SaErrorCode`、`SaBase32Util`
- [x] `SaToken\Config\SaTokenConfig`、`SaCookieConfig`、`SaTokenConfigFactory`
- [x] `SaToken\Context\SaTokenContext` 接口 + `SaRequest/SaResponse/SaStorage` + `SaHolder` + Mock 实现
- [x] `SaToken\Dao\SaTokenDao` 接口 + `SaTokenDaoDefaultImpl`（内存）
- [x] `SaToken\Log\SaLog` + `SaLogForConsole`
- [x] `SaToken\Json\SaJsonTemplate` + 默认实现
- [x] `SaToken\Serializer\SaSerializerTemplate` + JSON（含类型标记扩展）/JDK 风格实现

### M2 — 会话与核心逻辑（对应 v0.2.0）
- [x] `SaToken\Session\SaSession`、`SaTerminalInfo`、`SaSessionCustomUtil`、`SaTtlMethods`、`SaRawSessionUtil`、`SaRawSessionDelegator`
- [x] `SaToken\Stp\StpInterface` + `StpInterfaceDefaultImpl`（权限数据源）+ `SaDisableWrapperInfo`
- [x] `SaToken\Stp\SaLoginParameter`、`SaLogoutParameter`、`SaTokenInfo`
- [x] `SaToken\SaManager`（全局组件注册中心）
- [x] `SaToken\Stp\StpLogic`（核心逻辑，登录/注销/踢人/顶人/会话/续期/角色/权限/封禁/二级认证/身份切换）
- [x] `SaToken\Stp\StpUtil`（静态门面，1:1 对齐 Java API）

### M3 — 权限认证（对应 v0.3.0）
- [x] 角色/权限校验（hasRole / checkRole / hasPermission / checkPermission / And / Or）
- [x] 封禁（disable / checkDisable / disableLevel / 服务维度）
- [x] 二级认证（openSafe / checkSafe / closeSafe / 服务维度）
- [x] 身份切换（switchTo / endSwitch / isSwitch）
- [x] 多账号体系（StpUtilAdmin 等派生门面 + SaManager::getStpLogic）

### M4 — 路由与注解鉴权（对应 v0.4.0）
- [x] `SaToken\Router\SaRouter` + `SaRouterStaff` + `SaHttpMethod`（ant 风格匹配、Restful）
- [x] `SaToken\Annotation\*` PHP Attributes（SaCheckLogin / SaCheckPermission / SaCheckRole / SaCheckSafe / SaCheckDisable / SaCheckOr / SaIgnore / SaMode）
- [x] `SaToken\Annotation\Handler\*` 处理器
- [x] `SaToken\Strategy\SaStrategy`（函数式扩展点）

### M5 — 事件、策略与 webman starter（对应 v0.5.0）
- [x] `SaToken\Listener\SaTokenListener` + `SaTokenEventCenter`
- [x] `SaToken\Temp\SaTempTemplate` + `SaTempUtil`（临时 Token）
- [x] `SaToken\Same\SaSameTemplate`（同源认证）
- [x] `SaToken\Secure\SaSecureUtil`（MD5/SHA1/SHA256/SHA384/SHA512/AES，AES 密钥由 md5($key, true) 派生）
- [x] webman starter：`SaTokenContextForWebman`、`SaRequestForWebman` / `SaResponseForWebman` / `SaStorageForWebman`、`SaTokenMiddleware`（上下文/路由拦截/注解鉴权/CORS）
- [x] webman Redis DAO（`SaTokenDaoForRedis`，基于 `webman/redis`，支持连接名 / 客户端注入 / key 前缀）
- [x] M5 测试：`tests/SecureTempModuleTest.php`、`tests/WebmanContextModuleTest.php`、`tests/RedisDaoModuleTest.php`、`tests/RedisDaoRealRedisTest.php`（真实 redis 服务可用时执行）

### M6 — 验证与发布（对应 v1.0.0）
- [x] PHPUnit 单元测试（core 全覆盖）
- [x] 集成到 `/Users/wuguofeng/Workspace/ai/webman-demo`：config/plugin、StpInterface 对接 Laravel ORM、示例接口
- [x] 文档：安装、快速开始、API 对照表、多账号、Redis、注解鉴权、中间件
- [x] 发布前检查清单（composer validate / 依赖声明 / branch-alias / LICENSE / CHANGELOG），见 [docs/release.md](docs/release.md)
- [x] 拆分仓库（`wuguofeng/satoken`、`wuguofeng/satoken-webman`）+ 打 v1.0.0 tag（见 [docs/release.md](docs/release.md)）
- [ ] Packagist 注册（需人工在 packagist.org 完成，见 [docs/release.md](docs/release.md)）

### M7 — 后续可选模块
- [ ] SSO 单点登录（同域 / 跨域 / 跨 Redis，参数防丢）
- [ ] OAuth2.0（授权码 / 隐藏式 / 密码 / 客户端凭证）
- [ ] JWT 集成（无状态 / 有状态 / 混合）
- [ ] API 参数签名（防篡改 / 防重放）
- [x] API Key 授权（`SaApiKeyUtil` / `SaCheckApiKey` 注解 / Scope / 索引 / 自定义加载器，见 [docs/api-key.md](docs/api-key.md)）
- [ ] Http Basic / Digest 认证
- [ ] TOTP 动态口令

## 设计原则

1. **1:1 复刻**：类名、方法名、常量、错误码、默认配置与 Java 版对齐，降低迁移成本。
2. **核心零依赖**：`satoken/satoken` 不依赖任何框架，仅 `php >=8.1`。
3. **上下文抽象**：仿 Java ThreadLocal，PHP 通过 `SaTokenContext` 抽象 + webman `support\Context`（协程安全）注入请求。
4. **存储可插拔**：一切数据读写走 `SaTokenDao` 接口，提供内存与 Redis 实现。
5. **多进程安全**：workerman 常驻内存多进程，生产环境必须使用 Redis DAO 保证会话一致。

## Java → PHP 适配说明

| Java 特性 | PHP 对应方案 |
|---|---|
| 方法重载（如 `login(id)` / `login(id, device)`） | 变参 `login($id, ...$args)` + 按类型/数量分发 |
| Spring 注解 + AOP | PHP 8 Attributes + webman 中间件反射 |
| ThreadLocal | webman `support\Context`（协程感知） |
| `SaSecureUtil`（MD5/SHA 家族/AES） | PHP `md5`/`hash`/`openssl`，AES 密钥由 `md5($key, true)` 派生 |
| `BCrypt` / `SaBase64Util` | PHP 原生 `password_hash`/`password_verify`/`crypt`/`base64_encode`，API 与 Java 对齐且密文可互操作 |
| Java 原生序列化 | 自定义 JSON + 类型标记序列化 |
| 泛型 / 函数式接口 | 类型注解 / `Closure` |
| Maven 多模块 | Composer 多包 Monorepo（path 仓库） |
