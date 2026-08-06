<?php

namespace SaToken\Context\Model;

/**
 * 请求对象抽象接口
 *
 * <p> 为兼容不同框架（webman、laravel、thinkphp 等），Sa-Token 将请求对象抽象为此接口 </p>
 *
 * @author click33
 * @since 1.10.0
 */
interface SaRequest
{
    /**
     * 获取底层源对象
     */
    public function getSource(): mixed;

    /**
     * 获取请求参数
     */
    public function getParam(string $name): ?string;

    /**
     * 获取请求参数（带默认值）
     */
    public function getParamOrDefault(string $name, string $defaultValue = ''): ?string;

    /**
     * 判断请求参数是否为指定值
     */
    public function isParam(string $name, string $value): bool;

    /**
     * 是否存在指定的请求参数
     */
    public function hasParam(string $name): bool;

    /**
     * 获取请求参数（必须存在，否则抛出异常）
     */
    public function getParamNotNull(string $name): string;

    /**
     * 获取所有请求参数的名称
     */
    public function getParamNames(): array;

    /**
     * 获取所有请求参数（Map）
     */
    public function getParamMap(): array;

    /**
     * 获取请求头
     */
    public function getHeader(string $name): ?string;

    /**
     * 获取请求头（带默认值）
     */
    public function getHeaderOrDefault(string $name, string $defaultValue = ''): ?string;

    /**
     * 获取 Cookie 值
     */
    public function getCookieValue(string $name): ?string;

    /**
     * 获取第一个 Cookie 值
     */
    public function getCookieFirstValue(string $name): ?string;

    /**
     * 获取最后一个 Cookie 值
     */
    public function getCookieLastValue(string $name): ?string;

    /**
     * 获取请求路径
     */
    public function getRequestPath(): string;

    /**
     * 判断请求路径是否为指定路径
     */
    public function isPath(string $path): bool;

    /**
     * 获取请求完整地址
     */
    public function getUrl(): string;

    /**
     * 获取请求方法（GET、POST 等）
     */
    public function getMethod(): string;

    /**
     * 判断请求方法是否为指定方法
     */
    public function isMethod(string $method): bool;

    /**
     * 获取主机地址
     */
    public function getHost(): string;

    /**
     * 判断是否为 AJAX 请求
     */
    public function isAjax(): bool;

    /**
     * 请求转发
     */
    public function forward(string $path): mixed;
}
