<?php

namespace SaToken\Session;

/**
 * 登录终端信息
 *
 * <p> 记录一次登录会话（token）的终端信息：设备类型、设备 id、扩展数据等 </p>
 *
 * @author click33
 * @since 1.33.0
 */
class SaTerminalInfo
{
    public int $index = 0;
    public ?string $tokenValue = null;
    public ?string $deviceType = null;
    public ?string $deviceId = null;
    public array $extraData = [];
    public int $createTime;

    public function __construct(int $index = 0, ?string $tokenValue = null, ?string $deviceType = null, ?array $extraData = null)
    {
        $this->index = $index;
        $this->tokenValue = $tokenValue;
        $this->deviceType = $deviceType;
        if ($extraData !== null) {
            $this->extraData = $extraData;
        }
        $this->createTime = (int)(microtime(true) * 1000);
    }

    /**
     * 写入扩展数据
     */
    public function setExtra(string $key, mixed $value): static
    {
        $this->extraData[$key] = $value;
        return $this;
    }

    /**
     * 获取扩展数据
     */
    public function getExtra(string $key): mixed
    {
        return $this->extraData[$key] ?? null;
    }

    /**
     * 判断是否包含扩展数据
     */
    public function haveExtraData(): bool
    {
        return !empty($this->extraData);
    }

    public function getIndex(): int
    {
        return $this->index;
    }

    public function setIndex(int $index): static
    {
        $this->index = $index;
        return $this;
    }

    public function getTokenValue(): ?string
    {
        return $this->tokenValue;
    }

    public function setTokenValue(?string $tokenValue): static
    {
        $this->tokenValue = $tokenValue;
        return $this;
    }

    public function getDeviceType(): ?string
    {
        return $this->deviceType;
    }

    public function setDeviceType(?string $deviceType): static
    {
        $this->deviceType = $deviceType;
        return $this;
    }

    public function getDeviceId(): ?string
    {
        return $this->deviceId;
    }

    public function setDeviceId(?string $deviceId): static
    {
        $this->deviceId = $deviceId;
        return $this;
    }

    public function getExtraData(): array
    {
        return $this->extraData;
    }

    public function setExtraData(array $extraData): static
    {
        $this->extraData = $extraData;
        return $this;
    }

    public function getCreateTime(): int
    {
        return $this->createTime;
    }

    public function setCreateTime(int $createTime): static
    {
        $this->createTime = $createTime;
        return $this;
    }

    public function __toString(): string
    {
        return 'SaTerminalInfo [' .
            'index=' . $this->index .
            ", tokenValue='" . $this->tokenValue .
            ", deviceType='" . $this->deviceType .
            ", deviceId='" . $this->deviceId .
            ', extraData=' . json_encode($this->extraData, JSON_UNESCAPED_UNICODE) .
            ', createTime=' . $this->createTime .
            ']';
    }
}
