<?php

namespace SaToken\Temp;

use SaToken\Dao\SaTokenDao;
use SaToken\Exception\SaTokenException;
use SaToken\SaManager;
use SaToken\Session\SaRawSessionDelegator;
use SaToken\Session\SaSession;
use SaToken\Session\SaTtlMethods;
use SaToken\Strategy\SaStrategy;
use SaToken\Util\SaFoxUtil;

/**
 * Sa-Token 临时 Token 认证模块
 *
 * <p> 临时 Token（Temp-Token）与登录 Token 互相独立，可用于：接口参数签名、接口请求放行等场景 </p>
 *
 * @author click33
 * @since 1.35.0
 */
class SaTempTemplate
{
    use SaTtlMethods;

    public const string DEFAULT_NAMESPACE = 'temp-token';
    public const string TEMP_TOKEN_MAP = '__HD_TEMP_TOKEN_MAP';

    public string $namespace;
    public SaRawSessionDelegator $rawSessionDelegator;

    public function __construct(string $namespace = self::DEFAULT_NAMESPACE)
    {
        if (SaFoxUtil::isEmpty($namespace)) {
            throw new SaTokenException('namespace 不能为空');
        }
        $this->namespace = $namespace;
        $this->rawSessionDelegator = new SaRawSessionDelegator($namespace);
    }

    // -------- 创建 --------

    /**
     * 根据 value 创建一个临时 Token
     */
    public function createToken(mixed $value, int $timeout): string
    {
        return $this->createTokenWithIndex($value, $timeout, false);
    }

    /**
     * 根据 value 创建一个临时 Token（isRecordIndex=是否记录索引）
     */
    public function createTokenWithIndex(mixed $value, int $timeout, bool $isRecordIndex): string
    {
        // 生成 temp-token
        $tempToken = $this->createTempTokenValue($value);
        // 持久化映射关系
        $this->saveToken($tempToken, $value, $timeout);
        // 记录索引
        if ($isRecordIndex) {
            $session = $this->rawSessionDelegator->getSessionById($value);
            $this->addTempTokenIndex($session, $tempToken, $timeout);
            $this->adjustIndex($value, $session);
        }
        // 返回
        return $tempToken;
    }

    /**
     * 持久化一个临时 Token 的映射关系
     */
    public function saveToken(string $token, mixed $value, int $timeout): void
    {
        $key = $this->splicingTempTokenSaveKey($token);
        SaManager::getSaTokenDao()->setObject($key, $value, $timeout);
    }

    /**
     * 生成一个全新的 temp-token 值
     */
    public function createTempTokenValue(mixed $value): string
    {
        return (SaStrategy::instance()->generateUniqueToken)(
            'Temp Token',
            SaManager::getConfig()->getMaxTryTimes(),
            fn() => $this->randomTempToken($value),
            fn($token) => $this->_getValue($token) === null
        );
    }

    /**
     * 生成一个随机的 temp-token 值
     */
    public function randomTempToken(mixed $value): string
    {
        return str_replace('-', '', $this->uuid());
    }

    // -------- 解析 --------

    /**
     * 根据 token 解析出 value
     */
    public function parseToken(string $token): mixed
    {
        return $this->_getValue($token);
    }

    /**
     * 根据 token 解析出 value，并按类型转换
     */
    public function parseTokenByType(string $token, string $cs): mixed
    {
        return $this->parseTokenByTypeAndPrefix($token, null, $cs);
    }

    /**
     * 根据 token 解析出 value，并按类型转换（支持裁剪前缀）
     */
    public function parseTokenByTypeAndPrefix(string $token, ?string $cutPrefix, string $cs): mixed
    {
        // 解析值
        $value = $this->parseToken($token);
        // 如果未指定裁剪前缀，则直接返回
        if (SaFoxUtil::isEmpty($cutPrefix)) {
            return SaFoxUtil::getValueByType($value, $cs);
        }
        // 如果符合前缀则裁剪并返回，如果不符合前缀则返回 null
        $this->checkCutPrefixLength($cutPrefix);
        $str = SaFoxUtil::valueToString($value);
        if (str_starts_with($str, $cutPrefix)) {
            return SaFoxUtil::getValueByType(substr($str, strlen($cutPrefix)), $cs);
        }
        return null;
    }

    /**
     * 获取 token 的剩余存活时间
     */
    public function getTimeout(string $token): int
    {
        return $this->_getTimeout($token);
    }

    // -------- 删除 --------

