<?php

namespace SaToken\Secure;

/**
 * Base64 工具类
 *
 * @author click33
 * @since 1.32.0
 */
class SaBase64Util
{
    /**
     * Base64编码，byte[] 转 String
     *
     * @param string $bytes 二进制数据
     * @return string 字符串
     */
    public static function encodeBytesToString(string $bytes): string
    {
        return base64_encode($bytes);
    }

    /**
     * Base64解码，String 转 byte[]
     *
     * @param string $text 字符串
     * @return string 二进制数据
     */
    public static function decodeStringToBytes(string $text): string
    {
        return base64_decode($text, true);
    }

    /**
     * Base64编码，String 转 String
     *
     * @param string $text 字符串
     * @return string Base64格式字符串
     */
    public static function encode(string $text): string
    {
        return base64_encode($text);
    }

    /**
     * Base64解码，String 转 String
     *
     * @param string $base64Text Base64格式字符串
     * @return string 字符串
     */
    public static function decode(string $base64Text): string
    {
        return base64_decode($base64Text, true);
    }
}
