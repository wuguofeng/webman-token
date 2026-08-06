<?php

namespace SaToken\Http;

/**
 * Sa-Token HTTP 请求接口
 *
 * <p> 集成 SSO、OAuth2 等模块时，需要依赖此接口发起 HTTP 请求（需根据项目环境自行实现） </p>
 *
 * @author click33
 * @since 1.37.0
 */
interface SaHttpTemplate
{
    /**
     * 发起 get 请求
     */
    public function get(string $url): string;

    /**
     * 发起 post 请求（form-data 格式）
     */
    public function postByFormData(string $url, array $params): string;
}
