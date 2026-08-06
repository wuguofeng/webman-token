<?php

namespace SaToken\Context\Mock;

use SaToken\Context\SaTokenContext;
use SaToken\Context\SaTokenContextModelBox;
use SaToken\Context\Model\SaRequest;
use SaToken\Context\Model\SaResponse;
use SaToken\Context\Model\SaStorage;

/**
 * 上下文处理器 Mock 实现（测试、非 Web 环境下使用）
 *
 * @author click33
 * @since 1.10.0
 */
class SaTokenContextForMock implements SaTokenContext
{
    protected static ?SaTokenContextModelBox $box = null;

    public static function getInstance(): static
    {
        return new static();
    }

    public static function setRequestObject(SaRequest $request): void
    {
        $box = static::$box ?? new SaTokenContextModelBox(
            new SaRequestForMock(),
            new SaResponseForMock(),
            new SaStorageForMock()
        );
        $box->setRequest($request);
        static::$box = $box;
    }

    public static function setResponseObject(SaResponse $response): void
    {
        $box = static::$box ?? new SaTokenContextModelBox(
            new SaRequestForMock(),
            new SaResponseForMock(),
            new SaStorageForMock()
        );
        $box->setResponse($response);
        static::$box = $box;
    }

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
