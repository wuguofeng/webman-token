<?php

namespace SaToken\Context\Model;

use SaToken\Application\SaSetValueInterface;

/**
 * 会话存储接口（一次会话作用域内的存取数据）
 *
 * <p> 在 webman 中，此接口对应 webman 的 support\Context（协程安全） </p>
 *
 * @author click33
 * @since 1.10.0
 */
interface SaStorage extends SaSetValueInterface
{
    /**
     * 获取底层源对象（可能是 Request、Context 等）
     */
    public function getSource(): mixed;

    public function get(string $key): mixed;

    public function set(string $key, mixed $value): mixed;

    public function delete(string $key): mixed;
}
