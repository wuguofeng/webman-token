<?php

namespace SaToken\Context\Mock;

use SaToken\Context\Model\SaCookie;
use SaToken\Context\Model\SaResponse;

/**
 * 响应对象 Mock 实现（测试、非 Web 环境下使用）
 *
 * @author click33
 * @since 1.10.0
 */
class SaResponseForMock implements SaResponse
{
    public mixed $source;
    public array $headerMap = [];
    public array $cookieMap = [];
    public int $status = 200;

    public function getSource(): mixed
    {
        return $this->source;
    }

    public function setSource(mixed $source): static
    {
        $this->source = $source;
        return $this;
    }

    public function deleteCookie(string $name, ?string $path = null, ?string $domain = null): void
    {
        $this->addCookie($name, null, $path, $domain, 0);
    }

    public function addCookie(string $name, ?string $value, ?string $path = null, ?string $domain = null, int $timeout = -1): void
    {
        $cookie = new SaCookie($name, $value);
        $cookie->setPath($path)->setDomain($domain)->setMaxAge($timeout);
        $this->addCookieObject($cookie);
    }

    public function addCookieObject(SaCookie $cookie): void
    {
        $this->cookieMap[$cookie->getName()] = $cookie;
    }

    public function getCookieMap(): array
    {
        return $this->cookieMap;
    }

    public function setStatus(int $sc): static
    {
        $this->status = $sc;
        return $this;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function setHeader(string $name, string $value): static
    {
        $this->headerMap[$name] = $value;
        return $this;
    }

    public function addHeader(string $name, string $value): static
    {
        $this->headerMap[$name] = $value;
        return $this;
    }

    public function getHeaderMap(): array
    {
        return $this->headerMap;
    }

    public function setServer(string $value): static
    {
        return $this->setHeader('Server', $value);
    }

    public function redirect(string $url): mixed
    {
        $this->setStatus(302);
        $this->setHeader('Location', $url);
        return null;
    }
}
