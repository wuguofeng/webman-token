<?php

namespace SaToken\Http;

use SaToken\Error\SaErrorCode;
use SaToken\Exception\NotImplException;

/**
 * Sa-Token HTTP 请求默认实现（默认不实现，集成 SSO 等模块时请自行替换）
 *
 * @author click33
 * @since 1.37.0
 */
class SaHttpTemplateDefaultImpl implements SaHttpTemplate
{
    public const string ERROR_MESSAGE = 'HTTP 请求处理器未实现';

    public function get(string $url): string
    {
        throw (new NotImplException(self::ERROR_MESSAGE))->setCode(SaErrorCode::CODE_10004);
    }

    public function postByFormData(string $url, array $params): string
    {
        throw (new NotImplException(self::ERROR_MESSAGE))->setCode(SaErrorCode::CODE_10004);
    }
}
