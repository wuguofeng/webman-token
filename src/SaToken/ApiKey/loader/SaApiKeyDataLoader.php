<?php

namespace SaToken\ApiKey\Loader;

use SaToken\ApiKey\Model\ApiKeyModel;
use SaToken\ApiKey\SaApiKeyManager;

/**
 * ApiKey 数据加载器
 *
 * <p> 继承并实现 {@see getApiKeyModelFromDatabase} 方法即可从数据库等外部存储加载 ApiKey 数据，
 * 无需为数据做缓存处理，框架内部已包含缓存逻辑 </p>
 *
 * @author click33
 * @since 1.42.0
 */
abstract class SaApiKeyDataLoader
{
    /**
     * 获取：框架是否保存索引信息
     */
    public function getIsRecordIndex(): bool
    {
        return (bool) SaApiKeyManager::getConfig()->getIsRecordIndex();
    }

    /**
     * 根据 apiKey 从数据库获取 ApiKeyModel 信息
     *
     * @return ?ApiKeyModel
     */
    public function getApiKeyModelFromDatabase(string $namespace, string $apiKey): ?ApiKeyModel
    {
        return null;
    }
}
