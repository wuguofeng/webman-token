<?php

namespace SaToken\Application;

use SaToken\Util\SaTokenConsts;

/**
 * 账号封禁信息（由权限数据源 StpInterface.isDisabled 返回）
 *
 * @author click33
 * @since 1.39.0
 */
class SaDisableWrapperInfo
{
    public bool $isDisable;
    public int $disableTime;
    public int $disableLevel;

    public function __construct(bool $isDisable, int $disableTime, int $disableLevel)
    {
        $this->isDisable = $isDisable;
        $this->disableTime = $disableTime;
        $this->disableLevel = $disableLevel;
    }

    public static function createDisabled(int $disableTime, int $disableLevel): static
    {
        return new static(true, $disableTime, $disableLevel);
    }

    public static function createNotDisabled(): static
    {
        return new static(false, 0, SaTokenConsts::NOT_DISABLE_LEVEL);
    }

    public static function createNotDisabledByCacheTime(int $cacheTime): static
    {
        return new static(false, $cacheTime, SaTokenConsts::NOT_DISABLE_LEVEL);
    }

    public function getIsDisable(): bool
    {
        return $this->isDisable;
    }

    public function setIsDisable(bool $isDisable): static
    {
        $this->isDisable = $isDisable;
        return $this;
    }

    public function getDisableTime(): int
    {
        return $this->disableTime;
    }

    public function setDisableTime(int $disableTime): static
    {
        $this->disableTime = $disableTime;
        return $this;
    }

    public function getDisableLevel(): int
    {
        return $this->disableLevel;
    }

    public function setDisableLevel(int $disableLevel): static
    {
        $this->disableLevel = $disableLevel;
        return $this;
    }
}
