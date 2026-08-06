# Changelog

所有值得注意的变更都会记录在此文件中。

格式基于 [Keep a Changelog](https://keepachangelog.com/zh-CN/1.1.0/)，
版本遵循 [语义化版本](https://semver.org/lang/zh-CN/)。

## [Unreleased]

### Added

- API Key 授权模块（对应 Java `sa-token-apikey`，随核心包提供，无额外依赖）：
  - `SaToken\ApiKey\*`：`SaApiKeyUtil`（静态门面）、`SaApiKeyTemplate`（支持命名空间多实例）、`SaApiKeyManager`、`ApiKeyModel`、`SaApiKeyConfig`（prefix `AK-` / 30 天有效期 / 索引开关）
  - 秘钥生命周期：创建（`SaStrategy::generateUniqueToken` 防碰撞）、保存（过期自动删除）、校验（无效 12301 / 过期 12302 / 禁用 12303）、删除、按用户删除
  - Scope 授权：AND / OR 双模式（`checkApiKeyScope` / `checkApiKeyScopeOr` / `hasApiKeyScope`）、归属校验（12312）
  - 索引维护：`getApiKeyList` / `deleteApiKeyByLoginId`，`isRecordIndex` 可关闭
  - 请求读取：参数 → 请求头 `apikey` → `Authorization`（剥 `Basic ` 前缀）三级解析
  - 自定义数据加载器：继承 `SaApiKeyDataLoader` 从数据库加载，缓存回源自动处理
  - 注解鉴权：`#[SaCheckApiKey(scope, mode)]` + `SaApiKeyManager::install()` 注册，可入 `#[SaCheckOr]`
  - 文档：新增 `docs/api-key.md`

### Changed

- 文档：新增 `docs/release.md` 发布检查清单
- 依赖：`satoken/webman` 声明 `webman/redis` 依赖（Redis DAO 默认客户端需要）
- 依赖：`satoken/webman` 将 `satoken/satoken` 约束收紧为 `^1.0`
- 依赖：核心包与集成包补充 branch-alias（`dev-main` → `1.0.x-dev`），开发期即可用 `^1.0` 解析

## [1.0.0] - 2026-08-06

### Added

- 全量核心 API 对齐 Java Sa-Token v1.45.0：
  - 基础层：`SaToken\Exception\*` 异常体系、`SaToken\Util\*` 工具、`SaToken\Config\SaTokenConfig`
  - 上下文：`SaToken\Context\SaTokenContext` 及其 ThreadLocal/Mock 实现
  - 会话模型：`SaToken\Session\SaSession`、Token Session、账号 Session、匿名 Token Session
  - 核心逻辑：`SaToken\Stp\StpUtil` / `StpLogic`（登录/注销/踢人/顶号/会话/续期/身份切换）
  - 权限认证：角色、权限、封禁、二级认证、`SaToken\Application\StpInterface`
  - 多账号体系：按 loginType 隔离的独立 `StpLogic`
  - 路由鉴权：`SaToken\Router\SaRouter`（Ant 路径匹配、stop/back）
  - 注解鉴权：`SaToken\Annotation\*`（`#[SaCheckLogin]` 等 7 个注解 + `SaMode` + `#[SaIgnore]`）
  - 事件与策略：`SaToken\Listener\SaTokenEventCenter`、`SaToken\Strategy\SaStrategy` / `SaAnnotationStrategy`
  - 工具类：`SaSecureUtil`（MD5/SHA1/SHA256/SHA384/SHA512/AES）、`SaTempUtil`（临时 Token）、Same-Token
- webman 集成包 `satoken/webman`：
  - `SaToken\Webman\SaTokenContextForWebman`（协程安全上下文）
  - `SaToken\Webman\Middleware\SaTokenMiddleware`（上下文/路由拦截/注解鉴权/CORS）
  - `SaToken\Webman\Dao\SaTokenDaoForRedis`（兼容 phpredis/predis）
  - `SaToken\Webman\Util\SaAntPathMatcher`、插件安装器
- 测试：154 个用例 / 405 断言（核心 + webman 中间件 + Redis DAO + 真实 Redis）
- 文档：安装、API 对照表、注解鉴权、中间件、Redis、多账号

### Changed

- PHP 联合类型内不使用 `mixed`（PHP 8.1 兼容）
- AES 密钥派生使用确定性 `md5($key, true)`（AES-128-ECB），与 Java SHA1PRNG 不一致属预期
