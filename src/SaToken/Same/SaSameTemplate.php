<?php

namespace SaToken\Same;

use SaToken\Error\SaErrorCode;
use SaToken\Exception\SameTokenInvalidException;
use SaToken\SaHolder;
use SaToken\SaManager;
use SaToken\Util\SaFoxUtil;

/**
 * Sa-Token Same-Token 同源系统认证模块
 *
 * <p> 在分布式微服务场景下，服务之间互相调用时，可基于 Same-Token 完成身份识别与权限校验 </p>
 *
 * @author click33
 * @since 1.30.0
 */
class SaSameTemplate
{
    /** Same-Token 请求头名称 */
    public const string SAME_TOKEN = 'SA-SAME-TOKEN';

    // -------------------- 获取 & 校验 --------------------

    /**
     * 获取当前 Same-Token（不存在则自动刷新创建）
     */
    public function getToken(): string
    {
        $currentToken = $this->getTokenNh();
        if (SaFoxUtil::isEmpty($currentToken)) {
            // 注意这里的自刷新不能做到高并发可用
            $currentToken = $this->refreshToken();
        }
        return $currentToken;
    }

    /**
     * 校验一个 token 是否为有效的 Same-Token
     */
    public function isValid(?string $token): bool
    {
        // 1、如果传入的 token 为空，则立即返回 false
        if (SaFoxUtil::isEmpty($token)) {
            return false;
        }
        // 2、验证当前 Same-Token 及 Past-Same-Token
        return $token === $this->getToken() || $token === $this->getPastTokenNh();
    }

    /**
     * 校验一个 token 是否为有效的 Same-Token，无效则抛出异常
     */
    public function checkToken(?string $token): void
    {
        if (!$this->isValid($token)) {
            $token = $token === null ? '' : $token;
            throw (new SameTokenInvalidException('无效Same-Token：' . $token))->setCode(SaErrorCode::CODE_10301);
        }
    }

    /**
     * 校验当前请求头中的 Same-Token 是否有效
     */
    public function checkCurrentRequestToken(): void
    {
        $this->checkToken(SaHolder::getRequest()->getHeader(self::SAME_TOKEN));
    }

    /**
     * 刷新当前 Same-Token，并返回新值
     */
    public function refreshToken(): string
    {
        // 1. 先将当前 Same-Token 写入到 Past-Same-Token 中
        $sameToken = $this->getTokenNh();
        if (!SaFoxUtil::isEmpty($sameToken)) {
            $this->savePastToken($sameToken, $this->getTokenTimeout());
        }
        // 2. 再刷新当前 Same-Token
        $newSameToken = $this->createToken();
        $this->saveToken($newSameToken);
        // 3. 返回新的 Same-Token
        return $newSameToken;
    }

    // ------------------------------ 保存 Token ------------------------------

    /**
     * 写入当前 Same-Token
     */
    public function saveToken(?string $token): void
    {
        if (SaFoxUtil::isEmpty($token)) {
            return;
        }
        SaManager::getSaTokenDao()->set($this->splicingTokenSaveKey(), $token, SaManager::getConfig()->getSameTokenTimeout());
    }

    /**
     * 写入 Past-Same-Token
     */
    public function savePastToken(?string $token, int $timeout): void
    {
        if (SaFoxUtil::isEmpty($token)) {
            return;
        }
        SaManager::getSaTokenDao()->set($this->splicingPastTokenSaveKey(), $token, $timeout);
    }

    // -------------------- 获取 Token --------------------

    /**
     * 获取当前 Same-Token（无则返空）
     */
    public function getTokenNh(): ?string
    {
        return SaManager::getSaTokenDao()->get($this->splicingTokenSaveKey());
    }

    /**
     * 获取 Past-Same-Token（无则返空）
     */
    public function getPastTokenNh(): ?string
    {
        return SaManager::getSaTokenDao()->get($this->splicingPastTokenSaveKey());
    }

    /**
     * 获取当前 Same-Token 的剩余存活时间
     */
    public function getTokenTimeout(): int
    {
        return SaManager::getSaTokenDao()->getTimeout($this->splicingTokenSaveKey());
    }

    // -------------------- 创建 Token --------------------

    /**
     * 创建一个新的 Same-Token
     */
    public function createToken(): string
    {
        return SaFoxUtil::getRandomString(64);
    }

    // -------------------- 拼接 key --------------------

    public function splicingTokenSaveKey(): string
    {
        return SaManager::getConfig()->getTokenName() . ':var:same-token';
    }

    public function splicingPastTokenSaveKey(): string
    {
        return SaManager::getConfig()->getTokenName() . ':var:past-same-token';
    }
}
