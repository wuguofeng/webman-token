<?php

namespace SaToken\Application;

/**
 * 存取值接口
 *
 * @author click33
 * @since 1.10.0
 */
interface SaSetValueInterface
{
    /**
     * 取值
     */
    public function get(string $key): mixed;

    /**
     * 写值
     */
    public function set(string $key, mixed $value): mixed;

    /**
     * 写值（只有在此 key 原本无值的情况下才会写入）
     */
    public function setByNull(string $key, mixed $value): mixed;

    /**
     * 删值
     */
    public function delete(string $key): mixed;
}
