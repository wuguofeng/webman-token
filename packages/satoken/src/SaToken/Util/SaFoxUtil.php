<?php

namespace SaToken\Util;

use SaToken\Error\SaErrorCode;
use SaToken\Exception\SaTokenException;

/**
 * Sa-Token 内部工具类
 *
 * @author click33
 * @since 1.18.0
 */
final class SaFoxUtil
{
    private function __construct()
    {
    }

    /** URL 验证正则 */
    public const string URL_REGEX = '(https?|ftp|file)://[-A-Za-z0-9+&@#/%?=~_|!:,.;]+[-A-Za-z0-9+&@#/%=~_|]';

    /** 日志等级表 */
    public const array LOG_LEVEL_LIST = ['', 'trace', 'debug', 'info', 'warn', 'error', 'fatal'];

    /**
     * 打印 Sa-Token 版本字符画
     */
    public static function printSaToken(): void
    {
        $str = ""
            . "____ ____    ___ ____ _  _ ____ _  _ \n"
            . "[__  |__| __  |  |  | |_/  |___ |\\ | \n"
            . "___] |  |     |  |__| | \\_ |___ | \\| "
            . "\n" . SaTokenConsts::DEV_DOC_URL
            . " (" . SaTokenConsts::VERSION_NO . ")";
        echo $str . PHP_EOL;
    }

    /**
     * 生成指定长度的随机字符串
     */
    public static function getRandomString(int $length): string
    {
        $str = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $sb = '';
        $max = strlen($str) - 1;
        for ($i = 0; $i < $length; $i++) {
            $sb .= $str[random_int(0, $max)];
        }
        return $sb;
    }

    /**
     * 生成指定区间的 int 值（包括 min 和 max）
     */
    public static function getRandomNumber(int $min, int $max): int
    {
        return random_int($min, $max);
    }

    /**
     * 指定元素是否为 null 或者空字符串
     */
    public static function isEmpty(mixed $str): bool
    {
        return $str === null || $str === '';
    }

    /**
     * 指定元素是否不为 (null或者空字符串)
     */
    public static function isNotEmpty(mixed $str): bool
    {
        return !self::isEmpty($str);
    }

    /**
     * 判断指定值是否为简单类型（对应 Java 的 isBasicType：String、int、long、double、boolean 等基础类型）
     *
     * <p> 复杂类型（数组、对象等）返回 false </p>
     */
    public static function isBasicType(mixed $obj): bool
    {
        return $obj === null || is_scalar($obj);
    }

    /**
     * 指定数组是否为 null 或者空数组
     */
    public static function isEmptyArray(?array $array): bool
    {
        return $array === null || count($array) === 0;
    }

    /**
     * 指定集合是否为 null 或者空数组
     */
    public static function isEmptyList(?array $list): bool
    {
        return $list === null || count($list) === 0;
    }

    /**
     * 比较两个对象是否相等
     */
    public static function equals(mixed $a, mixed $b): bool
    {
        return $a === $b;
    }

    /**
     * 比较两个对象是否不相等
     */
    public static function notEquals(mixed $a, mixed $b): bool
    {
        return !self::equals($a, $b);
    }

    /**
     * 以当前时间戳和随机 int 数字拼接一个随机字符串
     */
    public static function getMarking28(): string
    {
        return (string)(time() * 1000 + random_int(0, 999)) . (string)random_int(0, PHP_INT_MAX);
    }

    /**
     * 将日期格式化 （yyyy-MM-dd HH:mm:ss）
     */
    public static function formatDate(int|string|\DateTimeInterface $date): string
    {
        if ($date instanceof \DateTimeInterface) {
            return $date->format('Y-m-d H:i:s');
        }
        return date('Y-m-d H:i:s', is_int($date) ? $date : strtotime($date));
    }

    /**
     * 指定毫秒后的时间（格式化 ：yyyy-MM-dd HH:mm:ss）
     */
    public static function formatAfterDate(int $ms): string
    {
        return self::formatDate(time() + intdiv($ms, 1000));
    }

