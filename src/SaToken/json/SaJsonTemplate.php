<?php

namespace SaToken\Json;

/**
 * JSON 转换器接口
 *
 * @author click33
 * @since 1.19.0
 */
interface SaJsonTemplate
{
    /**
     * 序列化：对象 → json 字符串
     */
    public function objectToJson(mixed $obj): string;

    /**
     * 反序列化：json 字符串 → 对象
     */
    public function jsonToObject(string $jsonStr): mixed;

    /**
     * 反序列化：json 字符串 → Map
     */
    public function jsonToMap(string $jsonStr): array;
}
