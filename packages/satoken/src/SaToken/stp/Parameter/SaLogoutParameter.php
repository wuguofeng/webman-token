<?php

namespace SaToken\Stp\Parameter;

use SaToken\Config\SaTokenConfig;
use SaToken\SaManager;
use SaToken\Stp\Enums\SaLogoutMode;
use SaToken\Stp\Enums\SaLogoutRange;

/**
 * 注销参数
 *
 * <p> 在调用 StpLogic.logout 时，可通过此类调整本次注销的各项参数（不指定时使用默认值） </p>
 *
 * @author click33
 * @since 1.42.0
 */
class SaLogoutParameter
{
    // --------- 单独参数

    public ?string $deviceType = null;
    public ?string $deviceId = null;
    public SaLogoutMode $mode = SaLogoutMode::LOGOUT;

    // --------- 覆盖性参数

    public ?SaLogoutRange $range = null;
    public ?bool $isKeepFreezeOps = null;
    public ?bool $isKeepTokenSession = null;

    public function __construct(?SaTokenConfig $config = null)
    {
        $this->setDefaultValues($config ?? SaManager::getConfig());
    }

    public function setDefaultValues(SaTokenConfig $config): static
    {
        $this->range = $config->getLogoutRange();
        $this->isKeepFreezeOps = $config->getIsLogoutKeepFreezeOps();
        $this->isKeepTokenSession = $config->getIsLogoutKeepTokenSession();
        return $this;
    }

    public static function create(): static
    {
        return new static(SaManager::getConfig());
    }

    // ---------------- get/set ----------------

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

    public function getMode(): SaLogoutMode
    {
        return $this->mode;
    }

    public function setMode(SaLogoutMode $mode): static
    {
        $this->mode = $mode;
        return $this;
    }

    public function getRange(): ?SaLogoutRange
    {
        return $this->range;
    }

    public function setRange(?SaLogoutRange $range): static
    {
        $this->range = $range;
        return $this;
    }

    public function getIsKeepFreezeOps(): ?bool
    {
        return $this->isKeepFreezeOps;
    }

    public function setIsKeepFreezeOps(?bool $isKeepFreezeOps): static
    {
        $this->isKeepFreezeOps = $isKeepFreezeOps;
        return $this;
    }

    public function getIsKeepTokenSession(): ?bool
    {
        return $this->isKeepTokenSession;
    }

    public function setIsKeepTokenSession(?bool $isKeepTokenSession): static
    {
        $this->isKeepTokenSession = $isKeepTokenSession;
        return $this;
    }

    public function __toString(): string
    {
        return 'SaLogoutParameter ['
            . 'deviceType=' . $this->deviceType
            . ', deviceId=' . $this->deviceId
            . ', isKeepTokenSession=' . ($this->isKeepTokenSession ? 'true' : 'false')
            . ', isKeepFreezeOps=' . ($this->isKeepFreezeOps ? 'true' : 'false')
            . ', mode=' . $this->mode->value
            . ', range=' . ($this->range?->value ?? 'null')
            . ']';
    }
}
