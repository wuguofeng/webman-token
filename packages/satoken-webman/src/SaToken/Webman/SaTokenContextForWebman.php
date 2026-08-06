<?php

namespace SaToken\Webman;

use SaToken\Context\Model\SaRequest;
use SaToken\Context\Model\SaResponse;
use SaToken\Context\Model\SaStorage;
use SaToken\Context\SaTokenContext;
use SaToken\Context\SaTokenContextModelBox;
use support\Context;

/**
 * 上下文处理器 webman 实现 [ 协程安全 ]
 *
 * <p> 基于 webman 的 support\Context（workerman 协程感知），在不同协程间隔离请求上下文 </p>
 *
 * @author click33
 * @since 1.10.0
 */
class SaTokenContextForWebman implements SaTokenContext
{
    protected const string BOX_KEY = 'sa-token-webman.context.box';

    public function setContext(SaRequest $req, SaResponse $res, SaStorage $stg): void
    {
        Context::set(self::BOX_KEY, new SaTokenContextModelBox($req, $res, $stg));
    }

    public function clearContext(): void
    {
        Context::set(self::BOX_KEY, null);
    }

    public function isValid(): bool
    {
        return Context::has(self::BOX_KEY) && Context::get(self::BOX_KEY) !== null;
    }

    public function getRequest(): SaRequest
    {
        return $this->getBox()->getRequest();
    }

    public function getResponse(): SaResponse
    {
        return $this->getBox()->getResponse();
    }

    public function getStorage(): SaStorage
    {
        return $this->getBox()->getStorage();
    }

    protected function getBox(): SaTokenContextModelBox
    {
        $box = Context::get(self::BOX_KEY);
        if (!$box instanceof SaTokenContextModelBox) {
            throw new \SaToken\Exception\SaTokenContextException(
                '未能获取有效的上下文，请确认是否已通过 SaTokenMiddleware 中间件',
                \SaToken\Error\SaErrorCode::CODE_10002
            );
        }
        return $box;
    }
}
