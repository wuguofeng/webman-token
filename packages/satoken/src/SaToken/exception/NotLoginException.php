<?php

namespace SaToken\Exception;

use SaToken\Util\SaFoxUtil;

/**
 * 一个异常：代表会话未能通过登录认证校验
 *
 * @author click33
 * @since 1.10.0
 */
class NotLoginException extends SaTokenException
{
    // ------------------- 异常类型常量  --------------------

    /** 表示未能读取到有效 token */
    public const string NOT_TOKEN = '-1';
    public const string NOT_TOKEN_MESSAGE = '未能读取到有效 token';

    /** 表示 token 无效 */
    public const string INVALID_TOKEN = '-2';
    public const string INVALID_TOKEN_MESSAGE = 'token 无效';

    /** 表示 token 已过期 */
    public const string TOKEN_TIMEOUT = '-3';
    public const string TOKEN_TIMEOUT_MESSAGE = 'token 已过期';

    /** 表示 token 已被顶下线 */
    public const string BE_REPLACED = '-4';
    public const string BE_REPLACED_MESSAGE = 'token 已被顶下线';

    /** 表示 token 已被踢下线 */
    public const string KICK_OUT = '-5';
    public const string KICK_OUT_MESSAGE = 'token 已被踢下线';

    /** 表示 token 已被冻结 */
    public const string TOKEN_FREEZE = '-6';
    public const string TOKEN_FREEZE_MESSAGE = 'token 已被冻结';

    /** 表示 未按照指定前缀提交 token */
    public const string NO_PREFIX = '-7';
    public const string NO_PREFIX_MESSAGE = '未按照指定前缀提交 token';

    /** 默认的提示语 */
    public const string DEFAULT_MESSAGE = '当前会话未登录';

    /**
     * 代表异常 token 的标志集合
     */
    public const array ABNORMAL_LIST = [
        self::NOT_TOKEN, self::INVALID_TOKEN, self::TOKEN_TIMEOUT,
        self::BE_REPLACED, self::KICK_OUT, self::TOKEN_FREEZE, self::NO_PREFIX,
    ];

    /**
     * 异常类型
     */
    private string $type;

    /**
     * 账号类型
     */
    private string $loginType;

    public function getType(): string
    {
        return $this->type;
    }

    public function getLoginType(): string
    {
        return $this->loginType;
    }

    /**
     * @param string $message 异常消息
     * @param string $loginType 账号类型
     * @param string $type 类型
     */
    public function __construct(string $message, string $loginType, string $type, ?\Throwable $previous = null)
    {
        parent::__construct($message, -1, $previous);
        $this->loginType = $loginType;
        $this->type = $type;
    }

    /**
     * 静态方法构建一个 NotLoginException
     *
     * @param string $loginType 账号类型
     * @param string $type 未登录场景值
     * @param string $message 异常描述信息
     * @param string $token 引起异常的 token 值，可不填，如果填了会拼接到异常描述信息后面
     */
    public static function newInstance(string $loginType, string $type, string $message, string $token = ''): NotLoginException
    {
        if (SaFoxUtil::isNotEmpty($token)) {
            $message = $message . '：' . $token;
        }
        return new NotLoginException($message, $loginType, $type);
    }
}
