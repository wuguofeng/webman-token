<?php

namespace SaToken\Context\Mock;

use SaToken\Context\Model\SaRequest;
use SaToken\Error\SaErrorCode;
use SaToken\Exception\SaTokenException;

/**
 * 请求对象 Mock 实现（测试、非 Web 环境下使用）
 *
 * @author click33
 * @since 1.10.0
 */
class SaRequestForMock implements SaRequest
{
    public mixed $source;
    public array $paramMap = [];
    public array $headerMap = [];
    public array $cookieMap = [];
    public string $requestPath = '/';
    public string $method = 'GET';
    public string $host = '';
    public string $url = '';

    public function getSource(): mixed
    {
        return $this->source;
    }

    public function setSource(mixed $source): static
    {
        $this->source = $source;
        return $this;
    }

    public function getParam(string $name): ?string
    {
        return $this->paramMap[$name] ?? null;
    }

    public function getParamOrDefault(string $name, string $defaultValue = ''): ?string
    {
        $value = $this->getParam($name);
        if ($value === null || $value === '') {
            return $defaultValue;
        }
        return $value;
    }

    public function isParam(string $name, string $value): bool
    {
        $paramValue = $this->getParam($name);
        return $paramValue !== null && $paramValue !== '' && $paramValue === $value;
    }

    public function hasParam(string $name): bool
    {
        $paramValue = $this->getParam($name);
        return $paramValue !== null && $paramValue !== '';
    }

    public function getParamNotNull(string $name): string
    {
        $paramValue = $this->getParam($name);
        if ($paramValue === null || $paramValue === '') {
            throw new SaTokenException('缺少参数：' . $name, SaErrorCode::CODE_12001);
        }
        return $paramValue;
    }

    public function getParamNames(): array
    {
        return array_keys($this->paramMap);
    }

    public function getParamMap(): array
    {
        return $this->paramMap;
    }

    public function setParamMap(array $paramMap): static
    {
        $this->paramMap = $paramMap;
        return $this;
    }

    public function getHeader(string $name): ?string
    {
        return $this->headerMap[$name] ?? null;
    }

    public function getHeaderOrDefault(string $name, string $defaultValue = ''): ?string
    {
        $value = $this->getHeader($name);
        if ($value === null || $value === '') {
            return $defaultValue;
        }
        return $value;
    }

    public function setHeaderMap(array $headerMap): static
    {
        $this->headerMap = $headerMap;
        return $this;
    }

    public function getCookieValue(string $name): ?string
    {
        return $this->cookieMap[$name] ?? null;
    }

    public function getCookieFirstValue(string $name): ?string
    {
        return $this->getCookieValue($name);
    }

    public function getCookieLastValue(string $name): ?string
    {
        return $this->getCookieValue($name);
    }

    public function setCookieMap(array $cookieMap): static
    {
        $this->cookieMap = $cookieMap;
        return $this;
    }

    public function getRequestPath(): string
    {
        return $this->requestPath;
    }

    public function setRequestPath(string $requestPath): static
    {
        $this->requestPath = $requestPath;
        return $this;
    }

    public function isPath(string $path): bool
    {
        return $this->getRequestPath() === $path;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = $url;
        return $this;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function setMethod(string $method): static
    {
        $this->method = $method;
        return $this;
    }

    public function isMethod(string $method): bool
    {
        return strtoupper($this->getMethod()) === strtoupper($method);
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function setHost(string $host): static
    {
        $this->host = $host;
        return $this;
    }

    public function isAjax(): bool
    {
        $header = $this->getHeader('X-Requested-With');
        return strcasecmp((string)$header, 'XMLHttpRequest') === 0 || $this->isParam('_ajax', 'true');
    }

    public function forward(string $path): mixed
    {
        $this->requestPath = $path;
        return null;
    }
}
