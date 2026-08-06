# API Key 秘钥授权

API Key 模块用于**服务间调用 / 第三方开放接口**场景：为账号签发长期有效的秘钥，
通过请求参数、请求头或 `Authorization`（Basic）提交，框架自动校验有效性、Scope 与归属。

> 对应 Java Sa-Token 的 `sa-token-apikey` 插件（v1.42.0+），PHP 侧位于核心包
> `SaToken\ApiKey\*`（1:1 移植，无需额外安装）。

## 核心类

| 类 | 说明 |
|---|---|
| `SaToken\ApiKey\Template\SaApiKeyUtil` | 静态门面，日常使用入口 |
| `SaToken\ApiKey\Template\SaApiKeyTemplate` | 核心操作类（可按命名空间多实例隔离） |
| `SaToken\ApiKey\SaApiKeyManager` | 全局组件管理（配置 / 数据加载器 / 操作类） |
| `SaToken\ApiKey\Model\ApiKeyModel` | 秘钥数据模型 |
| `SaToken\ApiKey\Config\SaApiKeyConfig` | 模块配置 |
| `SaToken\ApiKey\Loader\SaApiKeyDataLoader` | 数据加载器（默认仅缓存；继承实现可从数据库加载） |
| `SaToken\ApiKey\Annotation\SaCheckApiKey` | 注解鉴权 |

## 基本用法

```php
use SaToken\ApiKey\Template\SaApiKeyUtil;

// 1. 为账号创建 API Key（默认有效期 30 天，前缀 AK-）
$ak = SaApiKeyUtil::createApiKeyModel(10001)
    ->setTitle('测试密钥')
    ->addScope('user:read', 'user:write');
SaApiKeyUtil::saveApiKey($ak);

// 2. 校验 API Key，失败抛出 ApiKeyException，成功返回 ApiKeyModel
$model = SaApiKeyUtil::checkApiKey($ak->getApiKey());
$loginId = SaApiKeyUtil::getLoginIdByApiKey($ak->getApiKey());   // 10001

// 3. 校验 Scope（AND：必须全部具备；OR：具备其一即可）
SaApiKeyUtil::checkApiKeyScope($ak->getApiKey(), ['user:read']);
SaApiKeyUtil::checkApiKeyScopeOr($ak->getApiKey(), ['user:read', 'order:list']);
SaApiKeyUtil::hasApiKeyScope($ak->getApiKey(), ['user:read']);    // true / false

// 4. 校验归属
SaApiKeyUtil::checkApiKeyLoginId($ak->getApiKey(), 10001);

// 5. 删除
SaApiKeyUtil::deleteApiKey($ak->getApiKey());       // 删除单个
SaApiKeyUtil::deleteApiKeyByLoginId(10001);         // 删除某账号全部

// 6. 某账号的密钥列表
$list = SaApiKeyUtil::getApiKeyList(10001);         // ApiKeyModel[]
```

## 请求提交方式（readApiKeyValue 解析顺序）

1. 请求参数：`?apikey=xxx`（参数名 = 命名空间，默认 `apikey`）
2. 请求头：`apikey: xxx`
3. `Authorization` 头：`Basic AK-xxx:` 或裸 `AK-xxx`

```php
// 从当前请求读取并校验，返回 ApiKeyModel
$current = SaApiKeyUtil::currentApiKey();
```

## 注解鉴权

```php
use SaToken\ApiKey\Annotation\SaCheckApiKey;
use SaToken\Annotation\SaMode;

// 必须先安装注解处理器（幂等）
SaToken\ApiKey\SaApiKeyManager::install();

class OpenApiController
{
    // 请求中必须携带有效 API Key
    #[SaCheckApiKey]
    public function any() {}

    // 必须同时具备全部 scope（AND，默认）
    #[SaCheckApiKey(scope: ['user:read', 'user:write'])]
    public function and() {}

    // 具备其一即可（OR）
    #[SaCheckApiKey(scope: ['order:list', 'user:read'], mode: SaMode::OR)]
    public function or() {}
}
```

