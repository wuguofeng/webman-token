<?php

namespace SaToken\Webman\Model;

use SaToken\Context\Model\SaCookie;
use SaToken\Context\Model\SaResponse;
use Webman\Http\Response;

/**
 * 响应对象 webman 实现
 *
 * <p> workerman 的 Response 为可变对象，webman 业务处理器会返回全新的 Response 实例，
 * 因此本实现先将 cookie / header / status 等改动记录到内部，
 * 在中间件末尾通过 {@see self::finish()} 一次性应用到最终响应上 </p>
 *
 * @author click33
 * @since 1.10.0
 */
class SaResponseForWebman implements SaResponse
{
    public mixed $source;

    /**
     * @var array<string, string>
     */
    protected array $headerMap = [];

    /**
     * @var array<int, SaCookie>
     */
    protected array $cookieList = [];

    protected ?int $status = null;

    public function __construct(mixed $source = null)
    {
        $this->source = $source;
    }

    public function getSource(): mixed
    {
        return $this->source;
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
        $this->cookieList[] = $cookie;
    }

    public function getCookieList(): array
    {
        return $this->cookieList;
    }

    public function setStatus(int $sc): static
    {
        $this->status = $sc;
        return $this;
    }

    public function getStatus(): ?int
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
        $this->status = 302;
        $this->setHeader('Location', $url);
        return null;
    }

    /**
     * 将累积的改动应用到 webman 响应上，返回最终响应
     */
    public function finish(?Response $response = null): Response
    {
        $response ??= new Response();
        foreach ($this->headerMap as $name => $value) {
            $response->withHeader($name, $value);
        }
        foreach ($this->cookieList as $cookie) {
            $response->cookie(
                $cookie->getName(),
                (string)$cookie->getValue(),
                $cookie->getMaxAge() >= 0 ? $cookie->getMaxAge() : null,
                (string)$cookie->getPath() ?: '',
                (string)$cookie->getDomain() ?: '',
                $cookie->getSecure(),
                $cookie->getHttpOnly(),
                (string)$cookie->getSameSite() ?: '',
            );
        }
        if ($this->status !== null) {
            $response->withStatus($this->status);
        }
        return $response;
    }
}
