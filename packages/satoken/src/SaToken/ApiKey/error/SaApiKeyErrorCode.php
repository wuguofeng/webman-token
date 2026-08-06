<?php

namespace SaToken\ApiKey\Error;

/**
 * 定义 sa-token-apikey 模块所有异常细分状态码
 *
 * @author click33
 * @since 1.43.0
 */
interface SaApiKeyErrorCode
{
    /** 无效 API Key */
    public const int CODE_12301 = 12301;

    /** API Key 已过期 */
    public const int CODE_12302 = 12302;

    /** API Key 已被禁用 */
    public const int CODE_12303 = 12303;

    /** API Key 字段自检未通过 */
    public const int CODE_12304 = 12304;

    /** 未开启索引记录功能却调用了相关 API */
    public const int CODE_12305 = 12305;

    /** API Key 不具有指定 Scope */
    public const int CODE_12311 = 12311;

    /** API Key 不属于指定用户 */
    public const int CODE_12312 = 12312;
}