    /**
     * 删除 token
     */
    public function deleteToken(string $token): void
    {
        // 如果无此数据，则直接返回
        $value = $this->parseToken($token);
        if (SaFoxUtil::isEmpty($value)) {
            return;
        }
        // 删除 token 本身
        $this->_deleteToken($token);
        // 调整索引
        $session = $this->rawSessionDelegator->getSessionById($value, false);
        if ($session !== null) {
            $this->deleteTempTokenIndex($session, $token);
            $this->adjustIndex($value, null);
        }
    }

    public function getJwtSecretKey(): ?string
    {
        return SaManager::getConfig()->getJwtSecretKey();
    }

    // ------------------- 索引操作 -------------------

    /**
     * 调整索引
     */
    public function adjustIndex(mixed $value, ?SaSession $session): array
    {
        // 未提供则现场查询
        if ($session === null) {
            $session = $this->rawSessionDelegator->getSessionById($value, false);
            if ($session === null) {
                return $this->newTokenIndexMap();
            }
        }
        // 重新整理索引列表
        $tempTokenNewList = $this->newTokenIndexMap();
        $tempTokenTtlList = [];
        $tempTokenMap = $session->get(self::TEMP_TOKEN_MAP);
        if ($tempTokenMap === null || !is_array($tempTokenMap)) {
            $tempTokenMap = $this->newTokenIndexMap();
        }
        foreach ($tempTokenMap as $entryKey => $entryValue) {
            $ttl = $this->expireTimeToTtl($entryValue);
            if ($ttl !== SaTokenDao::NOT_VALUE_EXPIRE) {
                $tempTokenNewList[$entryKey] = $entryValue;
                $tempTokenTtlList[] = $ttl;
            }
        }
        // 有则保存，无则删除
        if (!empty($tempTokenNewList)) {
            $session->set(self::TEMP_TOKEN_MAP, $tempTokenNewList);
        } else {
            $this->rawSessionDelegator->deleteSessionById($value);
            return $tempTokenNewList;
        }
        // 调整 SaSession TTL
        $maxTtl = $this->getMaxTtl($tempTokenTtlList);
        if ($maxTtl !== 0) {
            $session->updateTimeout($maxTtl);
        }
        return $tempTokenNewList;
    }

    /**
     * 获取 value 下所有有效的 token
     */
    public function getTempTokenList(mixed $value): array
    {
        // 先调增索引再获取，否则有可能获取到的不是最新有效数据
        $tempTokenMap = $this->adjustIndex($value, null);
        return array_keys($tempTokenMap);
    }

    protected function addTempTokenIndex(SaSession $session, string $token, int $timeout): void
    {
        $tempTokenMap = $session->get(self::TEMP_TOKEN_MAP);
        if ($tempTokenMap === null || !is_array($tempTokenMap)) {
            $tempTokenMap = $this->newTokenIndexMap();
        }
        if (!array_key_exists($token, $tempTokenMap)) {
            $tempTokenMap[$token] = $this->ttlToExpireTime($timeout);
            $session->set(self::TEMP_TOKEN_MAP, $tempTokenMap);
        }
    }

    protected function deleteTempTokenIndex(SaSession $session, string $token): void
    {
        $tempTokenMap = $session->get(self::TEMP_TOKEN_MAP);
        if ($tempTokenMap === null || !is_array($tempTokenMap)) {
            $tempTokenMap = $this->newTokenIndexMap();
        }
        if (array_key_exists($token, $tempTokenMap)) {
            unset($tempTokenMap[$token]);
            $session->set(self::TEMP_TOKEN_MAP, $tempTokenMap);
        }
    }

    // -------- 元操作 --------

    protected function _getValue(string $token): mixed
    {
        $key = $this->splicingTempTokenSaveKey($token);
        return SaManager::getSaTokenDao()->getObject($key);
    }

    protected function _deleteToken(string $token): void
    {
        $key = $this->splicingTempTokenSaveKey($token);
        SaManager::getSaTokenDao()->deleteObject($key);
    }

    protected function _getTimeout(string $token): int
    {
        $key = $this->splicingTempTokenSaveKey($token);
        return SaManager::getSaTokenDao()->getObjectTimeout($key);
    }

    // -------- 工具方法 --------

    protected function checkCutPrefixLength(string $cutPrefix): void
    {
        if (strlen($cutPrefix) < 4) {
            throw new SaTokenException('裁剪前缀长度不能少于4');
        }
    }

    public function splicingTempTokenSaveKey(string $token): string
    {
        return SaManager::getConfig()->getTokenName() . ':' . $this->namespace . ':' . $token;
    }

    /**
     * 生成一个 uuid 字符串
     */
    protected function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
