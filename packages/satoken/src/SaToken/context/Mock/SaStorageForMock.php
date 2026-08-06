<?php

namespace SaToken\Context\Mock;

use SaToken\Context\Model\SaStorage;

/**
 * 会话存储 Mock 实现（测试、非 Web 环境下使用）
 *
 * @author click33
 * @since 1.10.0
 */
class SaStorageForMock implements SaStorage
{
    public mixed $source;
    public array $dataMap = [];

    public function getSource(): mixed
    {
        return $this->source;
    }

    public function setSource(mixed $source): static
    {
        $this->source = $source;
        return $this;
    }

    public function get(string $key): mixed
    {
        return $this->dataMap[$key] ?? null;
    }

    public function set(string $key, mixed $value): static
    {
        $this->dataMap[$key] = $value;
        return $this;
    }

    public function setByNull(string $key, mixed $value): static
    {
        if (!$this->has($key)) {
            $this->dataMap[$key] = $value;
        }
        return $this;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->dataMap);
    }

    public function delete(string $key): static
    {
        unset($this->dataMap[$key]);
        return $this;
    }

    public function getDataMap(): array
    {
        return $this->dataMap;
    }
}
