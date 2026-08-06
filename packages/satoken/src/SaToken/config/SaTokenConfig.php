<?php

namespace SaToken\Config;

/**
 * Sa-Token 配置类
 *
 * <p> 本类提供 Sa-Token 框架内置的所有配置项，以及对应的 getter/setter 方法，方便你自由调整框架的行为 </p>
 *
 * @author click33
 * @since 1.10.0
 */
class SaTokenConfig
{
    // ----------------------- 会话相关

    /**
     * token 名称（同时也是 cookie 名称、数据持久化时使用的 key 前缀）
     */
    public string $tokenName = 'satoken';

    /**
     * token 有效期（单位：秒），默认 30 天，-1 代表永不过期
     */
    public int $timeout = 2592000;

    /**
     * 最低活跃频率（单位：秒），如果 token 超过此时间未访问则判定为过期，-1 代表不检查
     */
    public int $activeTimeout = -1;

    /**
     * 动态 activeTimeout 配置模式，true=在访问时动态计算 activeTimeout 值
     */
    public bool $dynamicActiveTimeout = false;

    /**
     * 是否允许同一账号并发登录（为 true 时允许一起登录, 为 false 时新登录挤掉旧登录）
     */
    public bool $isConcurrent = true;

    /**
     * 同一账号同终端登录时，是否复用原有 token（为 true 时不再新建 token，为 false 时新建 token）
     */
    public bool $isShare = false;

    /**
     * 同一账号最大登录数量，-1 代表不限制
     */
    public int $maxLoginCount = 12;

    /**
     * 在有多端登录时，同一账号最多允许创建 token 的数量（当账号登录数量超出此值时会踢掉最早登录的 token）
     */
    public int $maxTryTimes = 12;

    /**
     * 在每次创建 token 时，是否允许使用传入的旧 token 值（此值一般不需要关注）
     */
    public bool $isUseOldTokenValue = false;

    // ----------------------- 不同策略

    /**
     * 是否尝试从请求体里读取 token
     */
    public bool $isReadBody = true;

    /**
     * 是否尝试从 header 里读取 token
     */
    public bool $isReadHeader = true;

    /**
     * 是否尝试从 cookie 里读取 token
     */
    public bool $isReadCookie = true;

    /**
     * 是否开启 cookie 模式（登录后写入 cookie）
     */
    public bool $isLastingCookie = true;

    /**
     * 是否在登录后将 token 写入响应头
     */
    public bool $isWriteHeader = false;

    /**
     * 在注销登录时，是否清除 Token-Session
     */
    public bool $isLogoutClearTokenSession = true;

    /**
     * 在注销登录时，是否清除账号封禁记录
     */
    public bool $isLogoutClearDisable = true;

    /**
     * 在注销登录时，是否清除二级认证记录
     */
    public bool $isLogoutClearSafe = true;

    /**
     * 新设备登录后，旧设备退出登录的模式
     */
    public \SaToken\Stp\Enums\SaReplacedLoginExitMode $replacedLoginExitMode = \SaToken\Stp\Enums\SaReplacedLoginExitMode::OLD_DEVICE;

    /**
     * 多端登录被顶下线时，跳转策略（CURR_DEVICE_TYPE=仅当前端，ALL_DEVICE_TYPE=所有端）
     */
    public \SaToken\Stp\Enums\SaReplacedRange $replacedRange = \SaToken\Stp\Enums\SaReplacedRange::CURR_DEVICE_TYPE;

    /**
     * 账号被强制下线时，采用的模式
     */
    public \SaToken\Stp\Enums\SaLogoutMode $overflowLogoutMode = \SaToken\Stp\Enums\SaLogoutMode::LOGOUT;

    /**
     * 是否在登录成功后立即创建 Token-Session
     */
    public bool $rightNowCreateTokenSession = false;

    /**
     * 注销登录时，默认的注销范围（TOKEN=仅注销当前 token，ACCOUNT=注销整个账号）
     */
    public \SaToken\Stp\Enums\SaLogoutRange $logoutRange = \SaToken\Stp\Enums\SaLogoutRange::TOKEN;

    /**
     * 注销时，是否保留冻结相关记录
     */
    public bool $isLogoutKeepFreezeOps = false;

    /**
     * 注销时，是否保留 Token-Session
     */
    public bool $isLogoutKeepTokenSession = false;

    // ----------------------- token 相关

    /**
     * token 风格（默认可取值：uuid、simple-uuid、random-32、random-64、random-128、tik）
     */
    public string $tokenStyle = 'uuid';

