<?php

namespace SaToken\ApiKey\Model;

use SaToken\ApiKey\Error\SaApiKeyErrorCode;
use SaToken\ApiKey\Exception\ApiKeyException;
use SaToken\Dao\SaTokenDao;
use SaToken\Util\SaFoxUtil;

/**
 * Model: API Key
 *
 * @author click33
 * @since 1.41.0
 */
class ApiKeyModel
{
    /**
     * 名称
     */
    public ?string $title = null;

    /**
     * 介绍
     */
    public ?string $intro = null;

    /**
     * ApiKey 值
     */
    public ?string $apiKey = null;

    /**
     * 账号 id
     */
    public mixed $loginId = null;

    /**
     * ApiKey 创建时间，13位时间戳
     */
    public int $createTime;

    /**
     * ApiKey 到期时间，13位时间戳 (-1=永不过期)
     */
    public int $expiresTime = 0;

    /**
     * 是否有效 (true=生效, false=禁用)
     */
    public ?bool $isValid = true;

    /**
     * 授权范围
     */
    public array $scopes = [];

    /**
     * 扩展数据
     */
    public ?array $extraData = null;

    public function __construct()
    {
        $this->createTime = self::nowMs();
    }

    // ------------------- 便捷方法 -------------------

    /**
     * 添加 Scope
     */
    public function addScope(string ...$scope): static
    {
        if ($this->scopes === null) {
            $this->scopes = [];
        }
        foreach ($scope as $item) {
            $this->scopes[] = $item;
        }
        return $this;
    }

    /**
     * 添加 扩展数据
     */
    public function addExtra(string $key, mixed $value): static
    {
        if ($this->extraData === null) {
            $this->extraData = [];
        }
        $this->extraData[$key] = $value;
        return $this;
    }

    /**
     * 查询扩展数据
     */
    public function getExtra(string $key): mixed
    {
        if ($this->extraData === null) {
            return null;
        }
        return $this->extraData[$key] ?? null;
    }

    /**
     * 删除扩展数据
     */
    public function removeExtra(string $key): mixed
    {
        if ($this->extraData === null) {
            return null;
        }
        $value = $this->extraData[$key] ?? null;
        unset($this->extraData[$key]);
        return $value;
    }

    /**
     * 数据自检，判断是否可以保存入库
     */
    public function checkByCanSaved(): void
    {
        if (SaFoxUtil::isEmpty($this->apiKey)) {
            throw (new ApiKeyException('ApiKey 值不可为空'))
                ->setApiKey($this->apiKey)->setCode(SaApiKeyErrorCode::CODE_12304);
        }
        if ($this->loginId === null) {
            throw (new ApiKeyException('无效 ApiKey: ' . $this->apiKey))
                ->setApiKey($this->apiKey)->setCode(SaApiKeyErrorCode::CODE_12304);
        }
        if ($this->createTime === 0) {
            throw (new ApiKeyException('请指定 createTime 创建时间'))
                ->setApiKey($this->apiKey)->setCode(SaApiKeyErrorCode::CODE_12304);
        }
        if ($this->expiresTime === 0) {
            throw (new ApiKeyException('请指定 expiresTime 过期时间'))
                ->setApiKey($this->apiKey)->setCode(SaApiKeyErrorCode::CODE_12304);
        }
        if ($this->isValid === null) {
            throw (new ApiKeyException('请指定 isValid 是否生效'))
                ->setApiKey($this->apiKey)->setCode(SaApiKeyErrorCode::CODE_12304);
        }
    }

    /**
     * 获取：此 ApiKey 的剩余有效期（秒）, -1=永不过期，-2=已过期
     */
    public function expiresIn(): int
    {
        if ($this->expiresTime === SaTokenDao::NEVER_EXPIRE) {
            return SaTokenDao::NEVER_EXPIRE;
        }
        $s = (int) (($this->expiresTime - self::nowMs()) / 1000);
        return $s < 1 ? SaTokenDao::NOT_VALUE_EXPIRE : $s;
    }

    /**
     * 判断：此 ApiKey 是否已超时
     */
    public function timeExpired(): bool
    {
        if ($this->expiresTime === SaTokenDao::NEVER_EXPIRE) {
            return false;
        }
        return self::nowMs() > $this->expiresTime;
    }

    /**
     * 当前时间（13位毫秒时间戳）
     */
    protected static function nowMs(): int
    {
        return (int) (microtime(true) * 1000);
    }

    // ------------------- get / set -------------------

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;
        return $this;
    }

    public function getIntro(): ?string
    {
        return $this->intro;
    }

    public function setIntro(?string $intro): static
    {
        $this->intro = $intro;
        return $this;
    }

    public function getApiKey(): ?string
    {
        return $this->apiKey;
    }

    public function setApiKey(?string $apiKey): static
    {
        $this->apiKey = $apiKey;
        return $this;
    }

    public function getLoginId(): mixed
    {
        return $this->loginId;
    }

    public function setLoginId(mixed $loginId): static
    {
        $this->loginId = $loginId;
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

    public function getExpiresTime(): int
    {
        return $this->expiresTime;
    }

    public function setExpiresTime(int $expiresTime): static
    {
        $this->expiresTime = $expiresTime;
        return $this;
    }

    public function getIsValid(): ?bool
    {
        return $this->isValid;
    }

    public function setIsValid(?bool $isValid): static
    {
        $this->isValid = $isValid;
        return $this;
    }

    public function getScopes(): array
    {
        return $this->scopes;
    }

    public function setScopes(array $scopes): static
    {
        $this->scopes = $scopes;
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
}
