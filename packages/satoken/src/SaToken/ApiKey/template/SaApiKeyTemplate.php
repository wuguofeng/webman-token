<?php

namespace SaToken\ApiKey\Template;

use SaToken\ApiKey\Error\SaApiKeyErrorCode;
use SaToken\ApiKey\Exception\ApiKeyException;
use SaToken\ApiKey\Exception\ApiKeyScopeException;
use SaToken\ApiKey\Model\ApiKeyModel;
use SaToken\ApiKey\SaApiKeyManager;
use SaToken\Config\SaTokenConfig;
use SaToken\Context\SaHolder;
use SaToken\Context\Model\SaRequest;
use SaToken\Dao\SaTokenDao;
use SaToken\SaManager;
use SaToken\Session\SaRawSessionDelegator;
use SaToken\Session\SaSession;
use SaToken\Strategy\SaStrategy;
use SaToken\Util\SaFoxUtil;

/**
 * API Key 操作类
 *
 * @author click33
 * @since 1.42.0
 */
class SaApiKeyTemplate
{
    /**
     * 默认命名空间
     */
    public const string DEFAULT_NAMESPACE = 'apikey';

    /**
     * 在 raw-session 中的保存索引列表使用的 key
     */
    public const string API_KEY_LIST = '__HD_API_KEY_LIST';

    /**
     * 命名空间
     */
    public string $namespace;

    /**
     * Raw Session 读写委托
     */
    public SaRawSessionDelegator $rawSessionDelegator;

    public function __construct(?string $namespace = self::DEFAULT_NAMESPACE)
    {
        if (SaFoxUtil::isEmpty($namespace)) {
            throw new ApiKeyException('namespace 不能为空');
        }
        $this->namespace = (string) $namespace;
        $this->rawSessionDelegator = new SaRawSessionDelegator($this->namespace);
    }

    // ------------------- ApiKey 读取 -------------------

    /**
     * 根据 apiKey 从 Cache 获取 ApiKeyModel 信息
     */
    public function getApiKeyModelFromCache(string $apiKey): ?ApiKeyModel
    {
        $obj = $this->getSaTokenDao()->getObjectByType($this->splicingApiKeySaveKey($apiKey), ApiKeyModel::class);
        return $obj instanceof ApiKeyModel ? $obj : null;
    }

    /**
     * 根据 apiKey 从 Database 获取 ApiKeyModel 信息
     */
    public function getApiKeyModelFromDatabase(string $apiKey): ?ApiKeyModel
    {
        return SaApiKeyManager::getSaApiKeyDataLoader()->getApiKeyModelFromDatabase($this->namespace, $apiKey);
    }

    /**
     * 获取 ApiKeyModel，无效的 ApiKey 会返回 null
     */
    public function getApiKey(?string $apiKey): ?ApiKeyModel
    {
        if (SaFoxUtil::isEmpty($apiKey)) {
            return null;
        }
        // 先从缓存中获取，缓存中找不到就尝试从数据库获取
        $apiKeyModel = $this->getApiKeyModelFromCache((string) $apiKey);
        if ($apiKeyModel === null) {
            $apiKeyModel = $this->getApiKeyModelFromDatabase((string) $apiKey);
            $this->saveApiKey($apiKeyModel);
        }
        return $apiKeyModel;
    }

    /**
     * 校验 ApiKey，成功返回 ApiKeyModel，失败则抛出异常
     */
    public function checkApiKey(?string $apiKey): ApiKeyModel
    {
        $ak = $this->getApiKey($apiKey);
        if ($ak === null) {
            throw (new ApiKeyException('无效 API Key: ' . $apiKey))
                ->setApiKey($apiKey)->setCode(SaApiKeyErrorCode::CODE_12301);
        }
        if ($ak->timeExpired()) {
            throw (new ApiKeyException('API Key 已过期: ' . $apiKey))
                ->setApiKey($apiKey)->setCode(SaApiKeyErrorCode::CODE_12302);
        }
        if (!$ak->getIsValid()) {
            throw (new ApiKeyException('API Key 已被禁用: ' . $apiKey))
                ->setApiKey($apiKey)->setCode(SaApiKeyErrorCode::CODE_12303);
        }
        return $ak;
    }

