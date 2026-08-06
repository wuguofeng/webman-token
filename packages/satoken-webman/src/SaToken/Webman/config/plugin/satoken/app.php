<?php

/**
 * Sa-Token webman 插件配置。
 *
 * 安装后请将本文件复制/覆盖到应用根目录 config/plugin/satoken/app.php，
 * 并在其中完成业务定制（对应 Sa-Token 的核心配置项，字段名与
 * SaToken\Config\SaTokenConfig 的属性一致）。
 *
 * 应用内读取：config('plugin.satoken.app')
 * 由 SaToken\Webman\Middleware\SaTokenMiddleware 自动读取并初始化。
 */
return [
    // 是否启用插件（false 时中间件仍然注册，但不做任何鉴权动作）
    'enable' => true,

    // ---- Sa-Token 核心配置（SaToken\Config\SaTokenConfig）----

    'config' => [
        // token 名称（同时也是 cookie 名称、数据持久化时使用的 key 前缀）
        'tokenName' => 'satoken',

        // token 有效期（单位：秒），默认 30 天，-1 代表永不过期
        'timeout' => 2592000,

        // 是否允许同一账号并发登录（true=允许一起登录，false=新登录挤掉旧登录）
        'isConcurrent' => true,

        // 同一账号同终端登录时，是否复用原有 token
        'isShare' => false,

        // 是否尝试从请求体 / header / cookie 读取 token
        'isReadBody' => true,
        'isReadHeader' => true,
        'isReadCookie' => true,

        // 是否在登录后写入 cookie
        'isLastingCookie' => true,

        // 是否在登录后将 token 写入响应头
        'isWriteHeader' => false,

        // token 风格（uuid、simple-uuid、random-32、random-64、random-128、tik）
        'tokenStyle' => 'uuid',
    ],

    // ---- 持久层（SaTokenDao）----
    // 可选值：
    //   'default'                    内存实现（默认，单进程有效）
    //   'redis'                      SaTokenDaoForRedis（webman/redis 默认连接）
    //   SaTokenDao 实例 / 工厂闭包    自定义实现，例如 fn() => new SaTokenDaoForRedis('cache', 'app:')
    'dao' => 'default',

    // ---- 权限数据源（StpInterface）----
    // 可选值：StpInterface 实例 或 工厂闭包，例如 fn() => new \app\application\SaTokenStpInterface()
    'stp' => null,

    // ---- 路由拦截（SaRouter）----
    // 每个请求进入时执行的回调（null=不启用全局拦截）。
    // 例：function () {
    //     SaRouter::match('/**')
    //         ->notMatch(['/login', '/satoken/**'])
    //         ->check(fn() => StpUtil::checkLogin());
    // }
    'auth' => null,

    // ---- 注解鉴权 ----
    // 是否对控制器类/方法的 PHP Attributes 注解进行校验（SaCheckLogin / SaCheckPermission 等）
    'annotation' => true,

    // ---- 跨域（CORS）----
    // false=关闭；true=使用默认策略；数组可自定义 origin / allowHeaders / allowMethods / maxAge
    'cors' => false,

    // ---- 路由匹配器 ----
    // null=使用内置 Ant 风格匹配器；自定义可传 callable(string $pattern, string $path): bool
    'routeMatcher' => null,
];