    /**
     * 默认的数据刷新周期（单位：秒，在 session 过期检查时使用）
     */
    public int $dataRefreshPeriod = 30;

    /**
     * 在获取 Token-Session 时，是否必须登录校验（为 true 时必须登录后才能获取）
     */
    public bool $tokenSessionCheckLogin = true;

    /**
     * 是否开启 token 自动续期（在 token 被访问时自动续期 activeTimeout）
     */
    public bool $autoRenew = true;

    /**
     * token 前缀，例如填写 "Bearer" 后，前端提交 token 时值为 "Bearer xxx"
     */
    public ?string $tokenPrefix = null;

    /**
     * 是否自动为 token 前缀补上前缀分隔符（例如 "Bearer " 而不是 "Bearer"）
     */
    public bool $cookieAutoFillPrefix = false;

    // ----------------------- 其它

    /**
     * 是否在启动时打印 banner
     */
    public bool $isPrint = true;

    /**
     * 是否开启日志
     */
    public bool $isLog = false;

    /**
     * 日志等级（trace、debug、info、warn、error、fatal）
     */
    public string $logLevel = 'trace';

    /**
     * 日志等级（int 值）
     */
    public int $logLevelInt = 1;

    /**
     * 是否开启彩色日志（null=自动判断）
     */
    public ?bool $isColorLog = null;

    /**
     * 默认的 JWT 签名密钥（集成 sa-token-jwt 插件时使用）
     */
    public ?string $jwtSecretKey = null;

    /**
     * Http Basic 认证的账号密码（格式为 "账号:密码"）
     */
    public string $httpBasic = '';

    /**
     * Http Digest 认证的账号密码（格式为 "账号:密码"）
     */
    public string $httpDigest = '';

    /**
     * 当前项目的域名
     */
    public ?string $currDomain = null;

    /**
     * Same-Token 的有效期（单位：秒）
     */
    public int $sameTokenTimeout = 86400;

    /**
     * 是否校验 Same-Token
     */
    public bool $checkSameToken = false;

    /**
     * Cookie 配置对象
     */
    public SaCookieConfig $cookie;

    public function __construct()
    {
        $this->cookie = new SaCookieConfig();
    }

    // ==================== 快速读取/构建 ====================

    /**
     * 根据数组构建一个配置对象
     */
    public static function create(?array $config = null): static
    {
        $saConfig = new static();
        if ($config) {
            foreach ($config as $key => $value) {
                $setter = 'set' . ucfirst($key);
                if (method_exists($saConfig, $setter)) {
                    $saConfig->$setter($value);
                }
            }
            if (isset($config['cookie']) && is_array($config['cookie'])) {
                $saConfig->setCookie(SaCookieConfig::create($config['cookie']));
            }
        }
        return $saConfig;
    }

    // ==================== getter / setter ====================

    public function getTokenName(): string
    {
        return $this->tokenName;
    }

    public function setTokenName(string $tokenName): static
    {
        $this->tokenName = $tokenName;
        return $this;
    }

    public function getTimeout(): int
    {
        return $this->timeout;
    }

    public function setTimeout(int $timeout): static
    {
        $this->timeout = $timeout;
        return $this;
    }

    public function getActiveTimeout(): int
    {
        return $this->activeTimeout;
    }

    public function setActiveTimeout(int $activeTimeout): static
    {
        $this->activeTimeout = $activeTimeout;
        return $this;
    }

    public function getDynamicActiveTimeout(): bool
    {
        return $this->dynamicActiveTimeout;
    }

    public function setDynamicActiveTimeout(bool $dynamicActiveTimeout): static
    {
        $this->dynamicActiveTimeout = $dynamicActiveTimeout;
        return $this;
    }

    public function getIsConcurrent(): bool
    {
        return $this->isConcurrent;
    }

    public function setIsConcurrent(bool $isConcurrent): static
    {
        $this->isConcurrent = $isConcurrent;
        return $this;
    }

    public function getIsShare(): bool
    {
        return $this->isShare;
    }

    public function setIsShare(bool $isShare): static
    {
        $this->isShare = $isShare;
        return $this;
    }

    public function getMaxLoginCount(): int
    {
        return $this->maxLoginCount;
    }

    public function setMaxLoginCount(int $maxLoginCount): static
    {
        $this->maxLoginCount = $maxLoginCount;
        return $this;
    }

    public function getMaxTryTimes(): int
    {
        return $this->maxTryTimes;
    }

    public function setMaxTryTimes(int $maxTryTimes): static
    {
        $this->maxTryTimes = $maxTryTimes;
        return $this;
    }