    /**
     * 持久化：ApiKeyModel
     */
    public function saveApiKey(?ApiKeyModel $ak): void
    {
        if ($ak === null) {
            return;
        }
        // 数据自检
        $ak->checkByCanSaved();

        // 保存 ApiKeyModel
        $saveKey = $this->splicingApiKeySaveKey((string) $ak->getApiKey());
        if ($ak->timeExpired()) {
            $this->getSaTokenDao()->deleteObject($saveKey);
        } else {
            $this->getSaTokenDao()->setObject($saveKey, $ak, $ak->expiresIn());
        }

        // 记录索引
        if ($this->getIsRecordIndex()) {
            // 添加索引
            $session = $this->rawSessionDelegator->getSessionById($ak->getLoginId());
            $apiKeyList = $session->get(self::API_KEY_LIST);
            if (!is_array($apiKeyList)) {
                $apiKeyList = [];
            }
            if (!in_array($ak->getApiKey(), $apiKeyList, true)) {
                $apiKeyList[] = $ak->getApiKey();
                $session->set(self::API_KEY_LIST, $apiKeyList);
            }

            // 调整 ttl
            $this->adjustIndex($ak->getLoginId(), $session);
        }
    }

    /**
     * 获取 ApiKey 所代表的 LoginId
     */
    public function getLoginIdByApiKey(string $apiKey): mixed
    {
        return $this->checkApiKey($apiKey)->getLoginId();
    }

    /**
     * 删除 ApiKey
     */
    public function deleteApiKey(string $apiKey): void
    {
        // 删 ApiKeyModel
        $ak = $this->getApiKeyModelFromCache($apiKey);
        if ($ak === null) {
            return;
        }
        $this->getSaTokenDao()->deleteObject($this->splicingApiKeySaveKey($apiKey));

        // 删索引
        if ($this->getIsRecordIndex()) {
            // RawSession 中不存在，提前退出
            $session = $this->rawSessionDelegator->getSessionById($ak->getLoginId(), false);
            if ($session === null) {
                return;
            }
            // 索引无记录，提前退出
            $apiKeyList = $session->get(self::API_KEY_LIST);
            if (!is_array($apiKeyList)) {
                $apiKeyList = [];
            }
            if (!in_array($apiKey, $apiKeyList, true)) {
                return;
            }

            // 如果只有一个 ApiKey，则整个 RawSession 删掉
            if (count($apiKeyList) === 1) {
                $this->rawSessionDelegator->deleteSessionById($ak->getLoginId());
            } else {
                // 否则移除此 ApiKey 并保存
                $keyIndex = array_search($apiKey, $apiKeyList, true);
                if ($keyIndex !== false) {
                    array_splice($apiKeyList, $keyIndex, 1);
                }
                $session->set(self::API_KEY_LIST, $apiKeyList);
            }
        }
    }

    /**
     * 删除指定 loginId 的所有 ApiKey
     */
    public function deleteApiKeyByLoginId(mixed $loginId): void
    {
        // 先判断是否开启索引
        if (!$this->getIsRecordIndex()) {
            SaManager::getLog()->warn('当前 API Key 模块未开启索引记录功能，无法执行 deleteApiKeyByLoginId 操作');
            return;
        }

        // RawSession 中不存在，提前退出
        $session = $this->rawSessionDelegator->getSessionById($loginId, false);
        if ($session === null) {
            return;
        }

        // 先删 ApiKeyModel
        $apiKeyList = $session->get(self::API_KEY_LIST);
        if (!is_array($apiKeyList)) {
            $apiKeyList = [];
        }
        foreach ($apiKeyList as $apiKey) {
            $this->getSaTokenDao()->deleteObject($this->splicingApiKeySaveKey($apiKey));
        }

        // 再删索引
        $this->rawSessionDelegator->deleteSessionById($loginId);
    }

    // ------- 创建 -------

    /**
     * 创建一个 ApiKeyModel 对象
     *
     * @param mixed $loginId 账号 id（null=不绑定，创建后再通过 setLoginId 绑定）
     */
    public function createApiKeyModel(mixed $loginId = null): ApiKeyModel
    {
        $apiKey = (SaStrategy::instance()->generateUniqueToken)(
            'API Key',
            SaManager::getConfig()->getMaxTryTimes(),
            fn() => $this->randomApiKeyValue(),
            fn($apiKey) => $this->getApiKey($apiKey) === null
        );
        $model = (new ApiKeyModel())->setApiKey($apiKey);
        if ($loginId !== null) {
            $timeout = SaApiKeyManager::getConfig()->getTimeout();
            $expiresTime = ($timeout === SaTokenDao::NEVER_EXPIRE)
                ? SaTokenDao::NEVER_EXPIRE
                : self::nowMs() + $timeout * 1000;
            $model->setLoginId($loginId)->setIsValid(true)->setExpiresTime($expiresTime);
        }
        return $model;
    }

    /**
     * 随机一个 ApiKey 码
     */
    public function randomApiKeyValue(): string
    {
        return SaApiKeyManager::getConfig()->getPrefix() . SaFoxUtil::getRandomString(36);
    }

    // ------------------- Scope 校验 -------------------

