<?php

namespace SaToken\Stp\Parameter;

use SaToken\Config\SaCookieConfig;
use SaToken\Config\SaTokenConfig;
use SaToken\Dao\SaTokenDao;
use SaToken\SaManager;
use SaToken\Stp\Enums\SaLogoutMode;
use SaToken\Stp\Enums\SaReplacedLoginExitMode;
use SaToken\Stp\Enums\SaReplacedRange;
use SaToken\Util\SaTokenConsts;

/**
 * 登录参数
 *
 * <p> 在调用 StpLogic.login 时，可通过此类调整本次登录的各项参数（不指定时使用默认值） </p>
 *
 * @author click33
 * @since 1.30.0
 */
class SaLoginParameter
{
    // --------- 单独参数

    public ?string $deviceType = null;
    public ?string $deviceId = null;
    public ?array $extraData = null;
    public ?string $token = null;
    public ?array $terminalExtraData = null;

    // --------- 覆盖性参数

    public int $timeout = 0;
    public ?int $activeTimeout = null;
    public ?bool $isConcurrent = null;
    public ?bool $isShare = null;
    public int $maxLoginCount = 0;
    public int $maxTryTimes = 0;
    public ?bool $isLastingCookie = null;
    public ?bool $isWriteHeader = null;
    public ?SaReplacedLoginExitMode $replacedLoginExitMode = null;
    public ?SaReplacedRange $replacedRange = null;
    public ?SaLogoutMode $overflowLogoutMode = null;
    public ?bool $rightNowCreateTokenSession = null;

    public SaCookieConfig $cookie;

    public function __construct(?SaTokenConfig $config = null)
    {
        $this->cookie = new SaCookieConfig();
        $this->setDefaultValues($config ?? SaManager::getConfig());
    }

    public function setDefaultValues(SaTokenConfig $config): static
    {
        $this->deviceType = SaTokenConsts::DEFAULT_LOGIN_DEVICE_TYPE;
        $this->timeout = $config->getTimeout();
        $this->isConcurrent = $config->getIsConcurrent();
        $this->isShare = $config->getIsShare();
        $this->maxLoginCount = $config->getMaxLoginCount();
        $this->maxTryTimes = $config->getMaxTryTimes();
        $this->isLastingCookie = $config->getIsLastingCookie();
        $this->isWriteHeader = $config->getIsWriteHeader();
        $this->replacedRange = $config->getReplacedRange();
        $this->overflowLogoutMode = $config->getOverflowLogoutMode();
        $this->rightNowCreateTokenSession = $config->getRightNowCreateTokenSession();
        $this->replacedLoginExitMode = $config->getReplacedLoginExitMode();
        $this->setupCookieConfig(function (SaCookieConfig $cookie) use ($config) {
            $gCookie = $config->getCookie();
            $cookie->setDomain($gCookie->getDomain());
            $cookie->setPath($gCookie->getPath());
            $cookie->setSecure($gCookie->getSecure());
            $cookie->setHttpOnly($gCookie->getHttpOnly());
            $cookie->setSameSite($gCookie->getSameSite());
            $cookie->setExtraAttrs($gCookie->getExtraAttrs());
        });
        return $this;
    }

    public function setExtra(string $key, mixed $value): static
    {
        $this->extraData ??= [];
        $this->extraData[$key] = $value;
        return $this;
    }

    public function getExtra(string $key): mixed
    {
        return $this->extraData[$key] ?? null;
    }

    public function haveExtraData(): bool
    {
        return !empty($this->extraData);
    }

    public function setTerminalExtra(string $key, mixed $value): static
    {
        $this->terminalExtraData ??= [];
        $this->terminalExtraData[$key] = $value;
        return $this;
    }

    public function getTerminalExtra(string $key): mixed
    {
        return $this->terminalExtraData[$key] ?? null;
    }

    public function haveTerminalExtraData(): bool
    {
        return !empty($this->terminalExtraData);
    }

    public function getCookieTimeout(): int
    {
        if (!$this->getIsLastingCookie()) {
            return -1;
        }
        $timeout = $this->getTimeout();
        if ($timeout === SaTokenDao::NEVER_EXPIRE || $timeout > PHP_INT_MAX / 2) {
            return PHP_INT_MAX;
        }
        return $timeout;
    }

    public static function create(): static
    {
        return new static(SaManager::getConfig());
    }

