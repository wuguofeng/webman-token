<?php

namespace SaToken\Webman\Model;

use SaToken\Context\Model\SaRequest;
use SaToken\Error\SaErrorCode;
use SaToken\Exception\SaTokenException;
use Webman\Http\Request;

/**
 * 请求对象 webman 实现
 *
 * <p> 基于 Webman\Http\Request 封装，兼容 GET / POST / JSON 请求体参数读取 </p>
 *
 * @author click33
 * @since 1.10.0
 */
class SaRequestForWebman implements SaRequest
{
    public Request $source;

    public function __construct(Request $source)
    {
        $this->source = $source;
    }

    public function getSource(): mixed
    {
        return $this->source;
    }

    protected function stringify(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_array($value)) {
            return null;
        }
        return (string)$value;
    }

    public function getParam(string $name): ?string
    {
        $value = $this->source->get($name, $this->source->post($name, null));
        if ($value !== null && $value !== '') {
            return $this->stringify($value);
        }
        $body = $this->getJsonBody();
        if (is_array($body) && array_key_exists($name, $body)) {
            return $this->stringify($body[$name]);
        }
        return null;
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
        return array_keys($this->getParamMap());
    }

    public function getParamMap(): array
    {
        $params = array_merge(
            $this->source->get() ?: [],
            $this->source->post() ?: [],
        );
        $body = $this->getJsonBody();
        if (is_array($body)) {
            $params = array_merge($params, $body);
        }
        return $params;
    }

    protected function getJsonBody(): mixed
    {
        static $cache = null;
        if ($cache === null) {
            $contentType = strtolower((string)$this->source->header('content-type'));
            $cache = false;
            if (str_contains($contentType, 'application/json')) {
                $cache = json_decode($this->source->rawBody(), true) ?: [];
            }
        }
        return $cache;
    }

    public function getHeader(string $name): ?string
    {
        return $this->stringify($this->source->header($name));
    }

    public function getHeaderOrDefault(string $name, string $defaultValue = ''): ?string
    {
        $value = $this->getHeader($name);
        if ($value === null || $value === '') {
            return $defaultValue;
        }
        return $value;
    }

    public function getCookieValue(string $name): ?string
    {
        return $this->stringify($this->source->cookie($name));
    }

    public function getCookieFirstValue(string $name): ?string
    {
        return $this->getCookieValue($name);
    }

    public function getCookieLastValue(string $name): ?string
    {
        return $this->getCookieValue($name);
    }

    public function getRequestPath(): string
    {
        return $this->source->path();
    }

    public function isPath(string $path): bool
    {
        return $this->getRequestPath() === $path;
    }

    public function getUrl(): string
    {
        return $this->source->fullUrl();
    }

    public function getMethod(): string
    {
        return $this->source->method();
    }

    public function isMethod(string $method): bool
    {
        return strtoupper($this->getMethod()) === strtoupper($method);
    }

    public function getHost(): string
    {
        return (string)$this->source->host();
    }

    public function isAjax(): bool
    {
        return $this->source->isAjax();
    }

    public function forward(string $path): mixed
    {
        return null;
    }
}