    /**
     * 从集合里查询数据
     *
     * @param array $dataList 数据集合
     * @param string $prefix 前缀
     * @param string $keyword 关键字
     * @param int $start 起始位置 (-1代表查询所有)
     * @param int $size 获取条数
     * @param bool $sortType 排序类型（true=正序，false=反序）
     */
    public static function searchList(array $dataList, ?string $prefix, ?string $keyword, int $start, int $size, bool $sortType): array
    {
        if ($prefix === null) {
            $prefix = '';
        }
        if ($keyword === null) {
            $keyword = '';
        }
        // 挑选出所有符合条件的
        $list = [];
        foreach ($dataList as $key) {
            if (str_starts_with($key, $prefix) && str_contains($key, $keyword)) {
                $list[] = $key;
            }
        }
        // 取指定段数据
        return self::searchListResult($list, $start, $size, $sortType);
    }

    /**
     * 从集合里查询数据
     *
     * @param array $list 数据集合
     * @param int $start 起始位置
     * @param int $size 获取条数 (-1代表从start处一直取到末尾)
     * @param bool $sortType 排序类型（true=正序，false=反序）
     */
    private static function searchListResult(array $list, int $start, int $size, bool $sortType): array
    {
        // 如果是反序的话
        if (!$sortType) {
            $list = array_reverse($list);
        }
        // start 至少为0
        if ($start < 0) {
            $start = 0;
        }
        // size为-1时，代表一直取到末尾，否则取到 start + size
        $end = ($size === -1) ? count($list) : $start + $size;
        // 取出的数据放到新集合中
        $list2 = [];
        for ($i = $start; $i < $end; $i++) {
            // 如果已经取到 list 的末尾，则直接退出
            if ($i >= count($list)) {
                return $list2;
            }
            $list2[] = $list[$i];
        }
        return $list2;
    }

    /**
     * 字符串模糊匹配（* 通配符）
     * <p>example:
     * <p> user* user-add  --  true
     * <p> user* art-add   --  false
     */
    public static function vagueMatch(?string $patt, ?string $str): bool
    {
        // 两者均为 null 时，直接返回 true
        if ($patt === null && $str === null) {
            return true;
        }
        // 两者其一为 null 时，直接返回 false
        if ($patt === null || $str === null) {
            return false;
        }
        // 如果表达式不带有 * 号，则只需简单 equals 即可
        if (!str_contains($patt, '*')) {
            return $patt === $str;
        }
        // 深入匹配
        return self::vagueMatchMethod($patt, $str);
    }

    /**
     * 字符串模糊匹配（动态规划）
     */
    private static function vagueMatchMethod(string $pattern, string $str): bool
    {
        $m = strlen($str);
        $n = strlen($pattern);
        $dp = array_fill(0, $m + 1, array_fill(0, $n + 1, false));
        $dp[0][0] = true;
        for ($i = 1; $i <= $n; ++$i) {
            if ($pattern[$i - 1] === '*') {
                $dp[0][$i] = true;
            } else {
                break;
            }
        }
        for ($i = 1; $i <= $m; ++$i) {
            for ($j = 1; $j <= $n; ++$j) {
                if ($pattern[$j - 1] === '*') {
                    $dp[$i][$j] = $dp[$i][$j - 1] || $dp[$i - 1][$j];
                } elseif ($str[$i - 1] === $pattern[$j - 1]) {
                    $dp[$i][$j] = $dp[$i - 1][$j - 1];
                }
            }
        }
        return $dp[$m][$n];
    }

    /**
     * 将指定值转化为指定类型
     */
    public static function getValueByType(mixed $obj, string $type): mixed
    {
        // 如果 obj 为 null 或者本来就是 cs 类型
        if ($obj === null || (get_debug_type($obj) === $type)) {
            return $obj;
        }
        // 开始转换
        $obj2 = (string)$obj;
        $obj3 = match ($type) {
            'string' => $obj2,
            'int' => (int)$obj2,
            'long' => (int)$obj2,
            'float' => (float)$obj2,
            'double' => (float)$obj2,
            // 与 Java 版 Boolean.valueOf(obj2) 保持一致：仅当字符串等于 "true"（忽略大小写）时为 true
            'bool', 'boolean' => strtolower($obj2) === 'true',
            default => $obj,
        };
        return $obj3;
    }

