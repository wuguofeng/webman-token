<?php

namespace SaToken\Context\Model;

use SaToken\Error\SaErrorCode;
use SaToken\Exception\SaTokenException;
use SaToken\Util\SaFoxUtil;

/**
 * Cookie 值对象
 *
 * @author click33
 * @since 1.19.0
 */
class SaCookie
{
    public const string HEADER_NAME = 'Set-Cookie';

    private string $name;
    private ?string $value;
    private int $maxAge = -1;
    private ?string $domain;
    private ?string $path;
    private bool $secure = false;
    private bool $httpOnly = false;
    private ?string $sameSite = null;
    private array $extraAttrs = [];

    public function __construct(string $name = '', ?string $value = null)
    {
        $this->name = $name;
        $this->value = $value;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    public function setValue(?string $value): static
    {
        $this->value = $value;
        return $this;
    }

    public function getMaxAge(): int
    {
        return $this->maxAge;
    }

    public function setMaxAge(int $maxAge): static
    {
        $this->maxAge = $maxAge;
        return $this;
    }

    public function getDomain(): ?string
    {
        return $this->domain;
    }

    public function setDomain(?string $domain): static
    {
        $this->domain = $domain;
        return $this;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    public function setPath(?string $path): static
    {
        $this->path = $path;
        return $this;
    }

    public function getSecure(): bool
    {
        return $this->secure;
    }

    public function setSecure(bool $secure): static
    {
        $this->secure = $secure;
        return $this;
    }

    public function getHttpOnly(): bool
    {
        return $this->httpOnly;
    }

    public function setHttpOnly(bool $httpOnly): static
    {
        $this->httpOnly = $httpOnly;
        return $this;
    }

    public function getSameSite(): ?string
    {
        return $this->sameSite;
    }

    public function setSameSite(?string $sameSite): static
    {
        $this->sameSite = $sameSite;
        return $this;
    }

    public function getExtraAttrs(): array
    {
        return $this->extraAttrs;
    }

    public function setExtraAttrs(array $extraAttrs): static
    {
        $this->extraAttrs = $extraAttrs;
        return $this;
    }

    public function addExtraAttr(string $name, ?string $value = null): static
    {
        $this->extraAttrs[$name] = $value;
        return $this;
    }

    public function removeExtraAttr(string $name): static
    {
        unset($this->extraAttrs[$name]);
        return $this;
    }

    public function builder(): void
    {
        if ($this->path === null) {
            $this->path = '/';
        }
    }

    /**
     * 转为 Set-Cookie 头的 value 值
     *
     * 例：name=value; Max-Age=100000; Expires=...; Domain=localhost; Path=/; Secure; HttpOnly; SameSite=Lax
     */
    public function toHeaderValue(): string
    {
        $this->builder();
        if (SaFoxUtil::isEmpty($this->name)) {
            throw new SaTokenException('name不能为空', SaErrorCode::CODE_12002);
        }
        if ($this->value !== null && str_contains($this->value, ';')) {
            throw new SaTokenException('无效Value：' . $this->value, SaErrorCode::CODE_12003);
        }
        $sb = $this->name . '=' . $this->value;
        if ($this->maxAge >= 0) {
            $sb .= '; Max-Age=' . $this->maxAge;
            if ($this->maxAge === 0) {
                $expires = gmdate('D, d M Y H:i:s', 0) . ' GMT';
            } else {
                $expires = gmdate('D, d M Y H:i:s', time() + $this->maxAge) . ' GMT';
            }
            $sb .= '; Expires=' . $expires;
        }
        if (SaFoxUtil::isNotEmpty($this->domain)) {
            $sb .= '; Domain=' . $this->domain;
        }
        if (SaFoxUtil::isNotEmpty($this->path)) {
            $sb .= '; Path=' . $this->path;
        }
        if ($this->secure) {
            $sb .= '; Secure';
        }
        if ($this->httpOnly) {
            $sb .= '; HttpOnly';
        }
        if (SaFoxUtil::isNotEmpty($this->sameSite)) {
            $sb .= '; SameSite=' . $this->sameSite;
        }
        foreach ($this->extraAttrs as $k => $v) {
            if (SaFoxUtil::isEmpty($v)) {
                $sb .= '; ' . $k;
            } else {
                $sb .= '; ' . $k . '=' . $v;
            }
        }
        return $sb;
    }

    public function __toString(): string
    {
        return "SaCookie [name=" . $this->name
            . ", value=" . $this->value
            . ", maxAge=" . $this->maxAge
            . ", domain=" . $this->domain
            . ", path=" . $this->path
            . ", secure=" . var_export($this->secure, true)
            . ", httpOnly=" . var_export($this->httpOnly, true)
            . ", sameSite=" . $this->sameSite
            . ", extraAttrs=" . json_encode($this->extraAttrs, JSON_UNESCAPED_UNICODE)
            . "]";
    }
}
