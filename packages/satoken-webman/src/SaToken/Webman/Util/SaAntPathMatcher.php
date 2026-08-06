<?php

namespace SaToken\Webman\Util;

/**
 * Ant 风格路径匹配器（对齐 Spring AntPathMatcher 的常用语法）
 *
 * <p> 支持三种通配符：'?' 匹配单个字符，'*' 匹配任意数量字符（不含 '/'），
 * '**' 匹配任意数量字符（含 '/'）</p>
 *
 * <pre>
 * SaAntPathMatcher::match('/user/**', '/user/1/detail'); // true
 * SaAntPathMatcher::match('/user/*',  '/user/1/detail'); // false
 * SaAntPathMatcher::match('/user/?',  '/user/a');        // true
 * </pre>
 *
 * @author click33
 * @since 1.10.0
 */
class SaAntPathMatcher
{
    /**
     * 判断 pattern 是否匹配 path
     */
    public static function match(string $pattern, string $path): bool
    {
        return self::isMatch($pattern, $path);
    }

    protected static function isMatch(string $pattern, string $path): bool
    {
        if ($pattern === $path) {
            return true;
        }
        if ($pattern === '**' || $pattern === '/**') {
            return true;
        }
        return self::matchPattern(
            self::tokenize($pattern),
            self::tokenize($path)
        );
    }

    /**
     * 将路径按 '/' 拆分为片段
     *
     * @return string[]
     */
    protected static function tokenize(string $path): array
    {
        $trimmed = trim($path, '/');
        if ($trimmed === '') {
            return [];
        }
        return explode('/', $trimmed);
    }

    /**
     * 逐片段匹配（核心递归逻辑，'**' 可跨层级）
     *
     * @param string[] $patterns
     * @param string[] $paths
     */
    protected static function matchPattern(array $patterns, array $paths): bool
    {
        while (count($patterns) > 0) {
            $p = array_shift($patterns);
            if ($p === '**') {
                // '**' 出现在末尾：可匹配剩余所有层级
                if (count($patterns) === 0) {
                    return true;
                }
                // '**' 之后还有片段：尝试在 paths 的每个位置消费 '**'
                for ($i = 0; $i <= count($paths); $i++) {
                    if (self::matchPattern($patterns, array_slice($paths, $i))) {
                        return true;
                    }
                }
                return false;
            }
            if (count($paths) === 0) {
                return false;
            }
            $segment = array_shift($paths);
            if (!self::matchSegment($p, $segment)) {
                return false;
            }
        }
        return count($paths) === 0;
    }

    /**
     * 单个片段内的通配符匹配（'?' 与 '*'）
     */
    protected static function matchSegment(string $pattern, string $segment): bool
    {
        if ($pattern === '*') {
            return true;
        }
        if (!str_contains($pattern, '*') && !str_contains($pattern, '?')) {
            return $pattern === $segment;
        }
        return self::matchSegmentRecursive($pattern, $segment);
    }

    /**
     * 递归通配符匹配
     */
    protected static function matchSegmentRecursive(string $pattern, string $segment): bool
    {
        $pLen = strlen($pattern);
        $sLen = strlen($segment);
        $pi = 0;
        $si = 0;
        $star = -1;
        $mark = 0;

        while ($si < $sLen) {
            if ($pi < $pLen && ($pattern[$pi] === '?' || $pattern[$pi] === $segment[$si])) {
                $pi++;
                $si++;
                continue;
            }
            if ($pi < $pLen && $pattern[$pi] === '*') {
                $star = $pi++;
                $mark = $si;
                continue;
            }
            if ($star !== -1) {
                $pi = $star + 1;
                $si = ++$mark;
                continue;
            }
            return false;
        }
        while ($pi < $pLen && $pattern[$pi] === '*') {
            $pi++;
        }
        return $pi === $pLen;
    }
}