    public function getIsUseOldTokenValue(): bool
    {
        return $this->isUseOldTokenValue;
    }

    public function setIsUseOldTokenValue(bool $isUseOldTokenValue): static
    {
        $this->isUseOldTokenValue = $isUseOldTokenValue;
        return $this;
    }

    public function getIsReadBody(): bool
    {
        return $this->isReadBody;
    }

    public function setIsReadBody(bool $isReadBody): static
    {
        $this->isReadBody = $isReadBody;
        return $this;
    }

    public function getIsReadHeader(): bool
    {
        return $this->isReadHeader;
    }

    public function setIsReadHeader(bool $isReadHeader): static
    {
        $this->isReadHeader = $isReadHeader;
        return $this;
    }

    public function getIsReadCookie(): bool
    {
        return $this->isReadCookie;
    }

    public function setIsReadCookie(bool $isReadCookie): static
    {
        $this->isReadCookie = $isReadCookie;
        return $this;
    }

    public function getIsLastingCookie(): bool
    {
        return $this->isLastingCookie;
    }

    public function setIsLastingCookie(bool $isLastingCookie): static
    {
        $this->isLastingCookie = $isLastingCookie;
        return $this;
    }

    public function getIsWriteHeader(): bool
    {
        return $this->isWriteHeader;
    }

    public function setIsWriteHeader(bool $isWriteHeader): static
    {
        $this->isWriteHeader = $isWriteHeader;
        return $this;
    }

    public function getIsLogoutClearTokenSession(): bool
    {
        return $this->isLogoutClearTokenSession;
    }

    public function setIsLogoutClearTokenSession(bool $isLogoutClearTokenSession): static
    {
        $this->isLogoutClearTokenSession = $isLogoutClearTokenSession;
        return $this;
    }

    public function getIsLogoutClearDisable(): bool
    {
        return $this->isLogoutClearDisable;
    }

    public function setIsLogoutClearDisable(bool $isLogoutClearDisable): static
    {
        $this->isLogoutClearDisable = $isLogoutClearDisable;
        return $this;
    }

    public function getIsLogoutClearSafe(): bool
    {
        return $this->isLogoutClearSafe;
    }

    public function setIsLogoutClearSafe(bool $isLogoutClearSafe): static
    {
        $this->isLogoutClearSafe = $isLogoutClearSafe;
        return $this;
    }

    public function getReplacedLoginExitMode(): \SaToken\Stp\Enums\SaReplacedLoginExitMode
    {
        return $this->replacedLoginExitMode;
    }

    public function setReplacedLoginExitMode(\SaToken\Stp\Enums\SaReplacedLoginExitMode $replacedLoginExitMode): static
    {
        $this->replacedLoginExitMode = $replacedLoginExitMode;
        return $this;
    }

    public function getReplacedRange(): \SaToken\Stp\Enums\SaReplacedRange
    {
        return $this->replacedRange;
    }

    public function setReplacedRange(\SaToken\Stp\Enums\SaReplacedRange $replacedRange): static
    {
        $this->replacedRange = $replacedRange;
        return $this;
    }

    public function getOverflowLogoutMode(): \SaToken\Stp\Enums\SaLogoutMode
    {
        return $this->overflowLogoutMode;
    }

    public function setOverflowLogoutMode(\SaToken\Stp\Enums\SaLogoutMode $overflowLogoutMode): static
    {
        $this->overflowLogoutMode = $overflowLogoutMode;
        return $this;
    }

    public function getRightNowCreateTokenSession(): bool
    {
        return $this->rightNowCreateTokenSession;
    }

    public function setRightNowCreateTokenSession(bool $rightNowCreateTokenSession): static
    {
        $this->rightNowCreateTokenSession = $rightNowCreateTokenSession;
        return $this;
    }

    public function getLogoutRange(): \SaToken\Stp\Enums\SaLogoutRange
    {
        return $this->logoutRange;
    }

    public function setLogoutRange(\SaToken\Stp\Enums\SaLogoutRange $logoutRange): static
    {
        $this->logoutRange = $logoutRange;
        return $this;
    }

    public function getIsLogoutKeepFreezeOps(): bool
    {
        return $this->isLogoutKeepFreezeOps;
    }

    public function setIsLogoutKeepFreezeOps(bool $isLogoutKeepFreezeOps): static
    {
        $this->isLogoutKeepFreezeOps = $isLogoutKeepFreezeOps;
        return $this;
    }

    public function getIsLogoutKeepTokenSession(): bool
    {
        return $this->isLogoutKeepTokenSession;
    }

