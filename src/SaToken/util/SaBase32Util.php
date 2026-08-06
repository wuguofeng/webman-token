<?php

namespace SaToken\Util;

/**
 * Base32 编解码工具类
 *
 * <p> 用于 TOTP 动态口令模块中密钥的编码 / 解码（RFC 4648 标准，去除填充符 '=' 的处理） </p>
 *
 * @author click33
 * @since 1.39.0
 */
class SaBase32Util
{
    private const string BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * 将字节数组编码为 Base32 字符串（不含填充符）
     */
    public static function encodeBytesToString(string $bytes): string
    {
        $result = '';
        $bits = 0;
        $value = 0;
        $length = strlen($bytes);
        for ($i = 0; $i < $length; $i++) {
            $value = ($value << 8) | ord($bytes[$i]);
            $bits += 8;
            while ($bits >= 5) {
                $result .= self::BASE32_ALPHABET[($value >> ($bits - 5)) & 0x1F];
                $bits -= 5;
            }
        }
        if ($bits > 0) {
            $result .= self::BASE32_ALPHABET[($value << (5 - $bits)) & 0x1F];
        }
        return $result;
    }

    /**
     * 将 Base32 字符串解码为字节数组
     */
    public static function decodeStringToBytes(string $str): string
    {
        $str = strtoupper(str_replace(['=', ' '], '', $str));
        $result = '';
        $buffer = 0;
        $bitsLeft = 0;
        $length = strlen($str);
        for ($i = 0; $i < $length; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $str[$i]);
            if ($pos === false) {
                throw new \InvalidArgumentException('Invalid Base32 character: ' . $str[$i]);
            }
            $buffer = ($buffer << 5) | $pos;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $result .= chr(($buffer >> ($bitsLeft - 8)) & 0xFF);
                $bitsLeft -= 8;
            }
        }
        return $result;
    }
}
