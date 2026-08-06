<?php

namespace SaToken\Util;

/**
 * 字符串格式化工具类（仿 SLF4J 占位符 {}）
 *
 * @author click33
 * @since 1.33.0
 */
final class StrFormatter
{
    private function __construct()
    {
    }

    /**
     * 使用 {} 占位符格式化字符串
     *
     * 例：format("sa {} 来了 {}", "token", ":)") => "sa token 来了 :)"
     */
    public static function format(string $str, array $args = []): string
    {
        $result = $str;
        foreach ($args as $arg) {
            $result = preg_replace('/\{\}/', SaFoxUtil::valueToString($arg), $result, 1) ?? $result;
        }
        return $result;
    }
}
