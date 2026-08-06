<?php

namespace SaToken\Context\Mock;

use SaToken\Context\SaTokenContext;
use SaToken\SaManager;

/**
 * Sa-Token 上下文 Mock 工具类（测试、非 Web 环境下使用）
 *
 * <p> 在测试或非 Web 环境中，通过此类快速初始化上下文，以便调用 StpUtil 等需要上下文的 API </p>
 *
 * @author click33
 * @since 1.10.0
 */
final class SaTokenContextMockUtil
{
    private function __construct()
    {
    }

    /**
     * 切换上下文为 Mock 实现，并初始化一套新的请求/响应/存储
     */
    public static function init(): void
    {
        $context = new SaTokenContextForMock();
        $context->setContext(new SaRequestForMock(), new SaResponseForMock(), new SaStorageForMock());
        SaManager::setSaTokenContext($context);
    }

    /**
     * 切换上下文为 Mock 实现，并使用已有的请求/响应/存储
     */
    public static function setContext(SaTokenContext $context): void
    {
        SaManager::setSaTokenContext($context);
    }
}
