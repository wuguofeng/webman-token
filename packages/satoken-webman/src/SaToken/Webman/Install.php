<?php

namespace SaToken\Webman;

/**
 * webman plugin installer（satoken/webman）
 *
 * <p> 在 webman 项目中通过 composer 安装本包时，自动把插件配置
 * config/plugin/satoken/* 复制到应用根目录，卸载时自动移除 </p>
 *
 * @author click33
 */
class Install
{
    const WEBMAN_PLUGIN = true;

    /**
     * @var array source => dest（相对 src/SaToken/Webman 目录与项目根目录）
     */
    protected static array $pathRelation = [
        'config/plugin/satoken' => 'config/plugin/satoken',
    ];

    /**
     * Install.
     */
    public static function install(): void
    {
        static::installByRelation();
    }

    /**
     * Uninstall.
     */
    public static function uninstall(): void
    {
        static::uninstallByRelation();
    }

    public static function installByRelation(): void
    {
        foreach (static::$pathRelation as $source => $dest) {
            if ($pos = strrpos($dest, '/')) {
                $parentDir = base_path() . '/' . substr($dest, 0, $pos);
                if (!is_dir($parentDir)) {
                    mkdir($parentDir, 0777, true);
                }
            }
            copy_dir(__DIR__ . "/$source", base_path() . "/$dest");
        }
    }

    public static function uninstallByRelation(): void
    {
        foreach (static::$pathRelation as $source => $dest) {
            $path = base_path() . "/$dest";
            if (!is_dir($path) && !is_file($path)) {
                continue;
            }
            remove_dir($path);
        }
    }
}
