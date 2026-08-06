<?php

namespace SaToken\Context;

use SaToken\Error\SaErrorCode;
use SaToken\Exception\SaTokenContextException;

/**
 * 上下文处理器默认实现 [ 未集成任何框架时的兜底实现 ]
 *
 * <p> 未集成框架时（如纯函数、定时任务），调用任何需要上下文的 API 都会抛出异常 </p>
 *
 * @author click33
 * @since 1.10.0
 */
class SaTokenContextDefaultImpl implements SaTokenContext
{
    public function setContext(\SaToken\Context\Model\SaRequest $req, \SaToken\Context\Model\SaResponse $res, \SaToken\Context\Model\SaStorage $stg): void
    {
    }

    public function clearContext(): void
    {
    }

    public function isValid(): bool
    {
        return false;
    }

    public function getRequest(): \SaToken\Context\Model\SaRequest
    {
        throw new SaTokenContextException('未能获取有效的上下文，请确认是否已集成 webman 等 Web 框架', SaErrorCode::CODE_10002);
    }

    public function getResponse(): \SaToken\Context\Model\SaResponse
    {
        throw new SaTokenContextException('未能获取有效的上下文，请确认是否已集成 webman 等 Web 框架', SaErrorCode::CODE_10002);
    }

    public function getStorage(): \SaToken\Context\Model\SaStorage
    {
        throw new SaTokenContextException('未能获取有效的上下文，请确认是否已集成 webman 等 Web 框架', SaErrorCode::CODE_10002);
    }
}
