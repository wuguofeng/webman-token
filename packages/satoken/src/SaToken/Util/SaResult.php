<?php

namespace SaToken\Util;

use SaToken\SaManager;

/**
 * 对请求接口返回 Json 格式数据的简易封装。
 *
 * <p>
 *     所有预留字段：<br>
 *     code = 状态码 <br>
 *     msg  = 描述信息 <br>
 *     data = 携带对象 <br>
 * </p>
 *
 * @author click33
 * @since 1.22.0
 */
class SaResult implements \JsonSerializable
{
    // 预定的状态码
    public const int CODE_SUCCESS = 200;
    public const int CODE_ERROR = 500;
    public const int CODE_NOT_PERMISSION = 403;
    public const int CODE_NOT_LOGIN = 401;

    private array $dataMap = [];

    public function __construct(?int $code = null, ?string $msg = null, mixed $data = null, ?array $map = null)
    {
        if ($map !== null) {
            $this->setMap($map);
        } else {
            if ($code !== null) {
                $this->setCode($code);
            }
            $this->setMsg($msg);
            $this->setData($data);
        }
    }

    public function getCode(): ?int
    {
        return $this->dataMap['code'] ?? null;
    }

    public function getMsg(): ?string
    {
        return $this->dataMap['msg'] ?? null;
    }

    public function getData(): mixed
    {
        return $this->dataMap['data'] ?? null;
    }

    public function setCode(int $code): static
    {
        $this->dataMap['code'] = $code;
        return $this;
    }

    public function setMsg(?string $msg): static
    {
        $this->dataMap['msg'] = $msg;
        return $this;
    }

    public function setData(mixed $data): static
    {
        $this->dataMap['data'] = $data;
        return $this;
    }

    /**
     * 写入一个值 自定义key, 连缀风格
     */
    public function set(string $key, mixed $data): static
    {
        $this->dataMap[$key] = $data;
        return $this;
    }

    /**
     * 读取一个值 自定义key
     */
    public function get(string $key): mixed
    {
        return $this->dataMap[$key] ?? null;
    }

    /**
     * 读取一个值 自定义key，key 不存在时返回默认值
     */
    public function getOrDefault(string $key, mixed $default): mixed
    {
        return array_key_exists($key, $this->dataMap) ? $this->dataMap[$key] : $default;
    }

    /**
     * 写入一个 Map, 连缀风格
     */
    public function setMap(?array $map): static
    {
        if ($map !== null) {
            foreach ($map as $key => $value) {
                $this->dataMap[$key] = $value;
            }
        }
        return $this;
    }

    /**
     * 写入一个 json 字符串, 连缀风格
     */
    public function setJsonString(string $jsonString): static
    {
        return $this->setMap(SaManager::getSaJsonTemplate()->jsonToMap($jsonString));
    }

    /**
     * 移除默认属性（code、msg、data）, 连缀风格
     */
    public function removeDefaultFields(): static
    {
        unset($this->dataMap['code'], $this->dataMap['msg'], $this->dataMap['data']);
        return $this;
    }

    /**
     * 移除非默认属性（code、msg、data）, 连缀风格
     */
    public function removeNonDefaultFields(): static
    {
        foreach ($this->dataMap as $key => $value) {
            if (!in_array($key, ['code', 'msg', 'data'], true)) {
                unset($this->dataMap[$key]);
            }
        }
        return $this;
    }

    /**
     * 返回全部数据
     */
    public function getDataMap(): array
    {
        return $this->dataMap;
    }

    public function jsonSerialize(): mixed
    {
        return $this->dataMap;
    }

    public function __toString(): string
    {
        return json_encode($this->dataMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    // ============================  静态方法快速构建  ==================================

    public static function ok(?string $msg = 'ok'): static
    {
        return new static(self::CODE_SUCCESS, $msg, null);
    }

    public static function code(int $code): static
    {
        return new static($code, null, null);
    }

    public static function data(mixed $data): static
    {
        return new static(self::CODE_SUCCESS, 'ok', $data);
    }

    public static function error(?string $msg = 'error'): static
    {
        return new static(self::CODE_ERROR, $msg, null);
    }

    public static function notLogin(): static
    {
        return new static(self::CODE_NOT_LOGIN, 'not login', null);
    }

    public static function notPermission(): static
    {
        return new static(self::CODE_NOT_PERMISSION, 'not permission', null);
    }

    public static function empty(): static
    {
        return new static();
    }
}
