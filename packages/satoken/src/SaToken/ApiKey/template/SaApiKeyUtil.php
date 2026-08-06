<?php

namespace SaToken\ApiKey\Template;

use SaToken\ApiKey\Model\ApiKeyModel;
use SaToken\ApiKey\SaApiKeyManager;
use SaToken\Context\Model\SaRequest;
use SaToken\Session\SaSession;

/**
 * API Key 操作工具类
 *
 * @author click33
 * @since 1.42.0
 */
class SaApiKeyUtil
{
    /**
     * 获取 ApiKeyModel，无效的 ApiKey 会返回 null
     */
    public static function getApiKey(string $apiKey): ?ApiKeyModel
    {
        return SaApiKeyManager::getSaApiKeyTemplate()->getApiKey($apiKey);
    }

    /**
     * 校验 ApiKey，成功返回 ApiKeyModel，失败则抛出异常
     */
    public static function checkApiKey(string $apiKey): ApiKeyModel
    {
        return SaApiKeyManager::getSaApiKeyTemplate()->checkApiKey($apiKey);
    }

    /**
     * 持久化：ApiKeyModel
     */
    public static function saveApiKey(ApiKeyModel $ak): void
    {
        SaApiKeyManager::getSaApiKeyTemplate()->saveApiKey($ak);
    }

    /**
     * 获取 ApiKey 所代表的 LoginId
     */
    public static function getLoginIdByApiKey(string $apiKey): mixed
    {
        return SaApiKeyManager::getSaApiKeyTemplate()->getLoginIdByApiKey($apiKey);
    }

    /**
     * 删除 ApiKey
     */
    public static function deleteApiKey(string $apiKey): void
    {
        SaApiKeyManager::getSaApiKeyTemplate()->deleteApiKey($apiKey);
    }

    /**
     * 删除指定 loginId 的所有 ApiKey
     */
    public static function deleteApiKeyByLoginId(mixed $loginId): void
    {
        SaApiKeyManager::getSaApiKeyTemplate()->deleteApiKeyByLoginId($loginId);
    }

    // ------- 创建 -------

    /**
     * 创建一个 ApiKeyModel 对象（可指定 loginId）
     */
    public static function createApiKeyModel(mixed $loginId = null): ApiKeyModel
    {
        return SaApiKeyManager::getSaApiKeyTemplate()->createApiKeyModel($loginId);
    }

    // ------------------- Scope 校验 -------------------

    /**
     * 判断：指定 ApiKey 是否具有指定 Scope 列表 (AND 模式，需要全部具备)
     */
    public static function hasApiKeyScope(string $apiKey, array $scopes): bool
    {
        return SaApiKeyManager::getSaApiKeyTemplate()->hasApiKeyScope($apiKey, $scopes);
    }

    /**
     * 校验：指定 ApiKey 是否具有指定 Scope 列表 (AND 模式，需要全部具备)，如果不具备则抛出异常
     */
    public static function checkApiKeyScope(string $apiKey, array $scopes): void
    {
        SaApiKeyManager::getSaApiKeyTemplate()->checkApiKeyScope($apiKey, $scopes);
    }

    /**
     * 判断：指定 ApiKey 是否具有指定 Scope 列表 (OR 模式，具备其一即可)
     */
    public static function hasApiKeyScopeOr(string $apiKey, array $scopes): bool
    {
        return SaApiKeyManager::getSaApiKeyTemplate()->hasApiKeyScopeOr($apiKey, $scopes);
    }

    /**
     * 校验：指定 ApiKey 是否具有指定 Scope 列表 (OR 模式，具备其一即可)，如果不具备则抛出异常
     */
    public static function checkApiKeyScopeOr(string $apiKey, array $scopes): void
    {
        SaApiKeyManager::getSaApiKeyTemplate()->checkApiKeyScopeOr($apiKey, $scopes);
    }

    /**
     * 判断：指定 ApiKey 是否属于指定 LoginId
     */
    public static function isApiKeyLoginId(string $apiKey, mixed $loginId): bool
    {
        return SaApiKeyManager::getSaApiKeyTemplate()->isApiKeyLoginId($apiKey, $loginId);
    }

    /**
     * 校验：指定 ApiKey 是否属于指定 LoginId，如果不是则抛出异常
     */
    public static function checkApiKeyLoginId(string $apiKey, mixed $loginId): void
    {
        SaApiKeyManager::getSaApiKeyTemplate()->checkApiKeyLoginId($apiKey, $loginId);
    }

    // ------------------- 请求查询 -------------------

    /**
     * 数据读取：从请求对象中读取 ApiKey，获取不到返回 null
     */
    public static function readApiKeyValue(SaRequest $request): ?string
    {
        return SaApiKeyManager::getSaApiKeyTemplate()->readApiKeyValue($request);
    }

    /**
     * 数据读取：从请求对象中读取 ApiKey，并查询到 ApiKeyModel 信息
     */
    public static function currentApiKey(): ApiKeyModel
    {
        return SaApiKeyManager::getSaApiKeyTemplate()->currentApiKey();
    }

    // ------------------- 索引操作 -------------------

    /**
     * 调整指定 SaSession 的 TTL 值，以保证最小化内存占用
     */
    public static function adjustIndex(mixed $loginId, ?SaSession $session): void
    {
        SaApiKeyManager::getSaApiKeyTemplate()->adjustIndex($loginId, $session);
    }

    /**
     * 获取指定 loginId 的 ApiKey 列表记录
     *
     * @return ApiKeyModel[]
     */
    public static function getApiKeyList(mixed $loginId): array
    {
        return SaApiKeyManager::getSaApiKeyTemplate()->getApiKeyList($loginId);
    }
}
