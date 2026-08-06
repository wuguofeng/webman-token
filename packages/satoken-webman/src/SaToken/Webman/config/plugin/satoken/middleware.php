<?php

/**
 * Sa-Token webman 插件全局中间件。
 *
 * 注册 SaTokenMiddleware 为全局中间件（'@' 键），为所有请求提供：
 *   上下文初始化（SaTokenContextForWebman）
 *   路由拦截（SaRouter，读取 config('plugin.satoken.app')['auth']）
 *   注解鉴权（读取 config('plugin.satoken.app')['annotation']）
 *   跨域 CORS（读取 config('plugin.satoken.app')['cors']）
 *
 * 中间件实例由 webman 容器单例创建，无构造参数，行为完全由插件配置驱动。
 * 如需完全关闭鉴权，可在 config('plugin.satoken.app') 中设置 'enable' => false。
 */

use SaToken\Webman\Middleware\SaTokenMiddleware;

return [
    '@' => [SaTokenMiddleware::class],
];
