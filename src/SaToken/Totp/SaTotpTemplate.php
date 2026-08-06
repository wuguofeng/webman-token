<?php

namespace SaToken\Totp;

use SaToken\Exception\TotpAuthException;
use SaToken\Util\SaBase32Util;
use SaToken\Util\StrFormatter;

/**
 * TOTP 动态口令算法类，支持生成 / 验证动态一次性密码（RFC 6238）
 *
 * @author click33
 * @since 1.39.0
 */
class SaTotpTemplate
{
    /** 时间步长（秒） */
    public int $timeStep = 30;

    /** 验证码位数 */
    public int $codeDigits = 6;

    /** HMAC 算法 */
    public string $hmacAlgorithm = 'sha1';

    /** 密钥长度（字节数） */
    public int $secretKeyLength = 16;

    public function __construct(int $timeStep = 30, int $codeDigits = 6, string $hmacAlgorithm = 'sha1', int $secretKeyLength = 16)
    {
        $this->timeStep = $timeStep;
        $this->codeDigits = $codeDigits;
        $this->hmacAlgorithm = $hmacAlgorithm;
        $this->secretKeyLength = $secretKeyLength;
    }

    /**
     * 生成一个新的 Base32 密钥
     */
    public function generateSecretKey(): string
    {
        $bytes = random_bytes($this->secretKeyLength);
        return str_replace('=', '', SaBase32Util::encodeBytesToString($bytes));
    }

    /**
     * 生成当前时刻的动态口令
     */
    public function generateTOTP(string $secretKey): string
    {
        return $this->_generateTOTP($secretKey, time());
    }

    /**
     * 校验动态口令是否正确（允许时间窗口偏移）
     */
    public function validateTOTP(string $secretKey, string $code, int $timeWindowOffset): bool
    {
        $currentWindow = (int)(time() / $this->timeStep);
        for ($i = -$timeWindowOffset; $i <= $timeWindowOffset; $i++) {
            $calculatedCode = $this->_generateTOTP($secretKey, ($currentWindow + $i) * $this->timeStep);
            if ($calculatedCode === $code) {
                return true;
            }
        }
        return false;
    }

    /**
     * 校验动态口令是否正确，不正确则抛出异常
     */
    public function checkTOTP(string $secretKey, string $code, int $timeWindowOffset): void
    {
        if (!$this->validateTOTP($secretKey, $code, $timeWindowOffset)) {
            throw new TotpAuthException();
        }
    }

    /**
     * 生成 Google Authenticator 的密钥 URI
     */
    public function generateGoogleSecretKey(string $account, ?string $secretKey = null, ?string $issuer = null): string
    {
        $secretKey ??= $this->generateSecretKey();
        if ($issuer === null) {
            return StrFormatter::format('otpauth://totp/{}?secret={}', [$account, $secretKey]);
        }
        return StrFormatter::format('otpauth://totp/{}:{}?secret={}&issuer={}', [$issuer, $account, $secretKey, $issuer]);
    }

    /**
     * 生成指定时间戳的动态口令
     */
    protected function _generateTOTP(string $secretKey, int $time): string
    {
        // Base32 解码密钥
        $keyBytes = SaBase32Util::decodeStringToBytes($secretKey);
        // 构建 8 字节大端序计数器
        $counter = (int)($time / $this->timeStep);
        $counterBytes = pack('J', $counter);
        // 计算 HMAC 哈希
        $hash = hash_hmac($this->hmacAlgorithm, $counterBytes, $keyBytes, true);
        // 动态截断（RFC 4226）
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);
        // 生成指定位数验证码
        $code = $binary % (10 ** $this->codeDigits);
        return str_pad((string)$code, $this->codeDigits, '0', STR_PAD_LEFT);
    }
}
