<?php

namespace SaToken\Util;

/**
 * Sa-Token 常量类
 *
 * @author click33
 * @since 1.8.0
 */
final class SaTokenConsts
{
    private function __construct()
    {
    }

    // ------------------ Sa-Token 版本信息

    /** Sa-Token 当前版本号 */
    public const string VERSION_NO = 'v1.45.0';

    /** Sa-Token 开源地址 Gitee */
    public const string GITEE_URL = 'https://gitee.com/dromara/sa-token';

    /** Sa-Token 开源地址 GitHub */
    public const string GITHUB_URL = 'https://github.com/dromara/sa-token';

    /** Sa-Token 开发文档地址 */
    public const string DEV_DOC_URL = 'https://sa-token.cc';

    // ------------------ 常量 key 标记

    /** 常量 key 标记: 如果 token 为本次请求新创建的，则以此字符串为 key 存储在当前请求 str 中 */
    public const string JUST_CREATED = 'JUST_CREATED_';

    /** 常量 key 标记: 如果 token 为本次请求新创建的，则以此字符串为 key 存储在当前 request 中（不拼接前缀，纯Token） */
    public const string JUST_CREATED_NOT_PREFIX = 'JUST_CREATED_NOT_PREFIX_';

    /** 常量 key 标记: 如果本次请求已经验证过 activeTimeout, 则以此 key 在 storage 中做一个标记 */
    public const string TOKEN_ACTIVE_TIMEOUT_CHECKED_KEY = 'TOKEN_ACTIVE_TIMEOUT_CHECKED_KEY_';

    /** 常量 key 标记: 在登录时，默认使用的设备类型 */
    public const string DEFAULT_LOGIN_DEVICE_TYPE = 'DEF';

    /** 常量 key 标记: 在封禁账号时，默认封禁的服务类型 */
    public const string DEFAULT_DISABLE_SERVICE = 'login';

    /** 常量 key 标记: 在封禁账号时，默认封禁的等级 */
    public const int DEFAULT_DISABLE_LEVEL = 1;

    /** 常量 key 标记: 在封禁账号时，可使用的最小封禁级别 */
    public const int MIN_DISABLE_LEVEL = 1;

    /** 常量 key 标记: 账号封禁级别，表示未被封禁 */
    public const int NOT_DISABLE_LEVEL = -2;

    /** 常量 key 标记: 在进行临时身份切换时使用的 key */
    public const string SWITCH_TO_SAVE_KEY = 'SWITCH_TO_SAVE_KEY_';

    /** 常量 key 标记: 在进行 Token 二级认证时，写入的 value 值 */
    public const string SAFE_AUTH_SAVE_VALUE = 'SAFE_AUTH_SAVE_VALUE';

    /** 常量 key 标记: 在进行 Token 二级验证时，默认的业务类型 */
    public const string DEFAULT_SAFE_AUTH_SERVICE = 'important';

    // ------------------ token-style 相关

    /** Token风格: uuid */
    public const string TOKEN_STYLE_UUID = 'uuid';

    /** Token风格: 简单uuid (不带下划线) */
    public const string TOKEN_STYLE_SIMPLE_UUID = 'simple-uuid';

    /** Token风格: 32位随机字符串 */
    public const string TOKEN_STYLE_RANDOM_32 = 'random-32';

    /** Token风格: 64位随机字符串 */
    public const string TOKEN_STYLE_RANDOM_64 = 'random-64';

    /** Token风格: 128位随机字符串 */
    public const string TOKEN_STYLE_RANDOM_128 = 'random-128';

    /** Token风格: tik风格 (2_14_16) */
    public const string TOKEN_STYLE_TIK = 'tik';

    // ------------------ SaSession 的类型

    /** SaSession 的类型: Account-Session */
    public const string SESSION_TYPE__ACCOUNT = 'Account-Session';

    /** SaSession 的类型: Token-Session */
    public const string SESSION_TYPE__TOKEN = 'Token-Session';

    /** SaSession 的类型: Anon-Token-Session */
    public const string SESSION_TYPE__ANON = 'Anon-Token-Session';

    /** SaSession 的类型: Custom-Session */
    public const string SESSION_TYPE__CUSTOM = 'Custom-Session';

    // ------------------ 其它

    /** 连接 Token 前缀和 Token 值的字符 */
    public const string TOKEN_CONNECTOR_CHAT = ' ';

    /** Content-Type  key */
    public const string CONTENT_TYPE_KEY = 'Content-Type';

    /** Content-Type  text/plain; charset=utf-8 */
    public const string CONTENT_TYPE_TEXT_PLAIN = 'text/plain; charset=utf-8';

    /** Content-Type  application/json;charset=UTF-8 */
    public const string CONTENT_TYPE_APPLICATION_JSON = 'application/json;charset=UTF-8';
}