    public function setupCookieConfig(callable $fun): static
    {
        $fun($this->cookie);
        return $this;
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

    public function getReplacedRange(): ?SaReplacedRange
    {
        return $this->replacedRange;
    }

    public function setReplacedRange(?SaReplacedRange $replacedRange): static
    {
        $this->replacedRange = $replacedRange;
        return $this;
    }

    public function getOverflowLogoutMode(): ?SaLogoutMode
    {
        return $this->overflowLogoutMode;
    }

    public function setOverflowLogoutMode(?SaLogoutMode $overflowLogoutMode): static
    {
        $this->overflowLogoutMode = $overflowLogoutMode;
        return $this;
    }

    public function getIsLastingCookie(): ?bool
    {
        return $this->isLastingCookie;
    }

    public function setIsLastingCookie(?bool $isLastingCookie): static
    {
        $this->isLastingCookie = $isLastingCookie;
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

    public function getActiveTimeout(): ?int
    {
        return $this->activeTimeout;
    }

    public function setActiveTimeout(int $activeTimeout): static
    {
        $this->activeTimeout = $activeTimeout;
        return $this;
    }

    public function getIsConcurrent(): ?bool
    {
        return $this->isConcurrent;
    }

    public function setIsConcurrent(?bool $isConcurrent): static
    {
        $this->isConcurrent = $isConcurrent;
        return $this;
    }

    public function getIsShare(): ?bool
    {
        return $this->isShare;
    }

    public function setIsShare(?bool $isShare): static
    {
        $this->isShare = $isShare;
        return $this;
    }

    public function getMaxLoginCount(): int
    {
        return $this->maxLoginCount;
    }

    public function setMaxLoginCount(int $maxLoginCount): static
    {
        $this->maxLoginCount = $maxLoginCount;
        return $this;
    }

    public function getMaxTryTimes(): int
    {
        return $this->maxTryTimes;
    }

    public function setMaxTryTimes(int $maxTryTimes): static
    {
        $this->maxTryTimes = $maxTryTimes;
        return $this;
    }

    public function getExtraData(): ?array
    {
        return $this->extraData;
    }

    public function setExtraData(?array $extraData): static
    {
        $this->extraData = $extraData;
        return $this;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function setToken(?string $token): static
    {
        $this->token = $token;
        return $this;
    }

    public function getIsWriteHeader(): ?bool
    {
        return $this->isWriteHeader;
    }

    public function setIsWriteHeader(?bool $isWriteHeader): static
    {
        $this->isWriteHeader = $isWriteHeader;
        return $this;
    }

    public function getTerminalExtraData(): ?array
    {
        return $this->terminalExtraData;
    }

    public function setTerminalExtraData(?array $terminalExtraData): static
    {
        $this->terminalExtraData = $terminalExtraData;
        return $this;
    }

    public function getRightNowCreateTokenSession(): ?bool
    {
        return $this->rightNowCreateTokenSession;
    }

    public function setRightNowCreateTokenSession(?bool $rightNowCreateTokenSession): static
    {
        $this->rightNowCreateTokenSession = $rightNowCreateTokenSession;
        return $this;
    }

    public function getCookie(): SaCookieConfig
    {
        return $this->cookie;
    }

    public function setCookie(SaCookieConfig $cookie): static
    {
        $this->cookie = $cookie;
        return $this;
    }

    public function getReplacedLoginExitMode(): ?SaReplacedLoginExitMode
    {
        return $this->replacedLoginExitMode;
    }

    public function setReplacedLoginExitMode(?SaReplacedLoginExitMode $replacedLoginExitMode): static
    {
        $this->replacedLoginExitMode = $replacedLoginExitMode;
        return $this;
    }

    public function __toString(): string
    {
        $asString = fn($value) => $value instanceof \UnitEnum || $value instanceof \JsonSerializable || is_object($value)
            ? (string)json_encode($value, JSON_UNESCAPED_UNICODE)
            : $value;
        return 'SaLoginParameter [' .
            'deviceType=' . $this->deviceType .
            ', deviceId=' . $this->deviceId .
            ', replacedRange=' . $asString($this->replacedRange) .
            ', replacedLoginExitMode=' . $asString($this->replacedLoginExitMode) .
            ', overflowLogoutMode=' . $asString($this->overflowLogoutMode) .
            ', isLastingCookie=' . var_export($this->isLastingCookie, true) .
            ', timeout=' . $this->timeout .
            ', activeTimeout=' . $this->activeTimeout .
            ', isConcurrent=' . var_export($this->isConcurrent, true) .
            ', isShare=' . var_export($this->isShare, true) .
            ', maxLoginCount=' . $this->maxLoginCount .
            ', maxTryTimes=' . $this->maxTryTimes .
            ', extraData=' . json_encode($this->extraData, JSON_UNESCAPED_UNICODE) .
            ', token=' . $this->token .
            ', isWriteHeader=' . var_export($this->isWriteHeader, true) .
            ', terminalExtraData=' . json_encode($this->terminalExtraData, JSON_UNESCAPED_UNICODE) .
            ', rightNowCreateTokenSession=' . var_export($this->rightNowCreateTokenSession, true) .
            ', cookie=' . $asString($this->cookie) .
            ']';
    }
}
