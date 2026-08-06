<?php

namespace SaToken\Config;

/**
 * Sa-Token 配置工厂（内部）
 *
 * <p> 用于创建默认的 SaTokenConfig 对象（可读取外部配置文件覆盖默认值） </p>
 *
 * @author click33
 * @since 1.10.0
 */
class SaTokenConfigFactory
{
    private function __construct()
    {
    }

    /**
     * 外部配置文件路径
     */
    public static string $configPath = 'satoken.php';

    /**
     * 创建配置对象
     */
    public static function createConfig(): SaTokenConfig
    {
        return self::createConfigFromPath(static::$configPath);
    }

    /**
     * 从指定路径读取配置文件并创建配置对象
     */
    public static function createConfigFromPath(string $path): SaTokenConfig
    {
        // 优先读取项目根目录下的配置文件（如 satoken.php）
        $configArray = null;
        $candidatePaths = [
            $path,
            getcwd() . DIRECTORY_SEPARATOR . $path,
        ];
        foreach ($candidatePaths as $candidatePath) {
            if (is_file($candidatePath)) {
                $configArray = require $candidatePath;
                break;
            }
        }
        return SaTokenConfig::create(is_array($configArray) ? $configArray : null);
    }
}
