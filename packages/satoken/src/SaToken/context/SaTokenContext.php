<?php

namespace SaToken\Context;

use SaToken\Context\Model\SaRequest;
use SaToken\Context\Model\SaResponse;
use SaToken\Context\Model\SaStorage;

/**
 * Sa-Token 上下文处理器接口
 *
 * <p> 对接不同框架的请求/响应/存储对象，使 Sa-Token 核心与具体框架解耦 </p>
 *
 * @author click33
 * @since 1.10.0
 */
interface SaTokenContext
{
    /**
     * 设置当前上下文（请求、响应、存储）
     */
    public function setContext(SaRequest $req, SaResponse $res, SaStorage $stg): void;

    /**
     * 清除当前上下文
     */
    public function clearContext(): void;

    /**
     * 判断当前上下文是否可用
     */
    public function isValid(): bool;

    /**
     * 获取当前请求
     */
    public function getRequest(): SaRequest;

    /**
     * 获取当前响应
     */
    public function getResponse(): SaResponse;

    /**
     * 获取当前存储
     */
    public function getStorage(): SaStorage;
}