    /**
     * 在 url 上拼接上 kv 参数并返回
     */
    public static function joinParam(?string $url, ?string $paramStr): ?string
    {
        // 如果参数为空, 直接返回
        if (self::isEmpty($paramStr)) {
            return $url;
        }
        if ($url === null) {
            $url = '';
        }
        $index = strrpos($url, '?');
        // ? 不存在
        if ($index === false) {
            return $url . '?' . $paramStr;
        }
        // ? 是最后一位
        if ($index === strlen($url) - 1) {
            return $url . $paramStr;
        }
        // ? 是其中一位
        if ($index < strlen($url) - 1) {
            $separatorChar = '&';
            if (substr($url, -1) !== $separatorChar && !str_starts_with($paramStr, $separatorChar)) {
                return $url . $separatorChar . $paramStr;
            }
            return $url . $paramStr;
        }
        return $url;
    }

    /**
     * 在 url 上拼接上 kv 参数并返回
     */
    public static function joinParamKv(?string $url, ?string $key, mixed $value): ?string
    {
        if (self::isEmpty($url) || self::isEmpty($key)) {
            return $url;
        }
        return self::joinParam($url, $key . '=' . ($value ?? 'null'));
    }

    /**
     * 在 url 上拼接锚参数（# 分隔）并返回
     */
    public static function joinSharpParam(?string $url, ?string $paramStr): ?string
    {
        // 如果参数为空, 直接返回
        if (self::isEmpty($paramStr)) {
            return $url;
        }
        if ($url === null) {
            $url = '';
        }
        $index = strrpos($url, '#');
        // # 不存在
        if ($index === false) {
            return $url . '#' . $paramStr;
        }
        // # 是最后一位
        if ($index === strlen($url) - 1) {
            return $url . $paramStr;
        }
        // # 是其中一位
        if ($index < strlen($url) - 1) {
            $separatorChar = '&';
            if (substr($url, -1) !== $separatorChar && !str_starts_with($paramStr, $separatorChar)) {
                return $url . $separatorChar . $paramStr;
            }
            return $url . $paramStr;
        }
        return $url;
    }

    /**
     * 在 url 上拼接锚参数（# 分隔）并返回
     */
    public static function joinSharpParamKv(?string $url, ?string $key, mixed $value): ?string
    {
        if (self::isEmpty($url) || self::isEmpty($key)) {
            return $url;
        }
        return self::joinSharpParam($url, $key . '=' . ($value ?? 'null'));
    }

    /**
     * 拼接两个 url
     * <p> 例如：url1=http://domain.cn，url2=/sso/auth，则返回：http://domain.cn/sso/auth </p>
     */
    public static function spliceTwoUrl(?string $url1, ?string $url2): ?string
    {
        // q1、任意一个为空，则直接返回另一个
        if ($url1 === null) {
            return $url2;
        }
        if ($url2 === null) {
            return $url1;
        }
        // q2、如果 url2 以 http 开头，将其视为一个完整地址
        if (str_starts_with($url2, 'http')) {
            return $url2;
        }
        // q3、将两个地址拼接在一起
        return $url1 . $url2;
    }

    /**
     * 将数组的所有元素使用逗号拼接在一起
     */
    public static function arrayJoin(?array $arr): string
    {
        if ($arr === null) {
            return '';
        }
        return implode(',', $arr);
    }

    /**
     * 使用正则表达式判断一个字符串是否为 URL
     */
    public static function isUrl(?string $str): bool
    {
        if (self::isEmpty($str)) {
            return false;
        }
        $pattern = str_replace('/', '\/', self::URL_REGEX);
        return (bool)preg_match('/\A' . $pattern . '\z/i', strtolower($str));
    }

