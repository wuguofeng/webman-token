<?php

namespace SaToken\Stp\Parameter;

/**
 * Token 信息
 *
 * @author click33
 * @since 1.15.0
 */
class SaTokenInfo
{
    /** token 名称 */
    public ?string $tokenName = null;

    /** token 值 */
    public ?string $tokenValue = null;

    /** 此 token 是否已经登录 */
    public ?bool $isLogin = null;

    /** 此 token 对应的 LoginId，未登录时为 null */
    public mixed $loginId = null;

    /** 多账号体系下的账号类型 */
    public ?string $loginType = null;

    /** token 剩余有效期（单位: 秒） */
    public int $tokenTimeout = 0;

    /** Account-Session 剩余有效时间（单位: 秒） */
    public int $sessionTimeout = 0;

    /** Token-Session 剩余有效时间（单位: 秒） */
    public int $tokenSessionTimeout = 0;

    /** token 距离被冻结还剩多少时间（单位: 秒） */
    public int $tokenActiveTimeout = 0;

    /** 登录设备类型 */
    public ?string $loginDeviceType = null;

    /** 自定义数据（暂无意义，留作扩展） */
    public ?string $tag = null;

    public function getTokenName(): ?string
    {
        return $this->tokenName;
    }

    public function setTokenName(?string $tokenName): void
    {
        $this->tokenName = $tokenName;
    }

    public function getTokenValue(): ?string
    {
        return $this->tokenValue;
    }

    public function setTokenValue(?string $tokenValue): void
    {
        $this->tokenValue = $tokenValue;
    }

    public function getIsLogin(): ?bool
    {
        return $this->isLogin;
    }

    public function setIsLogin(?bool $isLogin): void
    {
        $this->isLogin = $isLogin;
    }

    public function getLoginId(): mixed
    {
        return $this->loginId;
    }

    public function setLoginId(mixed $loginId): void
    {
        $this->loginId = $loginId;
    }

    public function getLoginType(): ?string
    {
        return $this->loginType;
    }

    public function setLoginType(?string $loginType): void
    {
        $this->loginType = $loginType;
    }

    public function getTokenTimeout(): int
    {
        return $this->tokenTimeout;
    }

    public function setTokenTimeout(int $tokenTimeout): void
    {
        $this->tokenTimeout = $tokenTimeout;
    }

    public function getSessionTimeout(): int
    {
        return $this->sessionTimeout;
    }

    public function setSessionTimeout(int $sessionTimeout): void
    {
        $this->sessionTimeout = $sessionTimeout;
    }

    public function getTokenSessionTimeout(): int
    {
        return $this->tokenSessionTimeout;
    }

    public function setTokenSessionTimeout(int $tokenSessionTimeout): void
    {
        $this->tokenSessionTimeout = $tokenSessionTimeout;
    }

    public function getTokenActiveTimeout(): int
    {
        return $this->tokenActiveTimeout;
    }

    public function setTokenActiveTimeout(int $tokenActiveTimeout): void
    {
        $this->tokenActiveTimeout = $tokenActiveTimeout;
    }

    public function getLoginDeviceType(): ?string
    {
        return $this->loginDeviceType;
    }

    public function setLoginDeviceType(?string $loginDeviceType): void
    {
        $this->loginDeviceType = $loginDeviceType;
    }

    public function getTag(): ?string
    {
        return $this->tag;
    }

    public function setTag(?string $tag): void
    {
        $this->tag = $tag;
    }

    public function __toString(): string
    {
        return 'SaTokenInfo [tokenName=' . $this->tokenName . ', tokenValue=' . $this->tokenValue
            . ', isLogin=' . ($this->isLogin === null ? 'null' : ($this->isLogin ? 'true' : 'false'))
            . ', loginId=' . var_export($this->loginId, true)
            . ', loginType=' . $this->loginType . ', tokenTimeout=' . $this->tokenTimeout
            . ', sessionTimeout=' . $this->sessionTimeout . ', tokenSessionTimeout=' . $this->tokenSessionTimeout
            . ', tokenActiveTimeout=' . $this->tokenActiveTimeout . ', loginDeviceType=' . $this->loginDeviceType
            . ', tag=' . $this->tag . ']';
    }
}
