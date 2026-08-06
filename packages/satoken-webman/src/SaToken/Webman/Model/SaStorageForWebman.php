<?php

namespace SaToken\Webman\Model;

use SaToken\Context\Model\SaStorage;
use support\Context;

/**
 * 会话存储 webman 实现
 *
 * <p> 基于 webman 的 support\Context（协程安全），在一次请求生命周期内存取数据 </p>
 *
 * @author click33
 * @since 1.10.0
 */
class SaStorageForWebman implements SaStorage
{
    protected const string PREFIX = 'sa-token-webman.storage.';

    public function getSource(): mixed
    {
        return null;
    }

    public function get(string $key): mixed
    {
        return Context::get(self::PREFIX . $key);
    }

    public function set(string $key, mixed $value): static
    {
        Context::set(self::PREFIX . $key, $value);
        return $this;
    }

    public function setByNull(string $key, mixed $value): static
    {
        if (!$this->has($key)) {
            $this->set($key, $value);
        }
        return $this;
    }

    public function has(string $key): bool
    {
        return Context::has(self::PREFIX . $key) && Context::get(self::PREFIX . $key) !== null;
    }

    public function delete(string $key): static
    {
        Context::set(self::PREFIX . $key, null);
        return $this;
    }
}
