<?php

namespace SaToken\Context;

use SaToken\Application\SaApplication;
use SaToken\Context\Model\SaRequest;
use SaToken\Context\Model\SaResponse;
use SaToken\Context\Model\SaStorage;
use SaToken\SaManager;

/**
 * 持有全局上下文对象（SaTokenContext）的代理类
 *
 * <p> 一般无需关注此类，直接使用 SaManager.getSaTokenContext() 即可 </p>
 *
 * @author click33
 * @since 1.18.0
 */
final class SaHolder
{
    private function __construct()
    {
    }

    public static function getContext(): SaTokenContext
    {
        return SaManager::getSaTokenContext();
    }

    public static function getRequest(): SaRequest
    {
        return SaManager::getSaTokenContext()->getRequest();
    }

    public static function getResponse(): SaResponse
    {
        return SaManager::getSaTokenContext()->getResponse();
    }

    public static function getStorage(): SaStorage
    {
        return SaManager::getSaTokenContext()->getStorage();
    }

    public static function getApplication(): SaApplication
    {
        return SaApplication::getDefaultInstance();
    }
}
