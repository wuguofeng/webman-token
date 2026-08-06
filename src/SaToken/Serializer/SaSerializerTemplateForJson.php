<?php

namespace SaToken\Serializer;

use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use SaToken\SaManager;
use SaToken\Session\SaSession;
use SaToken\Session\SaTerminalInfo;

/**
 * 基于 JSON 的序列化实现
 *
 * <p>
 *     将对象先转为 Map（去除类型信息）再转为 json 字符串存储，可以保证数据在不同语言间互读。
 *     反序列化对象时，需借助 SaSerializerTemplate::stringToObjectByType 提供的类型信息完成对象重建。
 * </p>
 *
 * @author click33
 * @since 1.40.0
 */
class SaSerializerTemplateForJson implements SaSerializerTemplate
{
    public function objectToString(mixed $obj): string
    {
        return SaManager::getSaJsonTemplate()->objectToJson($obj);
    }

    public function stringToObject(string $str): mixed
    {
        return SaManager::getSaJsonTemplate()->jsonToObject($str);
    }

    public function stringToObjectByType(string $str, string $type): mixed
    {
        $data = json_decode($str, true);
        if (!is_array($data)) {
            return null;
        }
        return $this->hydrateObject($data, $type);
    }

    /**
     * 将一个数组重建为指定类型的对象（反射 + 递归赋值）
     */
    protected function hydrateObject(array $data, string $type): object
    {
        $ref = new ReflectionClass($type);
        $obj = $ref->newInstanceWithoutConstructor();
        foreach ($ref->getProperties(ReflectionProperty::IS_PUBLIC) as $prop) {
            $name = $prop->getName();
            if (!array_key_exists($name, $data)) {
                continue;
            }
            $value = $data[$name];
            $pt = $prop->getType();
            if ($pt instanceof ReflectionNamedType && !$pt->isBuiltin() && is_array($value)) {
                $obj->$name = $this->hydrateObject($value, $pt->getName());
            } else {
                $obj->$name = $value;
            }
        }
        // 特殊处理：SaSession 中的对象集合字段
        if ($obj instanceof SaSession) {
            $obj->dataMap = $obj->dataMap ?? [];
            $terminalList = $obj->terminalList;
            if (is_array($terminalList)) {
                $obj->terminalList = array_map(
                    fn($item) => is_array($item) ? $this->hydrateObject($item, SaTerminalInfo::class) : $item,
                    $terminalList
                );
            } else {
                $obj->terminalList = [];
            }
        }
        return $obj;
    }
}
