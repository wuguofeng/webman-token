<?php

namespace SaToken\Temp;

use SaToken\SaManager;

/**
 * Sa-Token 临时 token 验证模块 - 工具类
 *
 * <p>
 *     有效期很短的一种 token，一般用于一次性接口防盗用、短时间资源访问等业务场景
 * </p>
 *
 * @author click33
 * @since 1.20.0
 */
final class SaTempUtil
{
    private function __construct()
    {
    }

    // -------- 创建 --------

    /**
     * 为指定 value 创建一个临时 token (如果多条业务线均需要创建临时 token，请自行在 value 拼接不同前缀)
     *
     * @param mixed $value 指定值
     * @param int $timeout 有效时间，单位：秒，-1 代表永久有效
     */
    public static function createToken(mixed $value, int $timeout): string
    {
        return SaManager::getSaTempTemplate()->createToken($value, $timeout);
    }

    /**
     * 为指定 value 创建一个临时 token（isRecordIndex=是否记录索引，以便后续使用 value 反查 token）
     *
     * @param mixed $value 指定值
     * @param int $timeout 有效时间，单位：秒，-1 代表永久有效
     */
    public static function createTokenWithIndex(mixed $value, int $timeout, bool $isRecordIndex): string
    {
        return SaManager::getSaTempTemplate()->createTokenWithIndex($value, $timeout, $isRecordIndex);
    }

    /**
     * 保存 token
     */
    public static function saveToken(string $token, mixed $value, int $timeout): void
    {
        SaManager::getSaTempTemplate()->saveToken($token, $value, $timeout);
    }

    // -------- 解析 --------

    /**
     * 解析 Token 获取 value
     */
    public static function parseToken(string $token): mixed
    {
        return SaManager::getSaTempTemplate()->parseToken($token);
    }

    /**
     * 解析 Token 获取 value，并转换为指定类型
     *
     * @param string $cs 指定类型
     */
    public static function parseTokenByType(string $token, string $cs): mixed
    {
        return SaManager::getSaTempTemplate()->parseTokenByType($token, $cs);
    }

    /**
     * 解析 token 获取 value，并裁剪指定前缀，然后转换为指定类型
     *
     * @param string $token 指定 Token
     * @param string|null $cutPrefix 要裁剪的前缀
     * @param string $cs 指定类型
     */
    public static function parseTokenByTypeAndPrefix(string $token, ?string $cutPrefix, string $cs): mixed
    {
        return SaManager::getSaTempTemplate()->parseTokenByTypeAndPrefix($token, $cutPrefix, $cs);
    }

    /**
     * 获取指定 Token 的剩余有效期，单位：秒（返回值 -1 代表永久，-2 代表 token 无效）
     */
    public static function getTimeout(string $token): int
    {
        return SaManager::getSaTempTemplate()->getTimeout($token);
    }

    // -------- 删除 --------

    /**
     * 删除一个 token
     */
    public static function deleteToken(string $token): void
    {
        SaManager::getSaTempTemplate()->deleteToken($token);
    }

    // ------------------- 索引操作 -------------------

    /**
     * 获取指定 value 的 temp-token 列表记录
     */
    public static function getTempTokenList(mixed $value): array
    {
        return SaManager::getSaTempTemplate()->getTempTokenList($value);
    }
}
