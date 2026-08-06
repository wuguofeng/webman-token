<?php

namespace SaToken\Context;

use SaToken\Context\Model\SaRequest;
use SaToken\Context\Model\SaResponse;
use SaToken\Context\Model\SaStorage;

/**
 * 上下文模型盒，用于装载一次请求生命周期内的 请求/响应/存储 对象
 *
 * @author click33
 * @since 1.42.0
 */
class SaTokenContextModelBox
{
    private SaRequest $request;
    private SaResponse $response;
    private SaStorage $storage;

    public function __construct(SaRequest $request, SaResponse $response, SaStorage $storage)
    {
        $this->request = $request;
        $this->response = $response;
        $this->storage = $storage;
    }

    public function getRequest(): SaRequest
    {
        return $this->request;
    }

    public function setRequest(SaRequest $request): void
    {
        $this->request = $request;
    }

    public function getResponse(): SaResponse
    {
        return $this->response;
    }

    public function setResponse(SaResponse $response): void
    {
        $this->response = $response;
    }

    public function getStorage(): SaStorage
    {
        return $this->storage;
    }

    public function setStorage(SaStorage $storage): void
    {
        $this->storage = $storage;
    }
}