    /**
     * URL 编码
     */
    public static function encodeUrl(string $url): string
    {
        try {
            return rawurlencode($url);
        } catch (\Exception $e) {
            throw new SaTokenException($e->getMessage(), SaErrorCode::CODE_12103);
        }
    }

    /**
     * URL 解码
     */
    public static function decoderUrl(string $url): string
    {
        try {
            return rawurldecode($url);
        } catch (\Exception $e) {
            throw new SaTokenException($e->getMessage(), SaErrorCode::CODE_12104);
        }
    }

    /**
     * 将指定字符串按照逗号分隔符转化为字符串集合
     */
    public static function convertStringToList(?string $str): array
    {
        $list = [];
        if (self::isEmpty($str)) {
            return $list;
        }
        foreach (explode(',', $str) as $s) {
            $s = trim($s);
            if (!self::isEmpty($s)) {
                $list[] = $s;
            }
        }
        return $list;
    }

    /**
     * 将指定字符串按照逗号分隔符转化为字符串数组
     */
    public static function convertStringToArray(?string $str): array
    {
        return self::convertStringToList((string)$str);
    }

    /**
     * 将指定集合按照逗号连接成一个字符串
     */
    public static function convertListToString(?array $list): string
    {
        if (self::isEmptyList($list)) {
            return '';
        }
        return implode(',', $list);
    }

    /**
     * 将日志等级从 String 格式转化为 int 格式
     */
    public static function translateLogLevelToInt(string $level): int
    {
        $levelInt = array_search($level, self::LOG_LEVEL_LIST, true);
        if ($levelInt === false || $levelInt <= 0) {
            $levelInt = 1;
        }
        return $levelInt;
    }

    /**
     * 将日志等级从 int 格式转化为 String 格式
     */
    public static function translateLogLevelToString(int $level): string
    {
        if ($level <= 0 || $level >= count(self::LOG_LEVEL_LIST)) {
            $level = 1;
        }
        return self::LOG_LEVEL_LIST[$level];
    }

    /**
     * 判断当前系统是否可以打印彩色日志
     */
    public static function isCanColorLog(): bool
    {
        $term = getenv('TERM');
        $cli = PHP_SAPI === 'cli';
        // CLI + 无 TERM 或 有 TERM，一般可打印彩色日志
        return $cli && !str_contains(strtolower(PHP_OS), 'win');
    }

    /**
     * list1 是否完全包含 list2 中所有元素
     */
    public static function list1ContainList2AllElement(?array $list1, ?array $list2): bool
    {
        if (self::isEmptyList($list2)) {
            return true;
        }
        if (self::isEmptyList($list1)) {
            return false;
        }
        foreach ($list2 as $str) {
            if (!in_array($str, $list1, true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * list1 是否包含 list2 中任意一个元素
     */
    public static function list1ContainList2AnyElement(?array $list1, ?array $list2): bool
    {
        if (self::isEmptyList($list1) || self::isEmptyList($list2)) {
            return false;
        }
        foreach ($list2 as $str) {
            if (in_array($str, $list1, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 从 list1 中剔除 list2 所包含的元素 （克隆副本操作，不影响 list1）
     */
    public static function list1RemoveByList2(?array $list1, ?array $list2): ?array
    {
        if ($list1 === null) {
            return null;
        }
        if (self::isEmptyList($list1) || self::isEmptyList($list2)) {
            return array_values($list1);
        }
        return array_values(array_diff($list1, $list2));
    }

    /**
     * 检查字符串是否包含非可打印 ASCII 字符
     */
    public static function hasNonPrintableASCII(?string $str): bool
    {
        if ($str === null) {
            return false;
        }
        $len = strlen($str);
        for ($i = 0; $i < $len; $i++) {
            $c = ord($str[$i]);
            if (($c <= 31) || ($c === 127)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 将 value 转化为 String，如果 value 为 null，则返回空字符串
     */
    public static function valueToString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        return (string)$value;
    }
}
