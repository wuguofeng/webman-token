<?php

namespace SaToken\ApiKey\Config;

/**
 * Sa-Token API Key 相关配置
 *
 * @author click33
 * @since 1.42.0
 */
class SaApiKeyConfig
{
    /**
     * API Key 前缀
     */
    public string $prefix = 'AK-';

    /**
     * API Key 有效期，-1=永久有效，默认30天 （修改此配置项不会影响到已创建的 API Key）
     */
    public int $timeout = 2592000;

    /**
     * 框架是否记录索引信息
     */
    public ?bool $isRecordIndex = true;

    public function getPrefix(): string
    {
        return $this->prefix;
    }

    public function setPrefix(string $prefix): static
    {
        $this->prefix = $prefix;
        return $this;
    }

    public function getTimeout(): int
    {
        return $this->timeout;
    }

    public function setTimeout(int $timeout): static
    {
        $this->timeout = $timeout;
        return $this;
    }

    public function getIsRecordIndex(): ?bool
    {
        return $this->isRecordIndex;
    }

    public function setIsRecordIndex(?bool $isRecordIndex): static
    {
        $this->isRecordIndex = $isRecordIndex;
        return $this;
    }
}
