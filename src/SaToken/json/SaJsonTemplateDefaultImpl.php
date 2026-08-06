<?php

namespace SaToken\Json;

use SaToken\Exception\SaJsonConvertException;

/**
 * JSON 转换器默认实现（基于 PHP json 扩展）
 *
 * @author click33
 * @since 1.19.0
 */
class SaJsonTemplateDefaultImpl implements SaJsonTemplate
{
    public function objectToJson(mixed $obj): string
    {
        $json = json_encode($obj, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new SaJsonConvertException('对象序列化为 Json 字符串失败: ' . json_last_error_msg());
        }
        return $json;
    }

    public function jsonToObject(string $jsonStr): mixed
    {
        return json_decode($jsonStr, true);
    }

    public function jsonToMap(string $jsonStr): array
    {
        $obj = json_decode($jsonStr, true);
        if (!is_array($obj)) {
            throw new SaJsonConvertException('Json 字符串反序列化为 Map 失败');
        }
        return $obj;
    }
}
