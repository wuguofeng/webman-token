<?php

namespace SaToken\Exception;

use SaToken\Error\SaErrorCode;
use SaToken\Util\SaFoxUtil;
use RuntimeException;

/**
 * Sa-Token 框架内部逻辑发生错误抛出的异常
 *
 * 框架其它异常均继承自此类，开发者可通过捕获此类异常来捕获框架内部抛出的所有异常
 *
 * @author click33
 * @since 1.10.0
 */
class SaTokenException extends RuntimeException
{
    public function __construct(string $message = '', int $code = SaErrorCode::CODE_UNDEFINED, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * 写入异常细分状态码
     */
    public function setCode(int $code): static
    {
        $this->code = $code;
        return $this;
    }

    /**
     * 断言 flag 不为 true，否则抛出 message 异常
     */
    public static function notTrue(bool $flag, string $message, int $code = SaErrorCode::CODE_UNDEFINED): void
    {
        if ($flag) {
            throw new SaTokenException($message, $code);
        }
    }

    /**
     * 断言 value 不为空，否则抛出 message 异常
     */
    public static function notEmpty(mixed $value, string $message, int $code = SaErrorCode::CODE_UNDEFINED): void
    {
        if (SaFoxUtil::isEmpty($value)) {
            throw new SaTokenException($message, $code);
        }
    }
}
