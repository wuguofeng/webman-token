<?php

namespace SaToken\ApiKey;

use SaToken\ApiKey\Annotation\Handler\SaCheckApiKeyHandler;
use SaToken\ApiKey\Config\SaApiKeyConfig;
use SaToken\ApiKey\Loader\SaApiKeyDataLoader;
use SaToken\ApiKey\Loader\SaApiKeyDataLoaderDefaultImpl;
use SaToken\ApiKey\Template\SaApiKeyTemplate;
use SaToken\Listener\SaTokenEventCenter;
use SaToken\Strategy\SaAnnotationStrategy;

/**
 * 管理 Sa-Token API Key 所有全局组件
 *
 * @author click33
 * @since 1.43.0
 */
class SaApiKeyManager
{
    /**
     * API Key 配置 Bean
     */
    private static ?SaApiKeyConfig $config = null;

    /**
     * ApiKey 数据加载器
     */
    private static ?SaApiKeyDataLoader $apiKeyDataLoader = null;

    /**
     * ApiKey 操作类
     */
    private static ?SaApiKeyTemplate $apiKeyTemplate = null;

    // ------------------- 配置 -------------------

    public static function getConfig(): SaApiKeyConfig
    {
        return static::$config ??= new SaApiKeyConfig();
    }

    public static function setConfig(?SaApiKeyConfig $config): void
    {
        static::$config = $config;
    }

    // ------------------- 数据加载器 -------------------

    public static function setSaApiKeyDataLoader(?SaApiKeyDataLoader $apiKeyDataLoader): void
    {
        static::$apiKeyDataLoader = $apiKeyDataLoader;
        SaTokenEventCenter::doRegisterComponent('SaApiKeyDataLoader', $apiKeyDataLoader);
    }

    public static function getSaApiKeyDataLoader(): SaApiKeyDataLoader
    {
        return static::$apiKeyDataLoader ??= new SaApiKeyDataLoaderDefaultImpl();
    }

    // ------------------- 操作类 -------------------

    public static function setSaApiKeyTemplate(?SaApiKeyTemplate $apiKeyTemplate): void
    {
        static::$apiKeyTemplate = $apiKeyTemplate;
        SaTokenEventCenter::doRegisterComponent('SaApiKeyTemplate', $apiKeyTemplate);
    }

    public static function getSaApiKeyTemplate(): SaApiKeyTemplate
    {
        return static::$apiKeyTemplate ??= new SaApiKeyTemplate();
    }

    // ------------------- 安装 -------------------

    /**
     * 安装 API Key 组件：注册 {@see SaCheckApiKey} 注解处理器
     *
     * <p> 幂等：可重复调用 </p>
     */
    public static function install(): void
    {
        SaAnnotationStrategy::instance()->registerAnnotationHandler(new SaCheckApiKeyHandler());
    }
}
