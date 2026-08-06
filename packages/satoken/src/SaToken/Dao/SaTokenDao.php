<?php

namespace SaToken\Dao;

use SaToken\Session\SaSession;

/**
 * Sa-Token 持久层接口
 *
 * <p>
 *     此接口的不同实现类可将数据存储至不同位置，如：内存 Map、Redis 等等。
 *     如果你要自定义数据存储策略，也需通过实现此接口来完成。
 * </p>
 *
 * @author click33
 * @since 1.10.0
 */
interface SaTokenDao
{
    /** 常量，表示一个 key 永不过期 （在一个 key 被标注为永远不过期时返回此值） */
    public const int NEVER_EXPIRE = -1;

    /** 常量，表示系统中不存在这个缓存（在对不存在的 key 获取剩余存活时间时返回此值） */
    public const int NOT_VALUE_EXPIRE = -2;

    // --------------------- 字符串读写 ---------------------

    /**
     * 获取 value，如无返空
     */
    public function get(string $key): ?string;

    /**
     * 写入 value，并设定存活时间（单位: 秒）
     *
     * @param string $key 键名称
     * @param string $value 值
     * @param int $timeout 数据有效期（值大于0时限时存储，值=-1时永久存储，值=0或小于等于-2时不存储）
     */
    public function set(string $key, string $value, int $timeout): void;

    /**
     * 更新 value （过期时间不变）
     */
    public function update(string $key, string $value): void;

    /**
     * 删除 value
     */
    public function delete(string $key): void;

    /**
     * 获取 value 的剩余存活时间（单位: 秒）
     */
    public function getTimeout(string $key): int;

    /**
     * 修改 value 的剩余存活时间（单位: 秒）
     */
    public function updateTimeout(string $key, int $timeout): void;

    // --------------------- 对象读写 ---------------------

    /**
     * 获取 Object，如无返空
     */
    public function getObject(string $key): mixed;

    /**
     * 获取 Object，并指定其类型（供反序列化时重建对象使用，如 SaSession）
     */
    public function getObjectByType(string $key, string $classType): mixed;

    /**
     * 写入 Object，并设定存活时间 （单位: 秒）
     *
     * @param string $key 键名称
     * @param mixed $object 值
     * @param int $timeout 存活时间（值大于0时限时存储，值=-1时永久存储，值=0或小于等于-2时不存储）
     */
    public function setObject(string $key, mixed $object, int $timeout): void;

    /**
     * 更新 Object （过期时间不变）
     */
    public function updateObject(string $key, mixed $object): void;

    /**
     * 删除 Object
     */
    public function deleteObject(string $key): void;

    /**
     * 获取 Object 的剩余存活时间 （单位: 秒）
     */
    public function getObjectTimeout(string $key): int;

    /**
     * 修改 Object 的剩余存活时间（单位: 秒）
     */
    public function updateObjectTimeout(string $key, int $timeout): void;

    // --------------------- SaSession 读写 （默认复用 Object 读写方法） ---------------------

    /**
     * 获取 SaSession，如无返空
     */
    public function getSession(string $sessionId): ?SaSession;

    /**
     * 写入 SaSession，并设定存活时间（单位: 秒）
     */
    public function setSession(SaSession $session, int $timeout): void;

    /**
     * 更新 SaSession
     */
    public function updateSession(SaSession $session): void;

    /**
     * 删除 SaSession
     */
    public function deleteSession(string $sessionId): void;

    /**
     * 获取 SaSession 剩余存活时间（单位: 秒）
     */
    public function getSessionTimeout(string $sessionId): int;

    /**
     * 修改 SaSession 剩余存活时间（单位: 秒）
     */
    public function updateSessionTimeout(string $sessionId, int $timeout): void;

    // --------------------- 会话管理 ---------------------

    /**
     * 搜索数据
     *
     * @param string $prefix 前缀
     * @param string $keyword 关键字
     * @param int $start 开始处索引
     * @param int $size 获取数量 (-1代表从 start 处一直取到末尾)
     * @param bool $sortType 排序类型（true=正序，false=反序）
     */
    public function searchData(string $prefix, string $keyword, int $start, int $size, bool $sortType): array;

    // --------------------- 生命周期 ---------------------

    /**
     * 当此 SaTokenDao 实例被装载时触发
     */
    public function init(): void;

    /**
     * 当此 SaTokenDao 实例被卸载时触发
     */
    public function destroy(): void;
}