    /**
     * 判断：指定 ApiKey 是否具有指定 Scope 列表 (AND 模式，需要全部具备)
     */
    public function hasApiKeyScope(string $apiKey, array $scopes): bool
    {
        try {
            $this->checkApiKeyScope($apiKey, $scopes);
            return true;
        } catch (ApiKeyException $e) {
            return false;
        }
    }

    /**
     * 校验：指定 ApiKey 是否具有指定 Scope 列表 (AND 模式，需要全部具备)，如果不具备则抛出异常
     */
    public function checkApiKeyScope(string $apiKey, array $scopes): void
    {
        $ak = $this->checkApiKey($apiKey);
        if (SaFoxUtil::isEmptyArray($scopes)) {
            return;
        }
        foreach ($scopes as $scope) {
            if (!in_array($scope, $ak->getScopes(), true)) {
                throw (new ApiKeyScopeException('该 API Key 不具备 Scope：' . $scope))
                    ->setApiKey($apiKey)->setScope($scope)->setCode(SaApiKeyErrorCode::CODE_12311);
            }
        }
    }

    /**
     * 判断：指定 ApiKey 是否具有指定 Scope 列表 (OR 模式，具备其一即可)
     */
    public function hasApiKeyScopeOr(string $apiKey, array $scopes): bool
    {
        try {
            $this->checkApiKeyScopeOr($apiKey, $scopes);
            return true;
        } catch (ApiKeyException $e) {
            return false;
        }
    }

    /**
     * 校验：指定 ApiKey 是否具有指定 Scope 列表 (OR 模式，具备其一即可)，如果不具备则抛出异常
     */
    public function checkApiKeyScopeOr(string $apiKey, array $scopes): void
    {
        $ak = $this->checkApiKey($apiKey);
        if (SaFoxUtil::isEmptyArray($scopes)) {
            return;
        }
        foreach ($scopes as $scope) {
            if (in_array($scope, $ak->getScopes(), true)) {
                return;
            }
        }
        $firstScope = $scopes[0] ?? '';
        throw (new ApiKeyScopeException('该 API Key 不具备 Scope：' . $firstScope))
            ->setApiKey($apiKey)->setScope($firstScope)->setCode(SaApiKeyErrorCode::CODE_12311);
    }

    /**
     * 判断：指定 ApiKey 是否属于指定 LoginId
     */
    public function isApiKeyLoginId(string $apiKey, mixed $loginId): bool
    {
        try {
            $this->checkApiKeyLoginId($apiKey, $loginId);
            return true;
        } catch (ApiKeyException $e) {
            return false;
        }
    }

    /**
     * 校验：指定 ApiKey 是否属于指定 LoginId，如果不是则抛出异常
     */
    public function checkApiKeyLoginId(string $apiKey, mixed $loginId): void
    {
        $ak = $this->getApiKey($apiKey);
        if ($ak === null) {
            throw (new ApiKeyException('无效 API Key: ' . $apiKey))
                ->setApiKey($apiKey)->setCode(SaApiKeyErrorCode::CODE_12301);
        }
        if (SaFoxUtil::notEquals((string) $ak->getLoginId(), (string) $loginId)) {
            throw (new ApiKeyException('该 API Key 不属于用户: ' . $loginId))
                ->setApiKey($apiKey)->setCode(SaApiKeyErrorCode::CODE_12312);
        }
    }

    // ------------------- 索引操作 -------------------

    /**
     * 调整指定 SaSession 的 TTL 值，以保证最小化内存占用
     *
     * @param mixed $loginId
     * @param SaSession|null $session 可填写 null，代表使用 loginId 现场查询
     */
    public function adjustIndex(mixed $loginId, ?SaSession $session): void
    {
        // 先判断是否开启索引
        if (!$this->getIsRecordIndex()) {
            SaManager::getLog()->warn('当前 API Key 模块未开启索引记录功能，无法执行 adjustIndex 操作');
            return;
        }

        // 未提供则现场查询
        if ($session === null) {
            $session = $this->rawSessionDelegator->getSessionById($loginId, false);
            if ($session === null) {
                return;
            }
        }

        // 重新整理索引列表
        $apiKeyList = $session->get(self::API_KEY_LIST);
        if (!is_array($apiKeyList)) {
            $apiKeyList = [];
        }
        $apiKeyNewList = [];
        $apiKeyModelList = [];
        foreach ($apiKeyList as $apikey) {
            $ak = $this->getApiKeyModelFromCache($apikey);
            if ($ak === null || $ak->timeExpired()) {
                continue;
            }
            $apiKeyNewList[] = $apikey;
            $apiKeyModelList[] = $ak;
        }
        // 如果队列里已无有效值，则删除该 session
        if (empty($apiKeyNewList)) {
            $this->rawSessionDelegator->deleteSessionById($loginId);
            return;
        }
        $session->set(self::API_KEY_LIST, $apiKeyNewList);

        // 调整 SaSession TTL
        $maxTtl = 0;
        foreach ($apiKeyModelList as $ak) {
            $ttl = $ak->expiresIn();
            if ($ttl === SaTokenDao::NEVER_EXPIRE) {
                $maxTtl = SaTokenDao::NEVER_EXPIRE;
                break;
            }
            if ($ttl > $maxTtl) {
                $maxTtl = $ttl;
            }
        }
        if ($maxTtl !== 0) {
            $session->updateTimeout($maxTtl);
        }
    }

