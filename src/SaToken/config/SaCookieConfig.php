<?php

namespace SaToken\Config;

/**
 * Cookie 配置类
 *
 * <p> Cookie 功能为浏览器通用标准，建议大家自行搜索文章了解各个属性的功能含义，此处源码仅做简单解释。 </p>
 *
 * @author click33
 * @since 1.19.0
 */
class SaCookieConfig
{
    /**
     * 作用域
     * <p> 写入 Cookie 时显式指定的作用域, 常用于单点登录二级域名共享 Cookie 的场景。 </p>
     * <p> 一般情况下你不需要设置此值，因为浏览器默认会把 Cookie 写到当前域名下。 </p>
     */
    public ?string $domain = null;

    /**
     * 路径 （一般只有当你在一个域名下部署多个项目时才会用到此值。）
     */
    public ?string $path = null;

    /**
     * 是否只在 https 协议下有效
     */
    public bool $secure = false;

    /**
     * 是否禁止 js 操作 Cookie
     */
    public bool $httpOnly = false;

    /**
     * 第三方限制级别（Strict=完全禁止，Lax=部分允许，None=不限制）
     */
    public ?string $sameSite = null;

    /**
     * 额外扩展属性
     */
    public array $extraAttrs = [];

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

    /**
     * 设置额外扩展属性
     */
    public function setExtraAttr(string $key, string $value): static
    {
        $this->extraAttrs[$key] = $value;
        return $this;
    }

    /**
     * 从数组构建（用于从配置文件中读取）
     */
    public static function create(?array $config = null): static
    {
        $cookieConfig = new static();
        if ($config) {
            if (isset($config['domain'])) {
                $cookieConfig->setDomain($config['domain']);
            }
            if (isset($config['path'])) {
                $cookieConfig->setPath($config['path']);
            }
            if (isset($config['secure'])) {
                $cookieConfig->setSecure((bool)$config['secure']);
            }
            if (isset($config['httpOnly'])) {
                $cookieConfig->setHttpOnly((bool)$config['httpOnly']);
            }
            if (isset($config['sameSite'])) {
                $cookieConfig->setSameSite($config['sameSite']);
            }
            if (isset($config['extraAttrs']) && is_array($config['extraAttrs'])) {
                $cookieConfig->setExtraAttrs($config['extraAttrs']);
            }
        }
        return $cookieConfig;
    }
}