> webman 插件可在 `config/plugin/satoken/app.php` 的 `auth` 回调或项目 `config/bootstrap.php`
> 中调用一次 `SaApiKeyManager::install()`；也可以直接注册处理器：
> `SaAnnotationStrategy::instance()->registerAnnotationHandler(new SaCheckApiKeyHandler())`。

## 配置（SaApiKeyConfig）

| 配置项 | 默认值 | 说明 |
|---|---|---|
| `prefix` | `AK-` | 生成 API Key 的前缀 |
| `timeout` | `2592000`（30 天） | 创建时默认有效期，-1=永久（不影响已创建的 Key） |
| `isRecordIndex` | `true` | 是否记录索引（关闭后无法 `getApiKeyList` / `deleteApiKeyByLoginId`） |

```php
use SaToken\ApiKey\SaApiKeyManager;

SaApiKeyManager::getConfig()
    ->setPrefix('SK-')
    ->setTimeout(-1);
```

## 自定义数据加载器（数据库存储）

默认实现只使用 DAO 缓存（重启即失效）。生产环境建议继承 `SaApiKeyDataLoader`
从数据库加载，框架会自动「先查缓存，未命中再查数据库，并回写缓存」：

```php
use SaToken\ApiKey\Loader\SaApiKeyDataLoader;
use SaToken\ApiKey\Model\ApiKeyModel;

class MyApiKeyDataLoader extends SaApiKeyDataLoader
{
    public function getApiKeyModelFromDatabase(string $namespace, string $apiKey): ?ApiKeyModel
    {
        // 从数据库查询并构造 ApiKeyModel（无需处理缓存，框架已内置）
        $row = Db::table('api_key')->where('api_key', $apiKey)->first();
        if (!$row) {
            return null;
        }
        return (new ApiKeyModel())
            ->setApiKey($row['api_key'])
            ->setLoginId($row['login_id'])
            ->setExpiresTime($row['expires_time'])
            ->setIsValid((bool) $row['is_valid'])
            ->setScopes(json_decode($row['scopes'] ?? '[]', true));
    }
}

SaApiKeyManager::setSaApiKeyDataLoader(new MyApiKeyDataLoader());
```

## 异常与错误码

| 异常 | 错误码 | 场景 |
|---|---|---|
| `ApiKeyException` | 12301 | 无效 API Key |
| `ApiKeyException` | 12302 | API Key 已过期 |
| `ApiKeyException` | 12303 | API Key 已被禁用 |
| `ApiKeyException` | 12304 | 字段自检未通过 |
| `ApiKeyScopeException` | 12311 | 不具备指定 Scope |
| `ApiKeyException` | 12312 | 不属于指定用户 |

## 自定义命名空间（多实例隔离）

`SaApiKeyTemplate` 支持命名空间，不同命名空间的 Key 互不干扰（key 前缀
`{tokenName}:{namespace}:{apiKey}`）：

```php
use SaToken\ApiKey\SaApiKeyManager;
use SaToken\ApiKey\Template\SaApiKeyTemplate;
use SaToken\ApiKey\Template\SaApiKeyUtil;

SaApiKeyManager::setSaApiKeyTemplate(new SaApiKeyTemplate('open-api'));
// 此后 SaApiKeyUtil 的操作全部落在 open-api 命名空间
```

## 与 SaCheckOr 组合

注册后 `#[SaCheckApiKey]` 可直接放进 `#[SaCheckOr]` 的 `append` 中，实现
「登录 或 API Key 其一即可」：

```php
use SaToken\Annotation\SaCheckLogin;
use SaToken\Annotation\SaCheckOr;

#[SaCheckOr(login: [new SaCheckLogin()], append: [SaCheckApiKey::class])]
public function loginOrApiKey() {}
```