    public function setIsLogoutKeepTokenSession(bool $isLogoutKeepTokenSession): static
    {
        $this->isLogoutKeepTokenSession = $isLogoutKeepTokenSession;
        return $this;
    }

    public function getTokenStyle(): string
    {
        return $this->tokenStyle;
    }

    public function setTokenStyle(string $tokenStyle): static
    {
        $this->tokenStyle = $tokenStyle;
        return $this;
    }

    public function getDataRefreshPeriod(): int
    {
        return $this->dataRefreshPeriod;
    }

    public function setDataRefreshPeriod(int $dataRefreshPeriod): static
    {
        $this->dataRefreshPeriod = $dataRefreshPeriod;
        return $this;
    }

    public function getTokenSessionCheckLogin(): bool
    {
        return $this->tokenSessionCheckLogin;
    }

    public function setTokenSessionCheckLogin(bool $tokenSessionCheckLogin): static
    {
        $this->tokenSessionCheckLogin = $tokenSessionCheckLogin;
        return $this;
    }

    public function getAutoRenew(): bool
    {
        return $this->autoRenew;
    }

    public function setAutoRenew(bool $autoRenew): static
    {
        $this->autoRenew = $autoRenew;
        return $this;
    }

    public function getTokenPrefix(): ?string
    {
        return $this->tokenPrefix;
    }

    public function setTokenPrefix(?string $tokenPrefix): static
    {
        $this->tokenPrefix = $tokenPrefix;
        return $this;
    }

    public function getCookieAutoFillPrefix(): bool
    {
        return $this->cookieAutoFillPrefix;
    }

    public function setCookieAutoFillPrefix(bool $cookieAutoFillPrefix): static
    {
        $this->cookieAutoFillPrefix = $cookieAutoFillPrefix;
        return $this;
    }

    public function getIsPrint(): bool
    {
        return $this->isPrint;
    }

    public function setIsPrint(bool $isPrint): static
    {
        $this->isPrint = $isPrint;
        return $this;
    }

    public function getIsLog(): bool
    {
        return $this->isLog;
    }

    public function setIsLog(bool $isLog): static
    {
        $this->isLog = $isLog;
        return $this;
    }

    public function getLogLevel(): string
    {
        return $this->logLevel;
    }

    public function setLogLevel(string $logLevel): static
    {
        $this->logLevel = $logLevel;
        $this->logLevelInt = \SaToken\Util\SaFoxUtil::translateLogLevelToInt($logLevel);
        return $this;
    }

    public function getLogLevelInt(): int
    {
        return $this->logLevelInt;
    }

    public function setLogLevelInt(int $logLevelInt): static
    {
        $this->logLevelInt = $logLevelInt;
        return $this;
    }

    public function getIsColorLog(): ?bool
    {
        return $this->isColorLog;
    }

    public function setIsColorLog(?bool $isColorLog): static
    {
        $this->isColorLog = $isColorLog;
        return $this;
    }

    public function getJwtSecretKey(): ?string
    {
        return $this->jwtSecretKey;
    }

    public function setJwtSecretKey(?string $jwtSecretKey): static
    {
        $this->jwtSecretKey = $jwtSecretKey;
        return $this;
    }

    public function getHttpBasic(): string
    {
        return $this->httpBasic;
    }

    public function setHttpBasic(string $httpBasic): static
    {
        $this->httpBasic = $httpBasic;
        return $this;
    }

    public function getHttpDigest(): string
    {
        return $this->httpDigest;
    }

    public function setHttpDigest(string $httpDigest): static
    {
        $this->httpDigest = $httpDigest;
        return $this;
    }

    public function getCurrDomain(): ?string
    {
        return $this->currDomain;
    }

    public function setCurrDomain(?string $currDomain): static
    {
        $this->currDomain = $currDomain;
        return $this;
    }

    public function getSameTokenTimeout(): int
    {
        return $this->sameTokenTimeout;
    }

    public function setSameTokenTimeout(int $sameTokenTimeout): static
    {
        $this->sameTokenTimeout = $sameTokenTimeout;
        return $this;
    }

    public function getCheckSameToken(): bool
    {
        return $this->checkSameToken;
    }

    public function setCheckSameToken(bool $checkSameToken): static
    {
        $this->checkSameToken = $checkSameToken;
        return $this;
    }

    public function getCookie(): SaCookieConfig
    {
        return $this->cookie;
    }

    public function setCookie(SaCookieConfig $cookie): static
    {
        $this->cookie = $cookie;
        return $this;
    }
}
