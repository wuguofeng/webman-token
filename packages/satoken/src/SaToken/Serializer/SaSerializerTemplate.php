<?php

namespace SaToken\Serializer;

/**
 * Sa-Token 序列化器接口
 *
 * <p>
 *     Sa-Token 框架对 Session 数据的存储，都是基于字符串的
 *     （即使你使用的是 Redis，Session 数据在存入 Redis 之前也是先要序列化为字符串的）
 * </p>
 *
 * <p>
 *     此接口的作用，就是方便你更换不同的序列化策略（比如：json 序列化、JDK 序列化、特定格式序列化）
 * </p>
 *
 * @author click33
 * @since 1.40.0
 */
interface SaSerializerTemplate
{
    /**
     * 序列化：对象 → 字符串
     */
    public function objectToString(mixed $obj): string;

    /**
     * 反序列化：字符串 → 对象
     */
    public function stringToObject(string $str): mixed;

    /**
     * 反序列化：字符串 → 指定类型的对象
     *
     * <p> JSON 等丢失类型信息的序列化方案，需要借助类型信息重建对象（如 SaSession） </p>
     */
    public function stringToObjectByType(string $str, string $type): mixed;
}
