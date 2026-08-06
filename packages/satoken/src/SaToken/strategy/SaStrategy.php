<?php

namespace SaToken\Strategy;

use SaToken\Error\SaErrorCode;
use SaToken\Exception\NotImplException;
use SaToken\Exception\SaTokenException;
use SaToken\SaManager;
use SaToken\Session\SaSession;
use SaToken\Util\SaFoxUtil;
use SaToken\Util\SaTokenConsts;

/**
 * Sa-Token 策略对象
 *
 * <p> 此类统一定义框架内的一些关键性逻辑算法，方便开发者进行按需重写，例： </p>
 * <pre>
 *     // SaStrategy 全局单例，所有方法都用以下形式重写
 *     SaStrategy::instance()->setCreateToken(function ($loginId, $loginType) {
 *         // 自定义 Token 生成的算法
 *         return "xxxx";
 *     });
 * </pre>
 *
 * @author click33
 * @since 1.27.0
 */
final class SaStrategy
{
    private static ?SaStrategy $instance = null;

    private function __construct()
    {
        $this->initDefaultStrategies();
    }

    /**
     * 获取 SaStrategy 对象的单例引用
     */
    public static function instance(): SaStrategy
    {
        return static::$instance ??= new static();
    }

    /**
     * 获取 SaStrategy 对象的单例引用（兼容别名）
     */
    public static function get(): SaStrategy
    {
        return static::instance();
    }

    // ----------------------- 所有策略 -----------------------

    /**
     * 创建 Token 的策略
     */
    public \Closure $createToken;

    /**
     * 创建 Session 的策略
     */
    public \Closure $createSession;

    /**
     * 反序列化 SaSession 时默认指定的类型
     */
    public string $sessionClassType = SaSession::class;

    /**
     * 判断：集合中是否包含指定元素（模糊匹配）
     */
    public \Closure $hasElement;

    /**
     * 生成唯一式 token 的算法
     */
    public \Closure $generateUniqueToken;

    /**
     * 是否自动续期 active-timeout
     */
    public \Closure $autoRenew;

    /**
     * 创建 StpLogic 的算法
     */
    public \Closure $createStpLogic;

    /**
     * 路由匹配策略
     */
    public \Closure $routeMatcher;

    /**
     * CORS 策略处理函数
     */
    public \Closure $corsHandle;

    public function __wakeup()
    {
        $this->initDefaultStrategies();
    }

    private function initDefaultStrategies(): void
    {
        $this->createToken = function (mixed $loginId, string $loginType): string {
            // 根据配置的 tokenStyle 生成不同风格的 token
            $tokenStyle = SaManager::getStpLogic($loginType)->getConfigOrGlobal()->getTokenStyle();

            return match ($tokenStyle) {
                SaTokenConsts::TOKEN_STYLE_UUID => $this->uuid(),
                SaTokenConsts::TOKEN_STYLE_SIMPLE_UUID => str_replace('-', '', $this->uuid()),
                SaTokenConsts::TOKEN_STYLE_RANDOM_32 => SaFoxUtil::getRandomString(32),
                SaTokenConsts::TOKEN_STYLE_RANDOM_64 => SaFoxUtil::getRandomString(64),
                SaTokenConsts::TOKEN_STYLE_RANDOM_128 => SaFoxUtil::getRandomString(128),
                SaTokenConsts::TOKEN_STYLE_TIK => SaFoxUtil::getRandomString(2) . '_' . SaFoxUtil::getRandomString(14) . '_' . SaFoxUtil::getRandomString(16) . '__',
                default => (function () use ($tokenStyle) {
                    SaManager::getLog()->warn('配置的 tokenStyle 值无效：{}，仅允许以下取值: uuid、simple-uuid、random-32、random-64、random-128、tik', $tokenStyle);
                    return $this->uuid();
                })()
            };
        };

        $this->createSession = function (string $sessionId): SaSession {
            return new SaSession($sessionId);
        };

        $this->hasElement = function (?array $list, string $element): bool {
            // 空集合直接返回 false
            if (empty($list)) {
                return false;
            }
            // 先尝试一下简单匹配，如果可以匹配成功则无需继续模糊匹配
            if (in_array($element, $list, true)) {
                return true;
            }
            // 开始模糊匹配
            foreach ($list as $patt) {
                if (SaFoxUtil::vagueMatch($patt, $element)) {
                    return true;
                }
            }
            // 走出 foreach 循环说明没有一个元素可以匹配成功
            return false;
        };

        $this->generateUniqueToken = function (string $elementName, int $maxTryTimes, \Closure $createTokenFunction, \Closure $checkTokenFunction): string {
            // 为方便叙述，以下代码注释均假设在处理生成 token 的场景，但实际上本方法也可能被用于生成 code、ticket 等
            for ($i = 1; ; $i++) {
                // 生成 token
                $token = $createTokenFunction();
                // 如果 maxTryTimes == -1，表示不做唯一性验证，直接返回
                if ($maxTryTimes === -1) {
                    return $token;
                }
                // 如果 token 在 DB 库查询不到数据，说明是个可用的全新 token，直接返回
                if ($checkTokenFunction($token)) {
                    return $token;
                }
                // 如果已经循环了 maxTryTimes 次，仍然没有创建出可用的 token，那么抛出异常
                if ($i >= $maxTryTimes) {
                    throw new SaTokenException($elementName . ' 生成失败，已尝试' . $i . '次，生成算法过于简单或资源池已耗尽');
                }
            }
        };

        $this->autoRenew = function (object $stpLogic): bool {
            return $stpLogic->getConfigOrGlobal()->getAutoRenew();
        };

        $this->createStpLogic = function (string $loginType): object {
            $cls = '\\SaToken\\Stp\\StpLogic';
            return new $cls($loginType);
        };

        $this->routeMatcher = function (string $pattern, string $path): bool {
            throw (new NotImplException('未实现具体路由匹配策略'))->setCode(SaErrorCode::CODE_12401);
        };

        $this->corsHandle = function (object $req, object $res, object $sto): void {
        };
    }

    // ----------------------- 重写策略 set 连缀风格 -----------------------

    public function setCreateToken(\Closure $createToken): static
    {
        $this->createToken = $createToken;
        return $this;
    }

    public function setCreateSession(\Closure $createSession): static
    {
        $this->createSession = $createSession;
        return $this;
    }

    public function setHasElement(\Closure $hasElement): static
    {
        $this->hasElement = $hasElement;
        return $this;
    }

    public function setGenerateUniqueToken(\Closure $generateUniqueToken): static
    {
        $this->generateUniqueToken = $generateUniqueToken;
        return $this;
    }

    public function setCreateStpLogic(\Closure $createStpLogic): static
    {
        $this->createStpLogic = $createStpLogic;
        return $this;
    }

    public function setAutoRenew(\Closure $autoRenew): static
    {
        $this->autoRenew = $autoRenew;
        return $this;
    }

    public function setRouteMatcher(\Closure $routeMatcher): static
    {
        $this->routeMatcher = $routeMatcher;
        return $this;
    }

    public function setCorsHandle(\Closure $corsHandle): static
    {
        $this->corsHandle = $corsHandle;
        return $this;
    }

    /**
     * 生成一个 uuid 字符串
     */
    private function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
