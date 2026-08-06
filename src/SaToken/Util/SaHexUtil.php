<?php

namespace SaToken\Util;

/**
 * 十六进制工具类
 *
 * @author click33
 * @since 1.10.0
 */
final class SaHexUtil
{
    private const string HEX_ARRAY = '0123456789ABCDEF';

    private function __construct()
    {
    }

    /**
     * 将字节数组转换为十六进制字符串（大写）
     */
    public static function bytesToHex(?string $bytes): ?string
    {
        if ($bytes === null) {
            return null;
        }
        return strtoupper(bin2hex($bytes));
    }

    /**
     * 将十六进制字符串转换为字节数组
     *
     * @throws \InvalidArgumentException 输入字符串格式错误时抛出异常
     */
    public static function hexToBytes(?string $hexString): ?string
    {
        if ($hexString === null) {
            return null;
        }
        $len = strlen($hexString);
        if ($len % 2 !== 0) {
            throw new \InvalidArgumentException('Hex string must have even length');
        }
        if (!ctype_xdigit($hexString)) {
            throw new \InvalidArgumentException('Invalid hex character');
        }
        return hex2bin($hexString);
    }
}
