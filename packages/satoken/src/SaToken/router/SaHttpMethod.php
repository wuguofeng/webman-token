<?php

namespace SaToken\Router;

use SaToken\Error\SaErrorCode;
use SaToken\Exception\SaTokenException;

/**
 * Http 请求各种请求类型的枚举表示
 *
 * @author click33
 * @since 1.27.0
 */
enum SaHttpMethod
{
    case GET;
    case HEAD;
    case POST;
    case PUT;
    case PATCH;
    case DELETE;
    case OPTIONS;
    case TRACE;
    case CONNECT;

    /**
     * 代表全部请求方式
     */
    case ALL;

    /**
     * String 转 enum
     */
    public static function toEnum(?string $method): SaHttpMethod
    {
        if ($method === null) {
            throw (new SaTokenException('Method 不可以是 null'))->setCode(SaErrorCode::CODE_10321);
        }
        $map = [
            'GET' => self::GET,
            'HEAD' => self::HEAD,
            'POST' => self::POST,
            'PUT' => self::PUT,
            'PATCH' => self::PATCH,
            'DELETE' => self::DELETE,
            'OPTIONS' => self::OPTIONS,
            'TRACE' => self::TRACE,
            'CONNECT' => self::CONNECT,
            'ALL' => self::ALL,
        ];
        $reqMethod = $map[strtoupper($method)] ?? null;
        if ($reqMethod === null) {
            throw (new SaTokenException('无效Method：' . $method))->setCode(SaErrorCode::CODE_10321);
        }
        return $reqMethod;
    }

    /**
     * String[] 转 enum[]
     */
    public static function toEnumArray(array $methods): array
    {
        $arr = [];
        foreach ($methods as $method) {
            $arr[] = self::toEnum($method);
        }
        return $arr;
    }
}