    /**
     * 获取指定 loginId 的 ApiKey 列表记录
     *
     * @return ApiKeyModel[]
     */
    public function getApiKeyList(mixed $loginId): array
    {
        // 先判断是否开启索引
        if (!$this->getIsRecordIndex()) {
            SaManager::getLog()->warn('当前 API Key 模块未开启索引记录功能，无法执行 getApiKeyList 操作');
            return [];
        }

        // 先查 RawSession
        $apiKeyModelList = [];
        $session = $this->rawSessionDelegator->getSessionById($loginId, false);
        if ($session === null) {
            return $apiKeyModelList;
        }

        // 从 RawSession 遍历查询
        $apiKeyList = $session->get(self::API_KEY_LIST);
        if (!is_array($apiKeyList)) {
            $apiKeyList = [];
        }
        foreach ($apiKeyList as $apikey) {
            $ak = $this->getApiKeyModelFromCache($apikey);
            if ($ak === null || $ak->timeExpired()) {
                continue;
            }
            $apiKeyModelList[] = $ak;
        }
        return $apiKeyModelList;
    }

    // ------------------- 请求查询 -------------------

    /**
     * 数据读取：从请求对象中读取 ApiKey，获取不到返回 null
     */
    public function readApiKeyValue(SaRequest $request): ?string
    {
        // 优先从请求参数中获取
        $apiKey = $request->getParam($this->namespace);
        if (SaFoxUtil::isNotEmpty($apiKey)) {
            return $apiKey;
        }

        // 然后请求头
        $apiKey = $request->getHeader($this->namespace);
        if (SaFoxUtil::isNotEmpty($apiKey)) {
            return $apiKey;
        }

        // 最后从 Authorization 中获取
        $apiKey = $this->getAuthorizationValue($request);
        if (SaFoxUtil::isNotEmpty($apiKey)) {
            if (str_ends_with((string) $apiKey, ':')) {
                $apiKey = substr((string) $apiKey, 0, -1);
            }
            return $apiKey;
        }

        return null;
    }

    /**
     * 数据读取：从请求对象中读取 ApiKey，并查询到 ApiKeyModel 信息
     */
    public function currentApiKey(): ApiKeyModel
    {
        $apiKey = $this->readApiKeyValue(SaHolder::getRequest());
        return $this->checkApiKey($apiKey);
    }

    /**
     * 读取 Authorization 请求头中的认证值（去掉 Basic 前缀，参考 SaHttpBasicUtil）
     */
    protected function getAuthorizationValue(SaRequest $request): ?string
    {
        $authorization = $request->getHeader('Authorization');
        if (SaFoxUtil::isEmpty($authorization)) {
            return null;
        }
        $prefix = 'Basic ';
        if (str_starts_with((string) $authorization, $prefix)) {
            $authorization = substr((string) $authorization, strlen($prefix));
        }
        return $authorization;
    }

    // ------------------- 拼接 key -------------------

    /**
     * 拼接key：ApiKey 持久化
     */
    public function splicingApiKeySaveKey(string $apiKey): string
    {
        return $this->getSaTokenConfig()->getTokenName() . ':' . $this->namespace . ':' . $apiKey;
    }

    // -------- bean 对象代理 --------

    /**
     * 获取使用的 getSaTokenDao 实例
     */
    public function getSaTokenDao(): SaTokenDao
    {
        return SaManager::getSaTokenDao();
    }

    /**
     * 获取使用的 SaTokenConfig 实例
     */
    public function getSaTokenConfig(): SaTokenConfig
    {
        return SaManager::getConfig();
    }

    /**
     * 是否保存索引信息
     */
    public function getIsRecordIndex(): bool
    {
        return (bool) SaApiKeyManager::getSaApiKeyDataLoader()->getIsRecordIndex();
    }

    /**
     * 当前时间（13位毫秒时间戳）
     */
    protected static function nowMs(): int
    {
        return (int) (microtime(true) * 1000);
    }
}
