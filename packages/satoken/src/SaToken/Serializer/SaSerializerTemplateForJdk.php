<?php

namespace SaToken\Serializer;

/**
 * 基于 JDK 风格序列化的实现（使用 PHP serialize/unserialize）
 *
 * <p> 可以完整保存对象的类型信息，但跨语言互读性较差 </p>
 *
 * @author click33
 * @since 1.40.0
 */
class SaSerializerTemplateForJdk implements SaSerializerTemplate
{
    public function objectToString(mixed $obj): string
    {
        return serialize($obj);
    }

    public function stringToObject(string $str): mixed
    {
        return unserialize($str);
    }

    public function stringToObjectByType(string $str, string $type): mixed
    {
        $obj = unserialize($str);
        if ($obj !== null && !($obj instanceof $type)) {
            return null;
        }
        return $obj;
    }
}
