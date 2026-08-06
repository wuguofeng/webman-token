<?php

namespace SaToken\Context;

use SaToken\Context\Model\SaRequest;
use SaToken\Context\Model\SaResponse;
use SaToken\Context\Model\SaStorage;

/**
 * 上下文处理器实现 [ ThreadLocal 模式 ]
 *
 * <p> 在纯 PHP（非协程）环境下，使用静态变量存储当前请求上下文 </p>
 * <p> 在 webman 等协程环境下，请使用基于 support\Context 的实现（见 satoken/webman 包） </p>
 *
 * @author click33
 * @since 1.10.0
 */
class SaTokenContextForThreadLocal implements SaTokenContext
{
    /**
     * 当前请求上下文模型盒
     */
    protected static ?SaTokenContextModelBox $box = null;

    public function setContext(SaRequest $req, SaResponse $res, SaStorage $stg): void
    {
        static::$box = new SaTokenContextModelBox($req, $res, $stg);
    }

    public function clearContext(): void
    {
        static::$box = null;
    }

    public function isValid(): bool
    {
        return static::$box !== null;
    }

    public function getRequest(): SaRequest
    {
        return static::$box->getRequest();
    }

    public function getResponse(): SaResponse
    {
        return static::$box->getResponse();
    }

    public function getStorage(): SaStorage
    {
        return static::$box->getStorage();
    }
}
