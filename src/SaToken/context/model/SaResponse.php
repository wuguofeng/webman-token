<?php

namespace SaToken\Context\Model;

/**
 * 响应对象抽象接口
 *
 * @author click33
 * @since 1.10.0
 */
interface SaResponse
{
    public const string ACCESS_CONTROL_EXPOSE_HEADERS = 'Access-Control-Expose-Headers';

    /**
     * 获取底层源对象
     */
    public function getSource(): mixed;

    /**
     * 删除 Cookie
     */
    public function deleteCookie(string $name, ?string $path = null, ?string $domain = null): void;

    /**
     * 添加 Cookie
     */
    public function addCookie(string $name, ?string $value, ?string $path = null, ?string $domain = null, int $timeout = -1): void;

    /**
     * 添加 Cookie（完整参数）
     */
    public function addCookieObject(SaCookie $cookie): void;

    /**
     * 写入状态码
     */
    public function setStatus(int $sc): static;

    /**
     * 写入响应头
     */
    public function setHeader(string $name, string $value): static;

    /**
     * 追加响应头
     */
    public function addHeader(string $name, string $value): static;

    /**
     * 写入 Server 响应头
     */
    public function setServer(string $value): static;

    /**
     * 重定向
     */
    public function redirect(string $url): mixed;
}
