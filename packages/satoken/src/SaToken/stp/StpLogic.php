<?php

namespace SaToken\Stp;

use SaToken\Config\SaCookieConfig;
use SaToken\Config\SaTokenConfig;
use SaToken\Context\Model\SaCookie;
use SaToken\Context\Model\SaResponse;
use SaToken\Context\SaHolder;
use SaToken\Dao\SaTokenDao;
use SaToken\Error\SaErrorCode;
use SaToken\Exception\ApiDisabledException;
use SaToken\Exception\DisableServiceException;
use SaToken\Exception\NotLoginException;
use SaToken\Exception\NotPermissionException;
use SaToken\Exception\NotRoleException;
use SaToken\Exception\NotSafeException;
use SaToken\Exception\SaTokenException;
use SaToken\Listener\SaTokenEventCenter;
use SaToken\SaManager;
use SaToken\Session\SaSession;
use SaToken\Session\SaTerminalInfo;
use SaToken\Stp\Enums\SaLogoutMode;
use SaToken\Stp\Enums\SaLogoutRange;
use SaToken\Stp\Enums\SaReplacedLoginExitMode;
use SaToken\Stp\Enums\SaReplacedRange;
use SaToken\Stp\Parameter\SaLoginParameter;
use SaToken\Stp\Parameter\SaLogoutParameter;
use SaToken\Stp\Parameter\SaTokenInfo;
use SaToken\Strategy\SaStrategy;
use SaToken\Util\SaFoxUtil;
use SaToken\Util\SaTokenConsts;
use SaToken\Util\SaValue2Box;

/**
 * Sa-Token 权限认证，逻辑实现类
 *
 * <p>
 *     Sa-Token 的核心，框架大多数功能均由此类提供具体逻辑实现。
 * </p>
 *
 * @author click33
 * @since 1.10.0
 */
class StpLogic
{
    /**
     * 账号类型标识，多账号体系时（一个系统多套用户表）用此值区分具体要校验的是哪套用户，比如：login、user、admin
     */
    public string $loginType = '';

    /**
     * 初始化 StpLogic, 并指定账号类型
     *
     * @param string $loginType 账号类型标识
     */
    public function __construct(string $loginType)
    {
        $this->setLoginType($loginType);
    }

    /**
     * 获取当前 StpLogic 账号类型标识
     */
    public function getLoginType(): string
    {
        return $this->loginType;
    }

    /**
     * 安全的重置当前账号类型
     *
     * @param string $loginType 账号类型标识
     */
    public function setLoginType(string $loginType): static
    {
        // 先清除此 StpLogic 在全局 SaManager 中的记录
        if (SaFoxUtil::isNotEmpty($this->loginType)) {
            SaManager::removeStpLogic($this->loginType);
        }

        // 赋值
        $this->loginType = $loginType;

        // 将新的 loginType -> StpLogic 映射关系 put 到 SaManager 全局集合中，以便后续根据 LoginType 进行查找此对象
        SaManager::putStpLogic($this);

        return $this;
    }

    private ?SaTokenConfig $config = null;

    /**
     * 写入当前 StpLogic 单独使用的配置对象
     */
    public function setConfig(SaTokenConfig $config): static
    {
        $this->config = $config;
        return $this;
    }

    /**
     * 返回当前 StpLogic 使用的配置对象，如果当前 StpLogic 没有配置，则返回 null
     */
    public function getConfig(): ?SaTokenConfig
    {
        return $this->config;
    }

    /**
     * 返回当前 StpLogic 使用的配置对象，如果当前 StpLogic 没有配置，则返回全局配置对象
     */
    public function getConfigOrGlobal(): SaTokenConfig
    {
        $cfg = $this->getConfig();
        if ($cfg !== null) {
            return $cfg;
        }
        return SaManager::getConfig();
    }

    // ------------------- 获取 token 相关 -------------------

    /**
     * 返回 token 名称，此名称在以下地方体现：Cookie 保存 token 时的名称、提交 token 时参数的名称、存储 token 时的 key 前缀
     */
    public function getTokenName(): string
    {
        return $this->splicingKeyTokenName();
    }

    /**
     * 为指定账号创建一个 token （只是把 token 创建出来，并不持久化存储）
     *
     * @param mixed $loginId 账号id
     * @param ?string $deviceType 设备类型
     * @param int $timeout 过期时间
     * @param ?array $extraData 扩展信息
     */
    public function createTokenValue(mixed $loginId, ?string $deviceType, int $timeout, ?array $extraData): string
    {
        return (SaStrategy::instance()->createToken)($loginId, $this->loginType);
    }

    /**
     * 在当前会话写入指定 token 值
     */
    public function setTokenValue(?string $tokenValue): void
    {
        $this->setTokenValueByLoginParameter($tokenValue, $this->createSaLoginParameter());
    }

    /**
     * 在当前会话写入指定 token 值
     *
     * @param string $tokenValue token 值
     * @param int $cookieTimeout Cookie存活时间(秒)
     */
    public function setTokenValueWithCookieTimeout(string $tokenValue, int $cookieTimeout): void
    {
        $this->setTokenValueByLoginParameter($tokenValue, $this->createSaLoginParameter()->setTimeout($cookieTimeout));
    }

    /**
     * 在当前会话写入指定 token 值（重载分发：根据参数类型调用不同的实现）
     */
    public function setTokenValueWithLoginParameter(?string $tokenValue, SaLoginParameter $loginParameter): void
    {
        $this->setTokenValueByLoginParameter($tokenValue, $loginParameter);
    }

    /**
     * 在当前会话写入指定 token 值
     *
     * @param ?string $tokenValue token 值
     * @param SaLoginParameter $loginParameter 登录参数
     */
    public function setTokenValueByLoginParameter(?string $tokenValue, SaLoginParameter $loginParameter): void
    {
        // 先判断一下，如果提供 token 为空，则不执行任何动作
        if (SaFoxUtil::isEmpty($tokenValue)) {
            return;
        }

        // 1、将 token 写入到当前请求的 Storage 存储器里
        $this->setTokenValueToStorage($tokenValue);

        // 2. 将 token 写入到当前会话的 Cookie 里
        if ($this->getConfigOrGlobal()->getIsReadCookie()) {
            $this->setTokenValueToCookieByConfig($tokenValue, $loginParameter->getCookie(), $loginParameter->getCookieTimeout());
        }

        // 3. 将 token 写入到当前请求的响应头中
        if ($loginParameter->getIsWriteHeader()) {
            $this->setTokenValueToResponseHeader($tokenValue);
        }
    }

    /**
     * 将 token 写入到当前请求的 Storage 存储器里
     */
    public function setTokenValueToStorage(string $tokenValue): void
    {
        // 1、获取当前请求的 Storage 存储器
        $storage = SaHolder::getStorage();

        // 2、保存 token
        //  - 如果没有配置前缀模式，直接保存
        //  - 如果配置了前缀模式，则拼接上前缀保存
        $tokenPrefix = $this->getConfigOrGlobal()->getTokenPrefix();
        if (SaFoxUtil::isEmpty($tokenPrefix)) {
            $storage->set($this->splicingKeyJustCreatedSave(), $tokenValue);
        } else {
            $storage->set($this->splicingKeyJustCreatedSave(), $tokenPrefix . SaTokenConsts::TOKEN_CONNECTOR_CHAT . $tokenValue);
        }

        // 3、以无前缀的方式再写入一次
        $storage->set(SaTokenConsts::JUST_CREATED_NOT_PREFIX, $tokenValue);
    }

    /**
     * 将 token 写入到当前会话的 Cookie 里
     *
     * @param string $tokenValue token 值
     * @param int $cookieTimeout Cookie存活时间（单位：秒，填-1代表为内存Cookie，浏览器关闭后消失）
     */
    public function setTokenValueToCookie(string $tokenValue, int $cookieTimeout): void
    {
        $this->setTokenValueToCookieByConfig($tokenValue, null, $cookieTimeout);
    }

    /**
     * 将 token 写入到当前会话的 Cookie 里
     *
     * @param string $tokenValue token 值
     * @param ?SaCookieConfig $cookieConfig Cookie 配置项
     * @param int $cookieTimeout Cookie存活时间（单位：秒，填-1代表为内存Cookie，浏览器关闭后消失）
     */
    public function setTokenValueToCookieByConfig(string $tokenValue, ?SaCookieConfig $cookieConfig, int $cookieTimeout): void
    {
        if ($cookieConfig === null) {
            $cookieConfig = $this->getConfigOrGlobal()->getCookie();
        }
        $cookie = (new SaCookie())
            ->setName($this->getTokenName())
            ->setValue($tokenValue)
            ->setMaxAge($cookieTimeout)
            ->setDomain($cookieConfig->getDomain())
            ->setPath($cookieConfig->getPath())
            ->setSecure($cookieConfig->getSecure())
            ->setHttpOnly($cookieConfig->getHttpOnly())
            ->setSameSite($cookieConfig->getSameSite())
            ->setExtraAttrs($cookieConfig->getExtraAttrs());
        SaHolder::getResponse()->addCookieObject($cookie);
    }

    /**
     * 将 token 写入到当前请求的响应头中
     */
    public function setTokenValueToResponseHeader(string $tokenValue): void
    {
        // 写入到响应头
        $tokenName = $this->getTokenName();
        $response = SaHolder::getResponse();
        $response->setHeader($tokenName, $tokenValue);

        // 此处必须在响应头里指定 Access-Control-Expose-Headers: token-name，否则前端无法读取到这个响应头
        $response->addHeader(SaResponse::ACCESS_CONTROL_EXPOSE_HEADERS, $tokenName);
    }

    /**
     * 获取当前请求的 token 值
     */
    public function getTokenValue(): ?string
    {
        return $this->getTokenValueNoPrefixThrow(false);
    }

    /**
     * 获取当前请求的 token 值
     *
     * @param bool $noPrefixThrowException 如果提交的 token 不带有指定的前缀，是否抛出异常
     */
    public function getTokenValueNoPrefixThrow(bool $noPrefixThrowException): ?string
    {
        // 1、获取前端提交的 token （包含前缀值）
        $tokenValue = $this->getTokenValueNotCut();

        // 2、如果全局配置打开了前缀模式，则二次处理一下
        $tokenPrefix = $this->getConfigOrGlobal()->getTokenPrefix();
        if (SaFoxUtil::isNotEmpty($tokenPrefix)) {

            // 情况2.1：如果提交的 token 为空，则转为 null
            if (SaFoxUtil::isEmpty($tokenValue)) {
                $tokenValue = null;
            }

            // 情况2.2：如果 token 有值，但是并不是以指定的前缀开头
            elseif (!str_starts_with($tokenValue, $tokenPrefix . SaTokenConsts::TOKEN_CONNECTOR_CHAT)) {
                if ($noPrefixThrowException) {
                    throw NotLoginException::newInstance($this->loginType, NotLoginException::NO_PREFIX, NotLoginException::NO_PREFIX_MESSAGE . '，prefix=' . $tokenPrefix)
                        ->setCode(SaErrorCode::CODE_11017);
                } else {
                    $tokenValue = null;
                }
            }

            // 情况2.3：代码至此，说明 token 有值，且是以指定的前缀开头的，现在裁剪掉前缀
            else {
                $tokenValue = substr($tokenValue, strlen($tokenPrefix) + strlen(SaTokenConsts::TOKEN_CONNECTOR_CHAT));
            }
        }

        // 3、返回
        return $tokenValue;
    }

    /**
     * 获取当前请求的 token 值 （不裁剪前缀）
     */
    public function getTokenValueNotCut(): ?string
    {
        // 获取相应对象
        $storage = SaHolder::getStorage();
        $request = SaHolder::getRequest();
        $config = $this->getConfigOrGlobal();
        $keyTokenName = $this->getTokenName();
        $tokenValue = null;

        // 1. 先尝试从 Storage 存储器里读取
        if ($storage->get($this->splicingKeyJustCreatedSave()) !== null) {
            $tokenValue = (string)$storage->get($this->splicingKeyJustCreatedSave());
        }
        // 2. 再尝试从 请求体 里面读取
        if (SaFoxUtil::isEmpty($tokenValue) && $config->getIsReadBody()) {
            $tokenValue = $request->getParam($keyTokenName);
        }
        // 3. 再尝试从 header 头里读取
        if (SaFoxUtil::isEmpty($tokenValue) && $config->getIsReadHeader()) {
            $tokenValue = $request->getHeader($keyTokenName);
        }
        // 4. 最后尝试从 cookie 里读取
        if (SaFoxUtil::isEmpty($tokenValue) && $config->getIsReadCookie()) {
            $tokenValue = $request->getCookieValue($keyTokenName);
            if (SaFoxUtil::isNotEmpty($tokenValue) && $config->getCookieAutoFillPrefix()) {
                $tokenValue = $config->getTokenPrefix() . SaTokenConsts::TOKEN_CONNECTOR_CHAT . $tokenValue;
            }
        }

        // 5. 至此，不管有没有读取到，都不再尝试了，直接返回
        return $tokenValue;
    }

    /**
     * 获取当前请求的 token 值，如果获取不到则抛出异常
     */
    public function getTokenValueNotNull(): string
    {
        $tokenValue = $this->getTokenValueNoPrefixThrow(true);
        if (SaFoxUtil::isEmpty($tokenValue)) {
            throw NotLoginException::newInstance($this->loginType, NotLoginException::NOT_TOKEN, NotLoginException::NOT_TOKEN_MESSAGE)
                ->setCode(SaErrorCode::CODE_11001);
        }
        return $tokenValue;
    }

    /**
     * 获取当前会话的 token 参数信息
     */
    public function getTokenInfo(): SaTokenInfo
    {
        $info = new SaTokenInfo();
        $info->tokenName = $this->getTokenName();
        $info->tokenValue = $this->getTokenValue();
        $info->isLogin = $this->isLogin();
        $info->loginId = $this->getLoginIdDefaultNull();
        $info->loginType = $this->getLoginType();
        $info->tokenTimeout = $this->getTokenTimeout();
        $info->sessionTimeout = $this->getSessionTimeout();
        $info->tokenSessionTimeout = $this->getTokenSessionTimeout();
        $info->tokenActiveTimeout = $this->getTokenActiveTimeout();
        $info->loginDeviceType = $this->getLoginDeviceType();
        return $info;
    }

    // ------------------- 登录相关操作 -------------------

    // --- 登录

    /**
     * 会话登录（重载分发：根据参数类型调用不同的实现）
     *
     * @param mixed $id 账号id，建议的类型：（long | int | String）
     */
    public function login(mixed $id, mixed $arg = null): void
    {
        if ($arg instanceof SaLoginParameter) {
            $this->loginByParameter($id, $arg);
        } elseif ($arg === null) {
            $this->loginByParameter($id, $this->createSaLoginParameter());
        } elseif (is_string($arg)) {
            $this->loginByParameter($id, $this->createSaLoginParameter()->setDeviceType($arg));
        } elseif (is_bool($arg)) {
            $this->loginByParameter($id, $this->createSaLoginParameter()->setIsLastingCookie($arg));
        } else {
            $this->loginByParameter($id, $this->createSaLoginParameter()->setTimeout((int)$arg));
        }
    }

    /**
     * 会话登录
     *
     * @param mixed $id 账号id，建议的类型：（long | int | String）
     * @param SaLoginParameter $loginParameter 此次登录的参数Model
     */
    public function loginByParameter(mixed $id, SaLoginParameter $loginParameter): void
    {
        // 1、创建会话
        $token = $this->createLoginSession($id, $loginParameter);

        // 2、在当前客户端注入 token
        $this->setTokenValueByLoginParameter($token, $loginParameter);
    }

    /**
     * 创建指定账号 id 的登录会话数据
     *
     * @param mixed $id 账号id，建议的类型：（long | int | String）
     */
    public function createLoginSession(mixed $id, ?SaLoginParameter $loginParameter = null): string
    {
        if ($loginParameter === null) {
            $loginParameter = $this->createSaLoginParameter();
        }

        // 1、先检查一下，传入的参数是否有效
        $this->checkLoginArgs($id, $loginParameter);

        // 2、给这个账号分配一个可用的 token
        $tokenValue = $this->distUsableToken($id, $loginParameter);

        // 3、获取此账号的 Account-Session , 续期
        $session = $this->getSessionByLoginId($id, true, $loginParameter->getTimeout());
        $session->updateMinTimeout($loginParameter->getTimeout());

        // 4、在 Account-Session 上记录本次登录的终端信息
        $terminalInfo = (new SaTerminalInfo())
            ->setDeviceType($loginParameter->getDeviceType())
            ->setDeviceId($loginParameter->getDeviceId())
            ->setTokenValue($tokenValue)
            ->setExtraData($loginParameter->getTerminalExtraData() ?? [])
            ->setCreateTime((int)(microtime(true) * 1000));
        $session->addTerminal($terminalInfo);

        // 5、保存 token -> id 的映射关系，方便日后根据 token 找账号 id
        $this->saveTokenToIdMapping($tokenValue, $id, $loginParameter->getTimeout());

        // 6、写入这个 token 的最后活跃时间 token-last-active
        if ($this->isOpenCheckActiveTimeout()) {
            $this->setLastActiveToNow($tokenValue, $loginParameter->getActiveTimeout(), $loginParameter->getTimeout());
        }

        // 7、如果该 token 对应的 Token-Session 已经存在，则需要给其续期
        $tokenSession = $this->getTokenSessionByToken($tokenValue, $loginParameter->getRightNowCreateTokenSession());
        if ($tokenSession !== null) {
            $tokenSession->updateMinTimeout($loginParameter->getTimeout());
        }

        // 8、$$ 发布全局事件：账号 xxx 登录成功
        SaTokenEventCenter::doLogin($this->loginType, $id, $tokenValue, $loginParameter);

        // 9、检查此账号会话数量是否超出最大值，如果超过，则按照登录时间顺序，把最开始登录的给注销掉
        if ($loginParameter->getMaxLoginCount() !== -1) {
            $this->logoutByMaxLoginCount($id, $session, null, $loginParameter->getMaxLoginCount(), $loginParameter->getOverflowLogoutMode());
        }

        // 10、一切处理完毕，返回会话凭证 token
        return $tokenValue;
    }

    /**
     * 为指定账号 id 的登录操作，分配一个可用的 token
     */
    protected function distUsableToken(mixed $id, SaLoginParameter $loginParameter): string
    {
        // 1、获取全局配置的 isConcurrent 参数
        if (!$loginParameter->getIsConcurrent()) {
            //    如果配置为：不允许一个账号多地同时登录，则需要根据配置选择：
            //        一.将这个账号的历史登录会话标记为：被顶下线
            //        二.提示错误并拒绝本次登录
            if ($loginParameter->getReplacedLoginExitMode() === SaReplacedLoginExitMode::OLD_DEVICE) {
                if ($loginParameter->getReplacedRange() === SaReplacedRange::CURR_DEVICE_TYPE) {
                    $this->replacedByLoginId($id, $loginParameter->getDeviceType());
                }
                if ($loginParameter->getReplacedRange() === SaReplacedRange::ALL_DEVICE_TYPE) {
                    $this->replacedByLoginId($id, $this->createSaLogoutParameter());
                }
            } elseif ($loginParameter->getReplacedLoginExitMode() === SaReplacedLoginExitMode::NEW_DEVICE) {
                $terminalListByLoginId = $this->getTerminalListByLoginId($id);
                // 只有当存在有效地会话时才拒绝登录
                $hasActiveSession = false;
                foreach ($terminalListByLoginId as $terminal) {
                    if ($this->isValidToken($terminal->getTokenValue())) {
                        $hasActiveSession = true;
                        break;
                    }
                }
                if ($hasActiveSession) {
                    throw (new SaTokenException('登录失败：当前账号已在其它客户端登录'))->setCode(SaErrorCode::CODE_11004);
                }
            }
        }

        // 2、如果调用者预定了要生成的 token，则直接返回这个预定的值，框架无需再操心了
        if (SaFoxUtil::isNotEmpty($loginParameter->getToken())) {
            return $loginParameter->getToken();
        }

        // 3、只有在配置了 [ 允许一个账号多地同时登录 ] 时，才尝试复用旧 token，这样可以避免不必要地查询，节省开销
        if ($loginParameter->getIsConcurrent()) {

            // 3.1、如果配置了允许复用旧 token
            if ($this->isSupportShareToken() && $loginParameter->getIsShare()) {

                // 根据 账号id + 设备类型，尝试获取旧的 token
                $tokenValue = $this->getTokenValueByLoginId($id, $loginParameter->getDeviceType());

                // 如果有值，那就直接复用
                if (SaFoxUtil::isNotEmpty($tokenValue)) {
                    return $tokenValue;
                }

                // 如果没值，那还是要继续往下走，尝试新建 token
                // ↓↓↓
            }
        }

        // 4、如果代码走到此处，说明未能成功复用旧 token，需要根据算法新建 token
        return (SaStrategy::instance()->generateUniqueToken)(
            'token',
            $this->getConfigOfMaxTryTimes($loginParameter),
            function () use ($id, $loginParameter) {
                return $this->createTokenValue($id, $loginParameter->getDeviceType(), $loginParameter->getTimeout(), $loginParameter->getExtraData());
            },
            function (string $tokenValue) {
                return $this->getLoginIdNotHandle($tokenValue) === null;
            }
        );
    }

    /**
     * 校验登录时的参数有效性，如果有问题会打印警告或抛出异常
     */
    protected function checkLoginArgs(mixed $id, SaLoginParameter $loginParameter): void
    {
        // 1、账号 id 不能为空
        if (SaFoxUtil::isEmpty($id)) {
            throw (new SaTokenException('loginId 不能为空'))->setCode(SaErrorCode::CODE_11002);
        }

        // 2、账号 id 不能是异常标记值
        if (in_array((string)$id, NotLoginException::ABNORMAL_LIST, true)) {
            throw (new SaTokenException('loginId 不能为以下值：' . implode(', ', NotLoginException::ABNORMAL_LIST)));
        }

        // 3、账号 id 不能是复杂类型
        if (!SaFoxUtil::isBasicType($id)) {
            SaManager::getLog()->warn('loginId 应该为简单类型，例如：String | int | long，不推荐使用复杂类型：' . get_debug_type($id));
        }

        // 4、判断当前 StpLogic 是否支持 extra 扩展参数
        if (!$this->isSupportExtra()) {
            // 如果不支持，开发者却传入了 extra 扩展参数，那么就打印警告信息
            if ($loginParameter->haveExtraData()) {
                SaManager::getLog()->warn('当前 StpLogic 不支持 extra 扩展参数模式，传入的 extra 参数将被忽略');
            }
        }

        // 5、如果全局配置未启动动态 activeTimeout 功能，但是此次登录却传入了 activeTimeout 参数，那么就打印警告信息
        if (!$this->getConfigOrGlobal()->getDynamicActiveTimeout() && $loginParameter->getActiveTimeout() !== null) {
            SaManager::getLog()->warn('当前全局配置未开启动态 activeTimeout 功能，传入的 activeTimeout 参数将被忽略');
        }
    }

    /**
     * 获取指定账号 id 的登录会话数据，如果获取不到则创建并返回
     */
    public function getOrCreateLoginSession(mixed $id): string
    {
        $tokenValue = $this->getTokenValueByLoginId($id);
        if ($tokenValue === null) {
            $tokenValue = $this->createLoginSession($id, $this->createSaLoginParameter());
        }
        return $tokenValue;
    }

    // --- 注销 (根据 token)

    /**
     * 在当前客户端会话注销
     */
    public function logout(?SaLogoutParameter $logoutParameter = null): void
    {
        if ($logoutParameter === null) {
            $logoutParameter = $this->createSaLogoutParameter();
        }
        // 1、如果本次请求连 Token 都没有提交，那么它本身也不属于登录状态，此时无需执行任何操作
        $tokenValue = $this->getTokenValue();
        if (SaFoxUtil::isEmpty($tokenValue)) {
            return;
        }

        // 2、如果打开了 Cookie 模式，则先把 Cookie 数据清除掉
        if ($this->getConfigOrGlobal()->getIsReadCookie()) {
            $cfg = $this->getConfigOrGlobal()->getCookie();
            $cookie = (new SaCookie())
                ->setName($this->getTokenName())
                ->setValue(null)
                // 有效期指定为0，做到以增代删
                ->setMaxAge(0)
                ->setDomain($cfg->getDomain())
                ->setPath($cfg->getPath())
                ->setSecure($cfg->getSecure())
                ->setHttpOnly($cfg->getHttpOnly())
                ->setSameSite($cfg->getSameSite());
            SaHolder::getResponse()->addCookieObject($cookie);
        }

        // 3、然后从当前 Storage 存储器里删除 Token
        $storage = SaHolder::getStorage();
        $storage->delete($this->splicingKeyJustCreatedSave());

        // 4、清除当前上下文的 [ 活跃度校验 check 标记 ]
        $storage->delete(SaTokenConsts::TOKEN_ACTIVE_TIMEOUT_CHECKED_KEY);

        // 5、清除这个 token 的其它相关信息
        if ($logoutParameter->getRange() === SaLogoutRange::TOKEN) {
            $this->logoutByTokenValue($tokenValue, $logoutParameter);
        } else {
            $loginId = $this->getLoginIdByTokenNotThinkFreeze($tokenValue);
            if ($loginId !== null) {
                if (!$logoutParameter->getIsKeepFreezeOps() && $this->isFreeze($tokenValue)) {
                    return;
                }
                $this->logout($loginId, $logoutParameter);
            }
        }
    }

    /**
     * 注销下线，根据指定 token
     */
    public function logoutByTokenValue(string $tokenValue, ?SaLogoutParameter $logoutParameter = null): void
    {
        if ($logoutParameter === null) {
            $logoutParameter = $this->createSaLogoutParameter();
        }
        $this->logoutByTokenValueWork($tokenValue, $logoutParameter->setMode(SaLogoutMode::LOGOUT));
    }

    /**
     * 踢人下线，根据指定 token
     * <p> 当对方再次访问系统时，会抛出 NotLoginException 异常，场景值=-5 </p>
     */
    public function kickoutByTokenValue(string $tokenValue, ?SaLogoutParameter $logoutParameter = null): void
    {
        if ($logoutParameter === null) {
            $logoutParameter = $this->createSaLogoutParameter();
        }
        $this->logoutByTokenValueWork($tokenValue, $logoutParameter->setMode(SaLogoutMode::KICKOUT));
    }

    /**
     * 顶人下线，根据指定 token
     * <p> 当对方再次访问系统时，会抛出 NotLoginException 异常，场景值=-4 </p>
     */
    public function replacedByTokenValue(string $tokenValue, ?SaLogoutParameter $logoutParameter = null): void
    {
        if ($logoutParameter === null) {
            $logoutParameter = $this->createSaLogoutParameter();
        }
        $this->logoutByTokenValueWork($tokenValue, $logoutParameter->setMode(SaLogoutMode::REPLACED));
    }

    /**
     * [work] 注销下线，根据指定 token 、注销参数
     */
    public function logoutByTokenValueWork(string $tokenValue, SaLogoutParameter $logoutParameter): void
    {
        // 1、判断一下：如果此 token 映射的是一个无效 loginId，则此处立即返回，不需要再往下处理了
        //        如果不提前截止，则后续的操作可能会写入意外数据
        $loginId = $this->getLoginIdByTokenNotThinkFreeze($tokenValue);
        if (SaFoxUtil::isEmpty($loginId)) {
            return;
        }
        if (!$logoutParameter->getIsKeepFreezeOps() && $this->isFreeze($tokenValue)) {
            return;
        }

        // 2、清除这个 token 的最后活跃时间记录
        if ($this->isOpenCheckActiveTimeout()) {
            $this->clearLastActive($tokenValue);
        }

        // 3、清除 Token-Session
        if (!$logoutParameter->getIsKeepTokenSession()) {
            $this->deleteTokenSession($tokenValue);
        }

        // 4、清理或更改 Token 映射
        // 5、发布事件通知
        //        SaLogoutMode.LOGOUT：注销下线
        if ($logoutParameter->getMode() === SaLogoutMode::LOGOUT) {
            $this->deleteTokenToIdMapping($tokenValue);
            SaTokenEventCenter::doLogout($this->loginType, $loginId, $tokenValue);
        }
        //        SaLogoutMode.KICKOUT：踢人下线
        if ($logoutParameter->getMode() === SaLogoutMode::KICKOUT) {
            $this->updateTokenToIdMapping($tokenValue, NotLoginException::KICK_OUT);
            SaTokenEventCenter::doKickout($this->loginType, $loginId, $tokenValue);
        }
        //        SaLogoutMode.REPLACED：顶人下线
        if ($logoutParameter->getMode() === SaLogoutMode::REPLACED) {
            $this->updateTokenToIdMapping($tokenValue, NotLoginException::BE_REPLACED);
            SaTokenEventCenter::doReplaced($this->loginType, $loginId, $tokenValue);
        }

        // 6、清理这个账号的 Account-Session 上的 terminal 信息，并且尝试注销掉 Account-Session
        $session = $this->getSessionByLoginId($loginId, false);
        if ($session !== null) {
            $session->removeTerminal($tokenValue);
            $session->logoutByTerminalCountToZero();
        }
    }

    // --- 注销 (根据 loginId)

    /**
     * 会话注销，根据账号id 和 注销参数（重载分发）
     */
    public function logoutByLoginId(mixed $loginId, mixed $arg = null): void
    {
        if ($arg instanceof SaLogoutParameter) {
            $logoutParameter = $arg;
        } elseif (is_string($arg) || $arg === null) {
            $logoutParameter = $this->createSaLogoutParameter()->setDeviceType($arg);
        } else {
            throw (new SaTokenException('注销参数类型不合法'))->setCode(SaErrorCode::CODE_10003);
        }
        $this->logoutByLoginIdWork($loginId, $logoutParameter->setMode(SaLogoutMode::LOGOUT));
    }

    /**
     * 踢人下线，根据账号id（重载分发）
     * <p> 当对方再次访问系统时，会抛出 NotLoginException 异常，场景值=-5 </p>
     */
    public function kickoutByLoginId(mixed $loginId, mixed $arg = null): void
    {
        if ($arg instanceof SaLogoutParameter) {
            $logoutParameter = $arg;
        } elseif (is_string($arg) || $arg === null) {
            $logoutParameter = $this->createSaLogoutParameter()->setDeviceType($arg);
        } else {
            throw (new SaTokenException('注销参数类型不合法'))->setCode(SaErrorCode::CODE_10003);
        }
        $this->logoutByLoginIdWork($loginId, $logoutParameter->setMode(SaLogoutMode::KICKOUT));
    }

    /**
     * 顶人下线，根据账号id（重载分发）
     * <p> 当对方再次访问系统时，会抛出 NotLoginException 异常，场景值=-4 </p>
     */
    public function replacedByLoginId(mixed $loginId, mixed $arg = null): void
    {
        if ($arg instanceof SaLogoutParameter) {
            $logoutParameter = $arg;
        } elseif (is_string($arg) || $arg === null) {
            $logoutParameter = $this->createSaLogoutParameter()->setDeviceType($arg);
        } else {
            throw (new SaTokenException('注销参数类型不合法'))->setCode(SaErrorCode::CODE_10003);
        }
        $this->logoutByLoginIdWork($loginId, $logoutParameter->setMode(SaLogoutMode::REPLACED));
    }

    /**
     * [work] 会话注销，根据账号id 和 注销参数
     */
    public function logoutByLoginIdWork(mixed $loginId, SaLogoutParameter $logoutParameter): void
    {
        // 1、获取此账号的 Account-Session，上面记录了此账号的所有登录客户端数据
        $session = $this->getSessionByLoginId($loginId, false);
        if ($session !== null) {

            // 2、遍历此 SaTerminalInfo 客户端列表，清除相关数据
            $terminalList = $session->terminalListCopy();
            foreach ($terminalList as $terminal) {
                // 不符合 deviceType 的跳过
                if (SaFoxUtil::isNotEmpty($logoutParameter->getDeviceType()) && !SaFoxUtil::equals($logoutParameter->getDeviceType(), $terminal->getDeviceType())) {
                    continue;
                }
                // 不符合 deviceId 的跳过
                if (SaFoxUtil::isNotEmpty($logoutParameter->getDeviceId()) && !SaFoxUtil::equals($logoutParameter->getDeviceId(), $terminal->getDeviceId())) {
                    continue;
                }
                $this->removeTerminalWork($session, $terminal, $logoutParameter);
            }

            // 3、如果代码走到这里的时候，此账号已经没有客户端在登录了，则直接注销掉这个 Account-Session
            if ($logoutParameter->getMode() === SaLogoutMode::REPLACED) {
                // 因为调用顶替下线时，一般都是在新客户端正在登录，所以此种情况不需要清除该账号的 Account-Session
                // 如果清除了 Account-Session，将可能导致 Account-Session 被注销后又立刻创建出来，造成不必要的性能浪费
            } else {
                $session->logoutByTerminalCountToZero();
            }
        }
    }

    // --- 注销 (会话管理辅助方法)

    /**
     * 在 Account-Session 上移除 Terminal 信息 (注销下线方式)
     */
    public function removeTerminalByLogout(SaSession $session, SaTerminalInfo $terminal): void
    {
        $this->removeTerminalWork($session, $terminal, $this->createSaLogoutParameter()->setMode(SaLogoutMode::LOGOUT));
    }

    /**
     * 在 Account-Session 上移除 Terminal 信息 (踢人下线方式)
     */
    public function removeTerminalByKickout(SaSession $session, SaTerminalInfo $terminal): void
    {
        $this->removeTerminalWork($session, $terminal, $this->createSaLogoutParameter()->setMode(SaLogoutMode::KICKOUT));
    }

    /**
     * 在 Account-Session 上移除 Terminal 信息 (顶人下线方式)
     */
    public function removeTerminalByReplaced(SaSession $session, SaTerminalInfo $terminal): void
    {
        $this->removeTerminalWork($session, $terminal, $this->createSaLogoutParameter()->setMode(SaLogoutMode::REPLACED));
    }

    /**
     * 在 Account-Session 上移除 Terminal 信息 (内部方法，仅为减少重复代码，外部调用意义不大)
     */
    public function removeTerminalWork(SaSession $session, SaTerminalInfo $terminal, SaLogoutParameter $logoutParameter): void
    {
        $loginId = $session->getLoginId();
        $tokenValue = $terminal->getTokenValue();

        // 1、从 Account-Session 上清除此设备信息
        $session->removeTerminal($tokenValue);

        // 2、清除这个 token 的最后活跃时间记录
        if ($this->isOpenCheckActiveTimeout()) {
            $this->clearLastActive($tokenValue);
        }

        // 3、清除这个 token 的 Token-Session 对象
        if (!$logoutParameter->getIsKeepTokenSession()) {
            $this->deleteTokenSession($tokenValue);
        }

        // 4、清理或更改 Token 映射
        // 5、发布事件通知
        //        SaLogoutMode.LOGOUT：注销下线
        if ($logoutParameter->getMode() === SaLogoutMode::LOGOUT) {
            $this->deleteTokenToIdMapping($tokenValue);
            SaTokenEventCenter::doLogout($this->loginType, $loginId, $tokenValue);
        }
        //        SaLogoutMode.KICKOUT：踢人下线
        if ($logoutParameter->getMode() === SaLogoutMode::KICKOUT) {
            $this->updateTokenToIdMapping($tokenValue, NotLoginException::KICK_OUT);
            SaTokenEventCenter::doKickout($this->loginType, $loginId, $tokenValue);
        }
        //        SaLogoutMode.REPLACED：顶人下线
        if ($logoutParameter->getMode() === SaLogoutMode::REPLACED) {
            $this->updateTokenToIdMapping($tokenValue, NotLoginException::BE_REPLACED);
            SaTokenEventCenter::doReplaced($this->loginType, $loginId, $tokenValue);
        }
    }

    /**
     * 如果指定账号 id、设备类型的登录客户端已经超过了指定数量，则按照登录时间顺序，把最开始登录的给注销掉
     *
     * @param mixed $loginId 账号id
     * @param ?SaSession $session 此账号的 Account-Session 对象，可填写 null，框架将自动获取
     * @param ?string $deviceType 设备类型（填 null 代表注销此账号所有设备类型的登录）
     * @param int $maxLoginCount 最大登录数量，超过此数量的将被注销
     * @param ?SaLogoutMode $logoutMode 超出的客户端将以何种方式被注销
     */
    public function logoutByMaxLoginCount(mixed $loginId, ?SaSession $session, ?string $deviceType, int $maxLoginCount, ?SaLogoutMode $logoutMode): void
    {
        // 1、如果调用者提供的  Account-Session 对象为空，则我们先手动获取一下
        if ($session === null) {
            $session = $this->getSessionByLoginId($loginId, false);
            if ($session === null) {
                return;
            }
        }

        // 2、获取这个账号指定设备类型下的所有登录客户端
        $list = $session->getTerminalListByDeviceType($deviceType);

        // 3、按照登录时间倒叙，超过 maxLoginCount 数量的，全部注销掉
        for ($i = 0; $i < count($list) - $maxLoginCount; $i++) {
            $this->removeTerminalWork($session, $list[$i], $this->createSaLogoutParameter()->setMode($logoutMode));
        }

        // 4、如果代码走到这里的时候，此账号已经没有客户端在登录了，则直接注销掉这个 Account-Session
        $session->logoutByTerminalCountToZero();
    }

    // ---- 会话查询

    /**
     * 判断当前会话是否已经登录
     *
     * @return bool 已登录返回 true，未登录返回 false
     */
    public function isLogin(): bool
    {
        // 判断条件：
        //        1、获取到的 loginId 不为 null，
        //        2、并且不在异常项集合里（此项在 getLoginIdDefaultNull() 方法里完成判断）
        return $this->getLoginIdDefaultNull() !== null;
    }

    /**
     * 判断指定账号是否已经登录
     *
     * @return bool 已登录返回 true，未登录返回 false
     */
    public function isLoginById(mixed $loginId): bool
    {
        // 判断条件：能否根据 loginId 查询到对应的 terminal 值
        return !empty($this->getTerminalListByLoginId($loginId, null));
    }

    /**
     * 检验当前会话是否已经登录，如未登录，则抛出异常
     */
    public function checkLogin(): void
    {
        // 效果与 getLoginId() 相同，只是 checkLogin() 更加语义化一些
        $this->getLoginId();
    }

    /**
     * 获取当前会话账号id，如果未登录，则抛出异常
     */
    public function getLoginId(): mixed
    {
        // 1、先判断一下当前会话是否正在 [ 临时身份切换 ], 如果是则返回临时身份
        if ($this->isSwitch()) {
            return $this->getSwitchLoginId();
        }

        // 2、如果前端没有提交 token，则抛出异常: 未能读取到有效 token
        $tokenValue = $this->getTokenValueNoPrefixThrow(true);
        if (SaFoxUtil::isEmpty($tokenValue)) {
            throw NotLoginException::newInstance($this->loginType, NotLoginException::NOT_TOKEN, NotLoginException::NOT_TOKEN_MESSAGE)
                ->setCode(SaErrorCode::CODE_11011);
        }

        // 3、查找此 token 对应的 loginId，如果找不到则抛出：token 无效
        $loginId = $this->getLoginIdNotHandle($tokenValue);
        if (SaFoxUtil::isEmpty($loginId)) {
            throw NotLoginException::newInstance($this->loginType, NotLoginException::INVALID_TOKEN, NotLoginException::INVALID_TOKEN_MESSAGE, $tokenValue)
                ->setCode(SaErrorCode::CODE_11012);
        }

        // 4、如果这个 token 指向的是值是：过期标记，则抛出：token 已过期
        if ($loginId === NotLoginException::TOKEN_TIMEOUT) {
            throw NotLoginException::newInstance($this->loginType, NotLoginException::TOKEN_TIMEOUT, NotLoginException::TOKEN_TIMEOUT_MESSAGE, $tokenValue)
                ->setCode(SaErrorCode::CODE_11013);
        }

        // 5、如果这个 token 指向的是值是：被顶替标记，则抛出：token 已被顶下线
        if ($loginId === NotLoginException::BE_REPLACED) {
            throw NotLoginException::newInstance($this->loginType, NotLoginException::BE_REPLACED, NotLoginException::BE_REPLACED_MESSAGE, $tokenValue)
                ->setCode(SaErrorCode::CODE_11014);
        }

        // 6、如果这个 token 指向的是值是：被踢下线标记，则抛出：token 已被踢下线
        if ($loginId === NotLoginException::KICK_OUT) {
            throw NotLoginException::newInstance($this->loginType, NotLoginException::KICK_OUT, NotLoginException::KICK_OUT_MESSAGE, $tokenValue)
                ->setCode(SaErrorCode::CODE_11015);
        }

        // 7、token 活跃频率检查
        $this->checkActiveTimeoutByConfig($tokenValue);

        // ------ 至此，loginId 已经是一个合法的值，代表当前会话是一个正常的登录状态了

        // 8、返回 loginId
        return $loginId;
    }

    /**
     * 获取当前会话账号id, 如果未登录，则返回默认值
     */
    public function getLoginIdOrDefault(mixed $defaultValue): mixed
    {
        // 1、先正常获取一下当前会话的 loginId
        $loginId = $this->getLoginIdDefaultNull();

        // 2、如果 loginId 为 null，则返回默认值
        if ($loginId === null) {
            return $defaultValue;
        }
        // 3、loginId 不为 null，则开始尝试类型转换
        if ($defaultValue === null) {
            return $loginId;
        }
        return SaFoxUtil::getValueByType($loginId, get_debug_type($defaultValue));
    }

    /**
     * 获取当前会话账号id, 如果未登录，则返回null
     */
    public function getLoginIdDefaultNull(): mixed
    {
        // 1、先判断一下当前会话是否正在 [ 临时身份切换 ], 如果是则返回临时身份
        if ($this->isSwitch()) {
            return $this->getSwitchLoginId();
        }

        // 2、如果前端连 token 都没有提交，则直接返回 null
        $tokenValue = $this->getTokenValue();
        if ($tokenValue === null) {
            return null;
        }

        // 3、根据 token 找到对应的 loginId，如果 loginId 为 null 或者属于异常标记里面，均视为未登录, 统一返回 null
        $loginId = $this->getLoginIdNotHandle($tokenValue);
        if (!$this->isValidLoginId($loginId)) {
            return null;
        }

        // 4、如果 token 已被冻结，也返回 null
        if ($this->getTokenActiveTimeoutByToken($tokenValue) === SaTokenDao::NOT_VALUE_EXPIRE) {
            return null;
        }

        // 5、执行到此，证明此 loginId 已经是个正常合法的账号id了，可以返回
        return $loginId;
    }

    /**
     * 获取当前会话账号id, 并转换为 String 类型
     */
    public function getLoginIdAsString(): string
    {
        return (string)$this->getLoginId();
    }

    /**
     * 获取当前会话账号id, 并转换为 int 类型
     */
    public function getLoginIdAsInt(): int
    {
        return (int)$this->getLoginId();
    }

    /**
     * 获取当前会话账号id, 并转换为 long 类型
     */
    public function getLoginIdAsLong(): int
    {
        return (int)$this->getLoginId();
    }

    /**
     * 获取指定 token 对应的账号id，如果 token 无效或 token 处于被踢、被顶、被冻结等状态，则返回 null
     */
    public function getLoginIdByToken(string $tokenValue): mixed
    {
        $loginId = $this->getLoginIdByTokenNotThinkFreeze($tokenValue);

        if (SaFoxUtil::isNotEmpty($loginId)) {
            // 如果 token 已被冻结，也返回 null
            $activeTimeout = $this->getTokenActiveTimeoutByToken($tokenValue);
            if ($activeTimeout === SaTokenDao::NOT_VALUE_EXPIRE) {
                return null;
            }
        }

        return $loginId;
    }

    /**
     * 获取指定 token 对应的账号id，如果 token 无效或 token 处于被踢、被顶等状态 (不考虑被冻结)，则返回 null
     */
    public function getLoginIdByTokenNotThinkFreeze(string $tokenValue): mixed
    {
        // 1、如果提供的 token 为空，则直接返回 null
        if (SaFoxUtil::isEmpty($tokenValue)) {
            return null;
        }

        // 2、查找此 token 对应的 loginId，如果找不到或找的到但属于无效值，则返回 null
        $loginId = $this->getLoginIdNotHandle($tokenValue);
        if (!$this->isValidLoginId($loginId)) {
            return null;
        }

        // 3、返回
        return $loginId;
    }

    /**
     * 获取指定 token 对应的账号id （不做任何特殊处理）
     */
    public function getLoginIdNotHandle(string $tokenValue): ?string
    {
        return $this->getSaTokenDao()->get($this->splicingKeyTokenValue($tokenValue));
    }

    /**
     * 获取当前 Token 的扩展信息（此函数只在jwt模式下生效）
     */
    public function getExtra(string $key): mixed
    {
        throw (new ApiDisabledException('只有在集成 sa-token-jwt 插件后才可以使用 extra 扩展参数'))->setCode(SaErrorCode::CODE_11031);
    }

    /**
     * 获取指定 Token 的扩展信息（此函数只在jwt模式下生效）
     */
    public function getExtraByToken(string $tokenValue, string $key): mixed
    {
        throw (new ApiDisabledException('只有在集成 sa-token-jwt 插件后才可以使用 extra 扩展参数'))->setCode(SaErrorCode::CODE_11031);
    }

    // ---- 其它操作

    /**
     * 判断一个 loginId 是否是有效的 (判断标准：不为 null、空字符串，且不在异常标记项里面)
     */
    public function isValidLoginId(mixed $loginId): bool
    {
        return SaFoxUtil::isNotEmpty($loginId) && !in_array((string)$loginId, NotLoginException::ABNORMAL_LIST, true);
    }

    /**
     * 判断一个 token 是否是有效的 (判断标准：使用此 token 查询到的 loginId 不为 Empty )
     */
    public function isValidToken(string $tokenValue): bool
    {
        $loginId = $this->getLoginIdByToken($tokenValue);
        return SaFoxUtil::isNotEmpty($loginId);
    }

    /**
     * 存储 token - id 映射关系
     */
    public function saveTokenToIdMapping(string $tokenValue, mixed $loginId, int $timeout): void
    {
        $this->getSaTokenDao()->set($this->splicingKeyTokenValue($tokenValue), (string)$loginId, $timeout);
    }

    /**
     * 更改 token - id 映射关系
     */
    public function updateTokenToIdMapping(string $tokenValue, mixed $loginId): void
    {
        // 先判断一下，是否传入了空值
        SaTokenException::notTrue(SaFoxUtil::isEmpty($loginId), 'loginId 不能为空', SaErrorCode::CODE_11003);

        // 更新缓存中的 token 指向
        $this->getSaTokenDao()->update($this->splicingKeyTokenValue($tokenValue), (string)$loginId);
    }

    /**
     * 删除 token - id 映射
     */
    public function deleteTokenToIdMapping(string $tokenValue): void
    {
        $this->getSaTokenDao()->delete($this->splicingKeyTokenValue($tokenValue));
    }

    // ------------------- Account-Session 相关 -------------------

    /**
     * 获取指定 key 的 SaSession, 如果该 SaSession 尚未创建，isCreate = 是否立即新建并返回
     *
     * @param string $sessionId SessionId
     * @param bool $isCreate 是否新建
     * @param ?int $timeout 如果这个 SaSession 是新建的，则使用此值作为过期值（单位：秒），可填 null，代表使用全局 timeout 值
     * @param ?callable $appendOperation 如果这个 SaSession 是新建的，则要追加执行的动作，可填 null，代表无追加动作
     */
    public function getSessionBySessionId(string $sessionId, bool $isCreate = false, ?int $timeout = null, ?callable $appendOperation = null): ?SaSession
    {
        // 如果提供的 sessionId 为 null，则直接返回 null
        if (SaFoxUtil::isEmpty($sessionId)) {
            throw (new SaTokenException('SessionId 不能为空'))->setCode(SaErrorCode::CODE_11072);
        }

        // 先检查这个 SaSession 是否已经存在，如果不存在且 isCreate=true，则新建并返回
        $session = $this->getSaTokenDao()->getSession($sessionId);

        if ($session === null && $isCreate) {
            // 创建这个 SaSession
            $session = (SaStrategy::instance()->createSession)($sessionId);

            // 追加操作
            if ($appendOperation !== null) {
                $appendOperation($session);
            }

            // 如果未提供 timeout，则根据相应规则设定默认的 timeout
            if ($timeout === null) {
                // 如果是 Token-Session，则使用对用 token 的有效期，使 token 和 token-session 保持相同ttl，同步失效
                if (SaTokenConsts::SESSION_TYPE__TOKEN === $session->getType()) {
                    $timeout = $this->getTokenTimeout((string)$session->getToken());
                    if ($timeout === SaTokenDao::NOT_VALUE_EXPIRE) {
                        $timeout = $this->getConfigOrGlobal()->getTimeout();
                    }
                } else {
                    // 否则使用全局配置的 timeout
                    $timeout = $this->getConfigOrGlobal()->getTimeout();
                }
            }

            // 将这个 SaSession 入库
            $this->getSaTokenDao()->setSession($session, $timeout);
        }
        return $session;
    }

    /**
     * 获取指定 key 的 SaSession, 如果该 SaSession 尚未创建，则返回 null
     */
    public function getSessionBySessionIdDefault(string $sessionId): ?SaSession
    {
        return $this->getSessionBySessionId($sessionId, false, null, null);
    }

    /**
     * 获取指定账号 id 的 Account-Session, 如果该 SaSession 尚未创建，isCreate=是否新建并返回
     *
     * @param mixed $loginId 账号id
     * @param bool $isCreate 是否新建
     * @param ?int $timeout 如果这个 SaSession 是新建的，则使用此值作为过期值（单位：秒），可填 null，代表使用全局 timeout 值
     */
    public function getSessionByLoginId(mixed $loginId, bool $isCreate = true, ?int $timeout = null): ?SaSession
    {
        if (SaFoxUtil::isEmpty($loginId)) {
            throw (new SaTokenException('Account-Session 获取失败：loginId 不能为空'));
        }
        return $this->getSessionBySessionId($this->splicingKeySession($loginId), $isCreate, $timeout, function (SaSession $session) use ($loginId) {
            // 这里是该 Account-Session 首次创建时才会被执行的方法：
            //        设定这个 SaSession 的各种基础信息：类型、账号体系、账号id
            $session->setType(SaTokenConsts::SESSION_TYPE__ACCOUNT);
            $session->setLoginType($this->getLoginType());
            $session->setLoginId($loginId);
        });
    }

    /**
     * 获取当前已登录账号的 Account-Session, 如果该 SaSession 尚未创建，isCreate=是否新建并返回
     */
    public function getSession(bool $isCreate = true): SaSession
    {
        return $this->getSessionByLoginId($this->getLoginId(), $isCreate);
    }

    // ------------------- Token-Session 相关 -------------------

    /**
     * 获取指定 token 的 Token-Session，如果该 SaSession 尚未创建，isCreate代表是否新建并返回
     */
    public function getTokenSessionByToken(string $tokenValue, bool $isCreate = true): ?SaSession
    {
        // 1、token 为空，不允许创建
        if (SaFoxUtil::isEmpty($tokenValue)) {
            throw (new SaTokenException('Token-Session 获取失败：token 为空'))->setCode(SaErrorCode::CODE_11073);
        }

        // 2、如果能查询到旧记录，则直接返回
        $sessionId = $this->splicingKeyTokenSession($tokenValue);
        $tokenSession = $this->getSaTokenDao()->getSession($sessionId);
        if ($tokenSession !== null) {
            return $tokenSession;
        }
        // 以下是查不到的情况

        // 3、指定了不需要创建，返回 null
        if (!$isCreate) {
            return null;
        }
        // 以下是需要创建的情况

        // 4、检查一下这个 token 是否为有效 token，无效 token 不允许创建
        if ($this->getConfigOrGlobal()->getTokenSessionCheckLogin() && !$this->isValidToken($tokenValue)) {
            throw (new SaTokenException('Token-Session 获取失败，token 无效: ' . $tokenValue))->setCode(SaErrorCode::CODE_11074);
        }

        // 5、创建 Token-Session 并返回
        return $this->getSessionBySessionId($sessionId, true, null, function (SaSession $session) use ($tokenValue) {
            // 这里是该 Token-Session 首次创建时才会被执行的方法：
            //        设定这个 SaSession 的各种基础信息：类型、账号体系、Token 值
            $session->setType(SaTokenConsts::SESSION_TYPE__TOKEN);
            $session->setLoginType($this->getLoginType());
            $session->setToken($tokenValue);
        });
    }

    /**
     * 获取当前 token 的 Token-Session，如果该 SaSession 尚未创建，isCreate代表是否新建并返回
     */
    public function getTokenSession(bool $isCreate = true): SaSession
    {
        $tokenValue = $this->getTokenValue();
        $this->checkActiveTimeoutByConfig($tokenValue);
        return $this->getTokenSessionByToken($tokenValue, $isCreate);
    }

    /**
     * 获取当前匿名 Token-Session （可在未登录情况下使用的 Token-Session）
     */
    public function getAnonTokenSession(bool $isCreate = true): ?SaSession
    {
        /*
         * 情况1、如果调用方提供了有效 Token，则：直接返回其 [Token-Session]
         * 情况2、如果调用方提供了无效 Token，或根本没有提供 Token，则：创建新 Token -> 返回 [ Token-Session ]
         */
        $tokenValue = $this->getTokenValue();

        // q1 —— 判断这个 Token 是否有效，两个条件符合其一即可：
        /*
         * 条件1、能查出 Token-Session
         * 条件2、能查出 LoginId
         */
        if (SaFoxUtil::isNotEmpty($tokenValue)) {

            // 符合条件1
            $session = $this->getTokenSessionByToken($tokenValue, false);
            if ($session !== null) {
                return $session;
            }

            // 符合条件2
            $loginId = $this->getLoginIdNotHandle($tokenValue);
            if ($this->isValidLoginId($loginId)) {
                return $this->getTokenSessionByToken($tokenValue, $isCreate);
            }
        }

        // q2 —— 此时q2分两种情况：
        /*
         * 情况 2.1、isCreate=true：说明调用方想让框架帮其创建一个 SaSession，那框架就创建并返回
         * 情况 2.2、isCreate=false：说明调用方并不想让框架帮其创建一个 SaSession，那框架就直接返回 null
         */
        if ($isCreate) {
            // 随机创建一个 Token
            $tokenValue = (SaStrategy::instance()->generateUniqueToken)(
                'token',
                $this->getConfigOfMaxTryTimes($this->createSaLoginParameter()),
                function () {
                    return $this->createTokenValue(null, null, $this->getConfigOrGlobal()->getTimeout(), null);
                },
                function (string $token) {
                    return $this->getTokenSessionByToken($token, false) === null;
                }
            );

            // 写入此 token 的最后活跃时间
            if ($this->isOpenCheckActiveTimeout()) {
                $this->setLastActiveToNow($tokenValue, null, null);
            }

            // 在当前上下文写入此 TokenValue
            $this->setTokenValue($tokenValue);

            // 返回其 Token-Session 对象
            return $this->getSessionBySessionId($this->splicingKeyTokenSession($tokenValue), $isCreate, $this->getConfigOrGlobal()->getTimeout(), function (SaSession $session) use ($tokenValue) {
                // 这里是该 Anon-Token-Session 首次创建时才会被执行的方法：
                //        设定这个 SaSession 的各种基础信息：类型、账号体系、Token 值
                $session->setType(SaTokenConsts::SESSION_TYPE__ANON);
                $session->setLoginType($this->getLoginType());
                $session->setToken($tokenValue);
            });
        }

        return null;
    }

    /**
     * 删除指定 token 的 Token-Session
     */
    public function deleteTokenSession(string $tokenValue): void
    {
        $this->getSaTokenDao()->delete($this->splicingKeyTokenSession($tokenValue));
    }

    // ------------------- Active-Timeout token 最低活跃度 验证相关 -------------------

    /**
     * 写入指定 token 的 [ 最后活跃时间 ] 为当前时间戳
     *
     * @param string $tokenValue 指定token
     * @param ?int $activeTimeout 这个 token 的最低活跃频率，单位：秒，填 null 代表使用全局配置的 activeTimeout 值
     * @param ?int $timeout 保存数据时使用的 ttl 值，单位：秒，填 null 代表使用全局配置的 timeout 值
     */
    protected function setLastActiveToNow(string $tokenValue, ?int $activeTimeout, ?int $timeout): void
    {
        // 如果提供的 timeout 为null，则使用全局配置的 timeout 值
        $config = $this->getConfigOrGlobal();
        if ($timeout === null) {
            $timeout = $config->getTimeout();
        }
        // activeTimeout 变量无需赋值默认值，因为当缓存中没有这个值时，会自动使用全局配置的值

        // 将此 token 的 [ 最后活跃时间 ] 标记为当前时间戳
        $key = $this->splicingKeyLastActiveTime($tokenValue);
        $value = (string)(int)(microtime(true) * 1000);
        if ($config->getDynamicActiveTimeout() && $activeTimeout !== null) {
            $value .= ',' . $activeTimeout;
        }
        $this->getSaTokenDao()->set($key, $value, $timeout);
    }

    /**
     * 续签指定 token：将这个 token 的 [ 最后活跃时间 ] 更新为当前时间戳
     */
    public function updateLastActiveToNow(string $tokenValue): void
    {
        $key = $this->splicingKeyLastActiveTime($tokenValue);
        $value = (string)(new SaValue2Box((int)(microtime(true) * 1000), $this->getTokenUseActiveTimeout($tokenValue)));
        $this->getSaTokenDao()->update($key, $value);
    }

    /**
     * 续签当前 token：(将 [最后操作时间] 更新为当前时间戳)
     *
     * <h2>
     *     请注意: 即使 token 已被冻结 也可续签成功，
     *     如果此场景下需要提示续签失败，可在此之前调用 checkActiveTimeout() 强制检查是否冻结即可
     * </h2>
     */
    public function updateLastActiveToNowByCurrent(): void
    {
        $this->updateLastActiveToNow((string)$this->getTokenValue());
    }

    /**
     * 清除指定 Token 的 [ 最后活跃时间记录 ]
     */
    protected function clearLastActive(string $tokenValue): void
    {
        $this->getSaTokenDao()->delete($this->splicingKeyLastActiveTime($tokenValue));
    }

    /**
     * 判断指定 token 是否已被冻结
     */
    public function isFreeze(string $tokenValue): bool
    {
        // 1、获取这个 token 的剩余活跃有效期
        $activeTimeout = $this->getTokenActiveTimeoutByToken($tokenValue);

        // 2、值为 -1 代表此 token 已经被设置永不冻结
        if ($activeTimeout === SaTokenDao::NEVER_EXPIRE) {
            return false;
        }

        // 3、值为 -2 代表已被冻结
        if ($activeTimeout === SaTokenDao::NOT_VALUE_EXPIRE) {
            return true;
        }
        return false;
    }

    /**
     * 根据全局配置决定是否校验指定 token 的活跃度
     */
    public function checkActiveTimeoutByConfig(?string $tokenValue): void
    {
        if ($this->isOpenCheckActiveTimeout()) {
            // storage.get(key, () -> {}) 可以避免一次请求多次校验，造成不必要的性能消耗
            $storage = SaHolder::getStorage();
            if ($storage->get(SaTokenConsts::TOKEN_ACTIVE_TIMEOUT_CHECKED_KEY) === null) {

                // 1、检查此 token 的最后活跃时间是否已经超过了 active-timeout 的限制，如果是则代表其已被冻结，需要抛出：token 已被冻结
                $this->checkActiveTimeout($tokenValue);

                // 2、如果配置了自动续签功能, 则: 更新这个 token 的最后活跃时间 （注意此处的续签是在续 active-timeout，而非 timeout）
                if ((SaStrategy::instance()->autoRenew)($this)) {
                    $this->updateLastActiveToNow((string)$tokenValue);
                }

                $storage->set(SaTokenConsts::TOKEN_ACTIVE_TIMEOUT_CHECKED_KEY, true);
            }
        }
    }

    /**
     * 检查指定 token 是否已被冻结，如果是则抛出异常
     */
    public function checkActiveTimeout(string $tokenValue): void
    {
        if ($this->isFreeze($tokenValue)) {
            throw NotLoginException::newInstance($this->loginType, NotLoginException::TOKEN_FREEZE, NotLoginException::TOKEN_FREEZE_MESSAGE, $tokenValue)
                ->setCode(SaErrorCode::CODE_11016);
        }
    }

    /**
     * 检查当前 token 是否已被冻结，如果是则抛出异常
     */
    public function checkActiveTimeoutByCurrentToken(): void
    {
        $this->checkActiveTimeout((string)$this->getTokenValue());
    }

    /**
     * 获取指定 token 在缓存中的 activeTimeout 值，如果不存在则返回 null
     */
    public function getTokenUseActiveTimeout(string $tokenValue): ?int
    {
        // 在未启用动态 activeTimeout 功能时，直接返回 null
        if (!$this->getConfigOrGlobal()->getDynamicActiveTimeout()) {
            return null;
        }

        // 先取出这个 token 的最后活跃时间值
        $key = $this->splicingKeyLastActiveTime($tokenValue);
        $value = $this->getSaTokenDao()->get($key);

        // 解析，无值的情况下返回 null
        $box = new SaValue2Box($value);
        return $box->getValue2AsLongOrDefault(null);
    }

    /**
     * 获取指定 token 在缓存中的 activeTimeout 值，如果不存在则返回全局配置的 activeTimeout 值
     */
    public function getTokenUseActiveTimeoutOrGlobalConfig(string $tokenValue): int
    {
        $activeTimeout = $this->getTokenUseActiveTimeout($tokenValue);
        if ($activeTimeout === null) {
            return $this->getConfigOrGlobal()->getActiveTimeout();
        }
        return $activeTimeout;
    }

    /**
     * 获取指定 token 的最后活跃时间（13位时间戳），如果不存在则返回 -2
     */
    public function getTokenLastActiveTime(string $tokenValue): int
    {
        // 1、如果提供的 token 为 null，则返回 -2
        if (SaFoxUtil::isEmpty($tokenValue)) {
            return SaTokenDao::NOT_VALUE_EXPIRE;
        }

        // 2、获取这个 token 的最后活跃时间，13位时间戳
        $key = $this->splicingKeyLastActiveTime($tokenValue);
        $lastActiveTimeString = $this->getSaTokenDao()->get($key);

        // 3、查不到，返回-2
        if ($lastActiveTimeString === null) {
            return SaTokenDao::NOT_VALUE_EXPIRE;
        }

        // 4、根据逗号切割字符串
        return (new SaValue2Box($lastActiveTimeString))->getValue1AsLong();
    }

    /**
     * 获取当前 token 的最后活跃时间（13位时间戳），如果不存在则返回 -2
     */
    public function getTokenLastActiveTimeByCurrent(): int
    {
        return $this->getTokenLastActiveTime((string)$this->getTokenValue());
    }

    // ------------------- 过期时间相关 -------------------

    /**
     * 获取当前会话 token 剩余有效时间（单位: 秒，返回 -1 代表永久有效，-2 代表没有这个值）
     */
    public function getTokenTimeout(): int
    {
        return $this->getTokenTimeoutByToken((string)$this->getTokenValue());
    }

    /**
     * 获取指定 token 剩余有效时间（单位: 秒，返回 -1 代表永久有效，-2 代表没有这个值）
     */
    public function getTokenTimeoutByToken(string $token): int
    {
        return $this->getSaTokenDao()->getTimeout($this->splicingKeyTokenValue($token));
    }

    /**
     * 获取指定账号 id 的 token 剩余有效时间（单位: 秒，返回 -1 代表永久有效，-2 代表没有这个值）
     */
    public function getTokenTimeoutByLoginId(mixed $loginId): int
    {
        return $this->getSaTokenDao()->getTimeout($this->splicingKeyTokenValue((string)$this->getTokenValueByLoginId($loginId)));
    }

    /**
     * 获取当前登录账号的 Account-Session 剩余有效时间（单位: 秒，返回 -1 代表永久有效，-2 代表没有这个值）
     */
    public function getSessionTimeout(): int
    {
        return $this->getSessionTimeoutByLoginId($this->getLoginIdDefaultNull());
    }

    /**
     * 获取指定账号 id 的 Account-Session 剩余有效时间（单位: 秒，返回 -1 代表永久有效，-2 代表没有这个值）
     */
    public function getSessionTimeoutByLoginId(mixed $loginId): int
    {
        return $this->getSaTokenDao()->getSessionTimeout($this->splicingKeySession($loginId));
    }

    /**
     * 获取当前 token 的 Token-Session 剩余有效时间（单位: 秒，返回 -1 代表永久有效，-2 代表没有这个值）
     */
    public function getTokenSessionTimeout(): int
    {
        return $this->getTokenSessionTimeoutByTokenValue((string)$this->getTokenValue());
    }

    /**
     * 获取指定 token 的 Token-Session 剩余有效时间（单位: 秒，返回 -1 代表永久有效，-2 代表没有这个值）
     */
    public function getTokenSessionTimeoutByTokenValue(string $tokenValue): int
    {
        return $this->getSaTokenDao()->getSessionTimeout($this->splicingKeyTokenSession($tokenValue));
    }

    /**
     * 获取当前 token 剩余活跃有效期：当前 token 距离被冻结还剩多少时间（单位: 秒，返回 -1 代表永不冻结，-2 代表没有这个值或 token 已被冻结了）
     */
    public function getTokenActiveTimeout(): int
    {
        return $this->getTokenActiveTimeoutByToken((string)$this->getTokenValue());
    }

    /**
     * 获取指定 token 剩余活跃有效期：这个 token 距离被冻结还剩多少时间（单位: 秒，返回 -1 代表永不冻结，-2 代表没有这个值或 token 已被冻结了）
     */
    public function getTokenActiveTimeoutByToken(string $tokenValue): int
    {
        // 如果全局配置了永不冻结, 则返回 -1
        if (!$this->isOpenCheckActiveTimeout()) {
            return SaTokenDao::NEVER_EXPIRE;
        }

        // ------ 开始查询

        // 先获取这个 token 的最后活跃时间，13位时间戳
        $lastActiveTime = $this->getTokenLastActiveTime($tokenValue);
        if ($lastActiveTime === SaTokenDao::NOT_VALUE_EXPIRE) {
            return SaTokenDao::NOT_VALUE_EXPIRE;
        }

        // 实际时间差
        $timeDiff = (int)((int)(microtime(true) * 1000) - $lastActiveTime) / 1000;
        // 该 token 允许的时间差
        $allowTimeDiff = $this->getTokenUseActiveTimeoutOrGlobalConfig($tokenValue);
        if ($allowTimeDiff === SaTokenDao::NEVER_EXPIRE) {
            // 如果允许的时间差为 -1 ，则代表永不冻结，此处需要立即返回 -1 ，无需后续计算
            return SaTokenDao::NEVER_EXPIRE;
        }

        // 校验这个时间差是否超过了允许的值
        //    计算公式为: 允许的最大时间差 - 实际时间差，判断是否 < 0， 如果是则代表已经被冻结 ，返回-2
        $activeTimeout = $allowTimeDiff - $timeDiff;
        if ($activeTimeout < 0) {
            return SaTokenDao::NOT_VALUE_EXPIRE;
        } else {
            // 否则代表没冻结，返回剩余有效时间
            return $activeTimeout;
        }
    }

    /**
     * 对当前 token 的 timeout 值进行续期（重载分发）
     *
     * @param int|string $timeoutOrToken 要修改成为的有效时间 (单位: 秒) 或 指定 token
     * @param ?int $timeout 要修改成为的有效时间 (单位: 秒)
     */
    public function renewTimeout(int|string $timeoutOrToken, ?int $timeout = null): void
    {
        if ($timeout === null) {
            // 1、续期缓存数据
            $tokenValue = $this->getTokenValue();
            $this->renewTimeoutByToken((string)$tokenValue, $timeoutOrToken);

            // 2、续期客户端 Cookie 有效期
            if ($this->getConfigOrGlobal()->getIsReadCookie()) {
                // 如果 timeout = -1，代表永久，但是一般浏览器不支持永久 Cookie，所以此处设置为 int 最大值
                // 如果 timeout 大于 int 最大值，会造成数据溢出，所以也要将其设置为 int 最大值
                if ($timeoutOrToken === SaTokenDao::NEVER_EXPIRE || $timeoutOrToken > PHP_INT_MAX) {
                    $timeoutOrToken = PHP_INT_MAX;
                }
                $this->setTokenValueToCookie((string)$tokenValue, (int)$timeoutOrToken);
            }
        } else {
            $this->renewTimeoutByToken($timeoutOrToken, $timeout);
        }
    }

    /**
     * 对指定 token 的 timeout 值进行续期
     *
     * @param string $tokenValue 指定 token
     * @param int $timeout 要修改成为的有效时间 (单位: 秒，填 -1 代表要续为永久有效)
     */
    public function renewTimeoutByToken(string $tokenValue, int $timeout): void
    {
        // 1、如果 token 指向的 loginId 为空，或者属于异常项时，不进行续期操作
        $loginId = $this->getLoginIdByToken($tokenValue);
        if ($loginId === null) {
            return;
        }

        // 2、检查 token 合法性
        $session = $this->getSessionByLoginId($loginId, false);
        if ($session === null) {
            throw (new SaTokenException('未能查询到对应 Access-Session 会话，无法续期'));
        }
        if ($session->getTerminal($tokenValue) === null) {
            throw (new SaTokenException('未能查询到对应终端信息，无法续期'));
        }

        // 3、续期此 token 本身的有效期 （改 ttl）
        $dao = $this->getSaTokenDao();
        $dao->updateTimeout($this->splicingKeyTokenValue($tokenValue), $timeout);

        // 4、续期此 token 的 Token-Session 有效期
        $tokenSession = $this->getTokenSessionByToken($tokenValue, false);
        if ($tokenSession !== null) {
            $tokenSession->updateTimeout($timeout);
        }

        // 5、续期此 token 指向的账号的 Account-Session 有效期
        $session->updateMinTimeout($timeout);

        // 6、更新此 token 的最后活跃时间
        if ($this->isOpenCheckActiveTimeout()) {
            $dao->updateTimeout($this->splicingKeyLastActiveTime($tokenValue), $timeout);
        }

        // 7、$$ 发布事件：某某 token 被续期了
        SaTokenEventCenter::doRenewTimeout($this->loginType, $loginId, $tokenValue, $timeout);
    }

    // ------------------- 角色认证操作 -------------------

    /**
     * 获取：当前账号的角色集合
     */
    public function getRoleList(): array
    {
        return $this->getRoleListByLoginId($this->getLoginId());
    }

    /**
     * 获取：指定账号的角色集合
     */
    public function getRoleListByLoginId(mixed $loginId): array
    {
        return SaManager::getStpInterface()->getRoleList($loginId, $this->loginType);
    }

    /**
     * 判断：当前账号是否拥有指定角色, 返回 true 或 false
     */
    public function hasRole(string $role): bool
    {
        try {
            return $this->hasRoleByLoginId($this->getLoginId(), $role);
        } catch (NotLoginException $e) {
            return false;
        }
    }

    /**
     * 判断：指定账号是否含有指定角色标识, 返回 true 或 false
     */
    public function hasRoleByLoginId(mixed $loginId, string $role): bool
    {
        return $this->hasElement($this->getRoleListByLoginId($loginId), $role);
    }

    /**
     * 判断：当前账号是否含有指定角色标识 [ 指定多个，必须全部验证通过 ]
     */
    public function hasRoleAnd(...$roleArray): bool
    {
        try {
            $this->checkRoleAnd(...$roleArray);
            return true;
        } catch (NotLoginException | NotRoleException $e) {
            return false;
        }
    }

    /**
     * 判断：当前账号是否含有指定角色标识 [ 指定多个，只要其一验证通过即可 ]
     */
    public function hasRoleOr(...$roleArray): bool
    {
        try {
            $this->checkRoleOr(...$roleArray);
            return true;
        } catch (NotLoginException | NotRoleException $e) {
            return false;
        }
    }

    /**
     * 校验：当前账号是否含有指定角色标识, 如果验证未通过，则抛出异常: NotRoleException
     */
    public function checkRole(string $role): void
    {
        if (!$this->hasRoleByLoginId($this->getLoginId(), $role)) {
            throw (new NotRoleException($role, $this->loginType))->setCode(SaErrorCode::CODE_11041);
        }
    }

    /**
     * 校验：当前账号是否含有指定角色标识 [ 指定多个，必须全部验证通过 ]
     */
    public function checkRoleAnd(...$roleArray): void
    {
        // 先获取当前是哪个账号id
        $loginId = $this->getLoginId();

        // 如果没有指定要校验的角色，那么直接跳过
        if (empty($roleArray)) {
            return;
        }

        // 开始校验
        $roleList = $this->getRoleListByLoginId($loginId);
        foreach ($roleArray as $role) {
            if (!$this->hasElement($roleList, $role)) {
                throw (new NotRoleException($role, $this->loginType))->setCode(SaErrorCode::CODE_11041);
            }
        }
    }

    /**
     * 校验：当前账号是否含有指定角色标识 [ 指定多个，只要其一验证通过即可 ]
     */
    public function checkRoleOr(...$roleArray): void
    {
        // 先获取当前是哪个账号id
        $loginId = $this->getLoginId();

        // 如果没有指定权限，那么直接跳过
        if (empty($roleArray)) {
            return;
        }

        // 开始校验
        $roleList = $this->getRoleListByLoginId($loginId);
        foreach ($roleArray as $role) {
            if ($this->hasElement($roleList, $role)) {
                // 有的话提前退出
                return;
            }
        }

        // 代码至此，说明一个都没通过，需要抛出无角色异常
        throw (new NotRoleException($roleArray[0], $this->loginType))->setCode(SaErrorCode::CODE_11041);
    }

    // ------------------- 权限认证操作 -------------------

    /**
     * 获取：当前账号的权限码集合
     */
    public function getPermissionList(): array
    {
        return $this->getPermissionListByLoginId($this->getLoginId());
    }

    /**
     * 获取：指定账号的权限码集合
     */
    public function getPermissionListByLoginId(mixed $loginId): array
    {
        return SaManager::getStpInterface()->getPermissionList($loginId, $this->loginType);
    }

    /**
     * 判断：当前账号是否含有指定权限, 返回 true 或 false
     */
    public function hasPermission(string $permission): bool
    {
        try {
            return $this->hasPermissionByLoginId($this->getLoginId(), $permission);
        } catch (NotLoginException $e) {
            return false;
        }
    }

    /**
     * 判断：指定账号 id 是否含有指定权限, 返回 true 或 false
     */
    public function hasPermissionByLoginId(mixed $loginId, string $permission): bool
    {
        return $this->hasElement($this->getPermissionListByLoginId($loginId), $permission);
    }

    /**
     * 判断：当前账号是否含有指定权限 [ 指定多个，必须全部具有 ]
     */
    public function hasPermissionAnd(...$permissionArray): bool
    {
        try {
            $this->checkPermissionAnd(...$permissionArray);
            return true;
        } catch (NotLoginException | NotPermissionException $e) {
            return false;
        }
    }

    /**
     * 判断：当前账号是否含有指定权限 [ 指定多个，只要其一验证通过即可 ]
     */
    public function hasPermissionOr(...$permissionArray): bool
    {
        try {
            $this->checkPermissionOr(...$permissionArray);
            return true;
        } catch (NotLoginException | NotPermissionException $e) {
            return false;
        }
    }

    /**
     * 校验：当前账号是否含有指定权限, 如果验证未通过，则抛出异常: NotPermissionException
     */
    public function checkPermission(string $permission): void
    {
        if (!$this->hasPermissionByLoginId($this->getLoginId(), $permission)) {
            throw (new NotPermissionException($permission, $this->loginType))->setCode(SaErrorCode::CODE_11051);
        }
    }

    /**
     * 校验：当前账号是否含有指定权限 [ 指定多个，必须全部验证通过 ]
     */
    public function checkPermissionAnd(...$permissionArray): void
    {
        // 先获取当前是哪个账号id
        $loginId = $this->getLoginId();

        // 如果没有指定权限，那么直接跳过
        if (empty($permissionArray)) {
            return;
        }

        // 开始校验
        $permissionList = $this->getPermissionListByLoginId($loginId);
        foreach ($permissionArray as $permission) {
            if (!$this->hasElement($permissionList, $permission)) {
                throw (new NotPermissionException($permission, $this->loginType))->setCode(SaErrorCode::CODE_11051);
            }
        }
    }

    /**
     * 校验：当前账号是否含有指定权限 [ 指定多个，只要其一验证通过即可 ]
     */
    public function checkPermissionOr(...$permissionArray): void
    {
        // 先获取当前是哪个账号id
        $loginId = $this->getLoginId();

        // 如果没有指定要校验的权限，那么直接跳过
        if (empty($permissionArray)) {
            return;
        }

        // 开始校验
        $permissionList = $this->getPermissionListByLoginId($loginId);
        foreach ($permissionArray as $permission) {
            if ($this->hasElement($permissionList, $permission)) {
                // 有的话提前退出
                return;
            }
        }

        // 代码至此，说明一个都没通过，需要抛出无权限异常
        throw (new NotPermissionException($permissionArray[0], $this->loginType))->setCode(SaErrorCode::CODE_11051);
    }

    // ------------------- id 反查 token 相关操作 -------------------

    /**
     * 获取指定账号 id 的 token
     * <p>
     *     在配置为允许并发登录时，此方法只会返回队列的最后一个 token，
     *     如果你需要返回此账号 id 的所有 token，请调用 getTokenValueListByLoginId
     * </p>
     */
    public function getTokenValueByLoginId(mixed $loginId, ?string $deviceType = null): ?string
    {
        $tokenValueList = $this->getTokenValueListByLoginId($loginId, $deviceType);
        return empty($tokenValueList) ? null : $tokenValueList[count($tokenValueList) - 1];
    }

    /**
     * 获取指定账号 id 的 token 集合
     */
    public function getTokenValueListByLoginId(mixed $loginId, ?string $deviceType = null): array
    {
        // 如果该账号的 Account-Session 为 null，说明此账号尚没有客户端在登录，此时返回空集合
        $session = $this->getSessionByLoginId($loginId, false);
        if ($session === null) {
            return [];
        }

        // 按照设备类型进行筛选
        return $session->getTokenValueListByDeviceType($deviceType);
    }

    /**
     * 获取指定账号 id 已登录设备信息集合
     */
    public function getTerminalListByLoginId(mixed $loginId, ?string $deviceType = null): array
    {
        // 如果该账号的 Account-Session 为 null，说明此账号尚没有客户端在登录，此时返回空集合
        $session = $this->getSessionByLoginId($loginId, false);
        if ($session === null) {
            return [];
        }

        // 按照设备类型进行筛选
        return $session->getTerminalListByDeviceType($deviceType);
    }

    /**
     * 获取指定账号 id 已登录设备信息集合，执行特定函数
     */
    public function forEachTerminalList(mixed $loginId, callable $function): void
    {
        // 如果该账号的 Account-Session 为 null，说明此账号尚没有客户端在登录，此时无需遍历
        $session = $this->getSessionByLoginId($loginId, false);
        if ($session === null) {
            return;
        }

        // 遍历
        $session->forEachTerminalList($function);
    }

    /**
     * 返回当前 token 指向的 SaTerminalInfo 设备信息，如果 token 无效则返回 null
     */
    public function getTerminalInfo(): ?SaTerminalInfo
    {
        return $this->getTerminalInfoByToken((string)$this->getTokenValue());
    }

    /**
     * 返回指定 token 指向的 SaTerminalInfo 设备信息，如果 Token 无效则返回 null
     */
    public function getTerminalInfoByToken(string $tokenValue): ?SaTerminalInfo
    {
        // 1、如果 token 为 null，直接提前返回
        if (SaFoxUtil::isEmpty($tokenValue)) {
            return null;
        }

        // 2、判断 Token 是否有效
        $loginId = $this->getLoginIdNotHandle($tokenValue);
        if (!$this->isValidLoginId($loginId)) {
            return null;
        }

        // 3、判断 Account-Session 是否存在
        $session = $this->getSessionByLoginId($loginId, false);
        if ($session === null) {
            return null;
        }

        // 4、判断 Token 是否已被冻结
        if ($this->isFreeze($tokenValue)) {
            return null;
        }

        // 5、遍历 Account-Session 上的客户端 token 列表，寻找当前 token 对应的设备类型
        $terminalList = $session->terminalListCopy();
        foreach ($terminalList as $terminal) {
            if (SaFoxUtil::equals($terminal->getTokenValue(), $tokenValue)) {
                return $terminal;
            }
        }

        // 6、没有找到，还是返回 null
        return null;
    }

    /**
     * 返回当前会话的登录设备类型
     */
    public function getLoginDeviceType(): ?string
    {
        return $this->getLoginDeviceTypeByToken((string)$this->getTokenValue());
    }

    /**
     * 返回指定 token 会话的登录设备类型
     */
    public function getLoginDeviceTypeByToken(string $tokenValue): ?string
    {
        $terminalInfo = $this->getTerminalInfoByToken($tokenValue);
        return $terminalInfo === null ? null : $terminalInfo->getDeviceType();
    }

    /**
     * 返回当前会话的登录设备 ID
     */
    public function getLoginDeviceId(): ?string
    {
        return $this->getLoginDeviceIdByToken((string)$this->getTokenValue());
    }

    /**
     * 返回指定 token 会话的登录设备 ID
     */
    public function getLoginDeviceIdByToken(string $tokenValue): ?string
    {
        $terminalInfo = $this->getTerminalInfoByToken($tokenValue);
        return $terminalInfo === null ? null : $terminalInfo->getDeviceId();
    }

    /**
     * 判断对于指定 loginId 来讲，指定设备 id 是否为可信任设备
     */
    public function isTrustDeviceId(mixed $userId, string $deviceId): bool
    {
        // 先查询此账号的 Account-Session，如果连 Account-Session 都没有，那么此账号尚未登录，直接返回 false
        $session = $this->getSessionByLoginId($userId, false);
        if ($session === null) {
            return false;
        }

        // 判断
        return $session->isTrustDeviceId($deviceId);
    }

    // ------------------- 会话管理 -------------------

    /**
     * 根据条件查询缓存中所有的 token
     *
     * @param ?string $keyword 关键字
     * @param int $start 开始处索引
     * @param int $size 获取数量 (-1代表一直获取到末尾)
     * @param bool $sortType 排序类型（true=正序，false=反序）
     */
    public function searchTokenValue(?string $keyword, int $start, int $size, bool $sortType): array
    {
        return $this->getSaTokenDao()->searchData($this->splicingKeyTokenValue(''), ($keyword === null ? '' : $keyword), $start, $size, $sortType);
    }

    /**
     * 根据条件查询缓存中所有的 SessionId
     */
    public function searchSessionId(?string $keyword, int $start, int $size, bool $sortType): array
    {
        return $this->getSaTokenDao()->searchData($this->splicingKeySession(''), ($keyword === null ? '' : $keyword), $start, $size, $sortType);
    }

    /**
     * 根据条件查询缓存中所有的 Token-Session-Id
     */
    public function searchTokenSessionId(?string $keyword, int $start, int $size, bool $sortType): array
    {
        return $this->getSaTokenDao()->searchData($this->splicingKeyTokenSession(''), ($keyword === null ? '' : $keyword), $start, $size, $sortType);
    }

    // ------------------- 账号封禁 -------------------

    /**
     * 封禁：指定账号
     * <p> 此方法不会直接将此账号id踢下线，如需封禁后立即掉线，请追加调用 StpUtil.logout(id)
     *
     * @param mixed $loginId 指定账号id
     * @param int $time 封禁时间, 单位: 秒 （-1=永久封禁）
     */
    public function disable(mixed $loginId, int $time): void
    {
        $this->disableLevel($loginId, SaTokenConsts::DEFAULT_DISABLE_SERVICE, SaTokenConsts::DEFAULT_DISABLE_LEVEL, $time);
    }

    /**
     * 判断：指定账号是否已被封禁 (true=已被封禁, false=未被封禁)
     */
    public function isDisable(mixed $loginId): bool
    {
        return $this->isDisableLevel($loginId, SaTokenConsts::DEFAULT_DISABLE_SERVICE, SaTokenConsts::MIN_DISABLE_LEVEL);
    }

    /**
     * 校验：指定账号是否已被封禁，如果被封禁则抛出异常
     */
    public function checkDisable(mixed $loginId): void
    {
        $this->checkDisableLevel($loginId, SaTokenConsts::DEFAULT_DISABLE_SERVICE, SaTokenConsts::MIN_DISABLE_LEVEL);
    }

    /**
     * 获取：指定账号剩余封禁时间，单位：秒（-1=永久封禁，-2=未被封禁）
     */
    public function getDisableTime(mixed $loginId): int
    {
        return $this->getDisableTimeByService($loginId, SaTokenConsts::DEFAULT_DISABLE_SERVICE);
    }

    /**
     * 解封：指定账号
     */
    public function untieDisable(mixed $loginId, ...$services): void
    {
        if (empty($services)) {
            $services = [SaTokenConsts::DEFAULT_DISABLE_SERVICE];
        }
        $this->untieDisableByServices($loginId, $services);
    }

    // ------------------- 分类封禁 -------------------

    /**
     * 封禁：指定账号的指定服务
     * <p> 此方法不会直接将此账号id踢下线，如需封禁后立即掉线，请追加调用 StpUtil.logout(id)
     *
     * @param mixed $loginId 指定账号id
     * @param string $service 指定服务
     * @param int $time 封禁时间, 单位: 秒 （-1=永久封禁）
     */
    public function disableByService(mixed $loginId, string $service, int $time): void
    {
        $this->disableLevel($loginId, $service, SaTokenConsts::DEFAULT_DISABLE_LEVEL, $time);
    }

    /**
     * 判断：指定账号的指定服务 是否已被封禁（true=已被封禁, false=未被封禁）
     */
    public function isDisableByService(mixed $loginId, string $service): bool
    {
        return $this->isDisableLevel($loginId, $service, SaTokenConsts::MIN_DISABLE_LEVEL);
    }

    /**
     * 校验：指定账号 指定服务 是否已被封禁，如果被封禁则抛出异常
     */
    public function checkDisableByServices(mixed $loginId, ...$services): void
    {
        if ($services !== null) {
            foreach ($services as $service) {
                $this->checkDisableLevel($loginId, $service, SaTokenConsts::MIN_DISABLE_LEVEL);
            }
        }
    }

    /**
     * 获取：指定账号 指定服务 剩余封禁时间，单位：秒（-1=永久封禁，-2=未被封禁）
     */
    public function getDisableTimeByService(mixed $loginId, string $service): int
    {
        return $this->getSaTokenDao()->getTimeout($this->splicingKeyDisable($loginId, $service));
    }

    /**
     * 解封：指定账号、指定服务
     */
    public function untieDisableByServices(mixed $loginId, array $services): void
    {
        // 先检查提供的参数是否有效
        if (SaFoxUtil::isEmpty($loginId)) {
            throw (new SaTokenException('请提供要解禁的账号'))->setCode(SaErrorCode::CODE_11062);
        }
        if (empty($services)) {
            throw (new SaTokenException('请提供要解禁的服务'))->setCode(SaErrorCode::CODE_11063);
        }

        // 遍历逐个解禁
        foreach ($services as $service) {
            // 解封
            $this->getSaTokenDao()->delete($this->splicingKeyDisable($loginId, $service));

            // $$ 发布事件
            SaTokenEventCenter::doUntieDisable($this->loginType, $loginId, $service);
        }
    }

    // ------------------- 阶梯封禁 -------------------

    /**
     * 封禁：指定账号，并指定封禁等级
     *
     * @param mixed $loginId 指定账号id
     * @param int $level 指定封禁等级
     * @param int $time 封禁时间, 单位: 秒 （-1=永久封禁）
     */
    public function disableLevelByLoginId(mixed $loginId, int $level, int $time): void
    {
        $this->disableLevel($loginId, SaTokenConsts::DEFAULT_DISABLE_SERVICE, $level, $time);
    }

    /**
     * 封禁：指定账号的指定服务，并指定封禁等级
     *
     * @param mixed $loginId 指定账号id
     * @param string $service 指定封禁服务
     * @param int $level 指定封禁等级
     * @param int $time 封禁时间, 单位: 秒 （-1=永久封禁）
     */
    public function disableLevel(mixed $loginId, string $service, int $level, int $time): void
    {
        // 先检查提供的参数是否有效
        if (SaFoxUtil::isEmpty($loginId)) {
            throw (new SaTokenException('请提供要封禁的账号'))->setCode(SaErrorCode::CODE_11062);
        }
        if (SaFoxUtil::isEmpty($service)) {
            throw (new SaTokenException('请提供要封禁的服务'))->setCode(SaErrorCode::CODE_11063);
        }
        if ($level < SaTokenConsts::MIN_DISABLE_LEVEL && $level !== 0) {
            throw (new SaTokenException('封禁等级不可以小于最小值：' . SaTokenConsts::MIN_DISABLE_LEVEL . ' (0除外)'))->setCode(SaErrorCode::CODE_11064);
        }

        // 打上封禁标记
        $this->getSaTokenDao()->set($this->splicingKeyDisable($loginId, $service), (string)$level, $time);

        // $$ 发布事件
        SaTokenEventCenter::doDisable($this->loginType, $loginId, $service, $level, $time);
    }

    /**
     * 判断：指定账号是否已被封禁到指定等级
     */
    public function isDisableLevelByLoginId(mixed $loginId, int $level): bool
    {
        return $this->isDisableLevel($loginId, SaTokenConsts::DEFAULT_DISABLE_SERVICE, $level);
    }

    /**
     * 判断：指定账号的指定服务，是否已被封禁到指定等级
     */
    public function isDisableLevel(mixed $loginId, string $service, int $level): bool
    {
        // 1、先前置检查一下这个账号是否被封禁了
        $disableLevel = $this->getDisableLevel($loginId, $service);
        if ($disableLevel === SaTokenConsts::NOT_DISABLE_LEVEL) {
            return false;
        }

        // 2、再判断被封禁的等级是否达到了指定级别
        return $disableLevel >= $level;
    }

    /**
     * 校验：指定账号是否已被封禁到指定等级（如果已经达到，则抛出异常）
     */
    public function checkDisableLevelByLoginId(mixed $loginId, int $level): void
    {
        $this->checkDisableLevel($loginId, SaTokenConsts::DEFAULT_DISABLE_SERVICE, $level);
    }

    /**
     * 校验：指定账号的指定服务，是否已被封禁到指定等级（如果已经达到，则抛出异常）
     */
    public function checkDisableLevel(mixed $loginId, string $service, int $level): void
    {
        // 1、先前置检查一下这个账号是否被封禁了
        $disableLevel = $this->getDisableLevel($loginId, $service);
        if ($disableLevel === SaTokenConsts::NOT_DISABLE_LEVEL) {
            return;
        }

        // 2、再判断被封禁的等级是否达到了指定级别
        if ($disableLevel >= $level) {
            throw (new DisableServiceException($this->loginType, $loginId, $service, $disableLevel, $level, $this->getDisableTimeByService($loginId, $service)))
                ->setCode(SaErrorCode::CODE_11061);
        }
    }

    /**
     * 获取：指定账号被封禁的等级，如果未被封禁则返回-2
     */
    public function getDisableLevelByLoginId(mixed $loginId): int
    {
        return $this->getDisableLevel($loginId, SaTokenConsts::DEFAULT_DISABLE_SERVICE);
    }

    /**
     * 获取：指定账号的 指定服务 被封禁的等级，如果未被封禁则返回-2
     */
    public function getDisableLevel(mixed $loginId, string $service): int
    {
        // 1、先从缓存中查询数据，缓存中有值，以缓存值优先
        $value = $this->getSaTokenDao()->get($this->splicingKeyDisable($loginId, $service));
        if (SaFoxUtil::isNotEmpty($value)) {
            return SaFoxUtil::getValueByType($value, 'int');
        }

        // 2、如果缓存中无数据，则从"数据加载器"中再次查询
        $disableWrapperInfo = SaManager::getStpInterface()->isDisabled($loginId, $service);

        // 如果返回值 disableTime 有效，则代表返回结果需要写入缓存
        if ($disableWrapperInfo->disableTime === SaTokenDao::NEVER_EXPIRE || $disableWrapperInfo->disableTime > 0) {
            $this->disableLevel($loginId, $service, $disableWrapperInfo->disableLevel, $disableWrapperInfo->disableTime);
        }

        // 返回查询结果
        return $disableWrapperInfo->disableLevel;
    }

    // ------------------- 临时身份切换 -------------------

    /**
     * 临时切换身份为指定账号id
     */
    public function switchTo(mixed $loginId, ?callable $function = null): void
    {
        if ($function === null) {
            SaHolder::getStorage()->set($this->splicingKeySwitch(), $loginId);
        } else {
            try {
                $this->switchTo($loginId);
                $function();
            } finally {
                $this->endSwitch();
            }
        }
    }

    /**
     * 结束临时切换身份
     */
    public function endSwitch(): void
    {
        SaHolder::getStorage()->delete($this->splicingKeySwitch());
    }

    /**
     * 判断当前请求是否正处于 [ 身份临时切换 ] 中
     */
    public function isSwitch(): bool
    {
        return SaHolder::getStorage()->get($this->splicingKeySwitch()) !== null;
    }

    /**
     * 返回 [ 身份临时切换 ] 的 loginId
     */
    public function getSwitchLoginId(): mixed
    {
        return SaHolder::getStorage()->get($this->splicingKeySwitch());
    }

    // ------------------- 二级认证 -------------------

    /**
     * 在当前会话 开启二级认证
     *
     * @param int $safeTime 维持时间 (单位: 秒)
     */
    public function openSafe(int $safeTime): void
    {
        $this->openSafeByService(SaTokenConsts::DEFAULT_SAFE_AUTH_SERVICE, $safeTime);
    }

    /**
     * 在当前会话 开启二级认证
     *
     * @param string $service 业务标识
     * @param int $safeTime 维持时间 (单位: 秒)
     */
    public function openSafeByService(string $service, int $safeTime): void
    {
        // 1、开启二级认证前必须处于登录状态，否则抛出异常
        $this->checkLogin();

        // 2、写入指定的 可以 标记，打开二级认证
        $tokenValue = $this->getTokenValueNotNull();
        $this->getSaTokenDao()->set($this->splicingKeySafe($tokenValue, $service), SaTokenConsts::SAFE_AUTH_SAVE_VALUE, $safeTime);

        // 3、$$ 发布事件，某某 token 令牌开启了二级认证
        SaTokenEventCenter::doOpenSafe($this->loginType, $tokenValue, $service, $safeTime);
    }

    /**
     * 判断：当前会话是否处于二级认证时间内
     */
    public function isSafe(): bool
    {
        return $this->isSafeByService(SaTokenConsts::DEFAULT_SAFE_AUTH_SERVICE);
    }

    /**
     * 判断：当前会话 是否处于指定业务的二级认证时间内
     */
    public function isSafeByService(string $service): bool
    {
        return $this->isSafeByTokenAndService((string)$this->getTokenValue(), $service);
    }

    /**
     * 判断：指定 token 是否处于二级认证时间内
     */
    public function isSafeByTokenAndService(string $tokenValue, string $service): bool
    {
        // 1、如果提供的 Token 为空，则直接视为未认证
        if (SaFoxUtil::isEmpty($tokenValue)) {
            return false;
        }

        // 2、如果此 token 不处于登录状态，也将其视为未认证
        $loginId = $this->getLoginIdNotHandle($tokenValue);
        if (!$this->isValidLoginId($loginId)) {
            return false;
        }

        // 3、如果缓存中可以查询出指定的键值，则代表已认证，否则视为未认证
        $value = $this->getSaTokenDao()->get($this->splicingKeySafe($tokenValue, $service));
        return !SaFoxUtil::isEmpty($value);
    }

    /**
     * 校验：当前会话是否已通过二级认证，如未通过则抛出异常
     */
    public function checkSafe(): void
    {
        $this->checkSafeByService(SaTokenConsts::DEFAULT_SAFE_AUTH_SERVICE);
    }

    /**
     * 校验：检查当前会话是否已通过指定业务的二级认证，如未通过则抛出异常
     */
    public function checkSafeByService(string $service): void
    {
        // 1、必须先通过登录校验
        $this->checkLogin();

        // 2、再进行二级认证校验
        //        如果缓存中可以查询出指定的键值，则代表已认证，否则视为未认证
        $tokenValue = $this->getTokenValue();
        $value = $this->getSaTokenDao()->get($this->splicingKeySafe($tokenValue, $service));
        if (SaFoxUtil::isEmpty($value)) {
            throw (new NotSafeException($this->loginType, (string)$tokenValue, $service))->setCode(SaErrorCode::CODE_11071);
        }
    }

    /**
     * 获取：当前会话的二级认证剩余有效时间（单位: 秒, 返回-2代表尚未通过二级认证）
     */
    public function getSafeTime(): int
    {
        return $this->getSafeTimeByService(SaTokenConsts::DEFAULT_SAFE_AUTH_SERVICE);
    }

    /**
     * 获取：当前会话的二级认证剩余有效时间（单位: 秒, 返回-2代表尚未通过二级认证）
     */
    public function getSafeTimeByService(string $service): int
    {
        // 1、如果前端没有提交 Token，则直接视为未认证
        $tokenValue = $this->getTokenValue();
        if (SaFoxUtil::isEmpty($tokenValue)) {
            return SaTokenDao::NOT_VALUE_EXPIRE;
        }

        // 2、从缓存中查询这个 key 的剩余有效期
        return $this->getSaTokenDao()->getTimeout($this->splicingKeySafe($tokenValue, $service));
    }

    /**
     * 在当前会话 结束二级认证
     */
    public function closeSafe(): void
    {
        $this->closeSafeByService(SaTokenConsts::DEFAULT_SAFE_AUTH_SERVICE);
    }

    /**
     * 在当前会话 结束指定业务标识的二级认证
     */
    public function closeSafeByService(string $service): void
    {
        // 1、如果前端没有提交 Token，则无需任何操作
        $tokenValue = $this->getTokenValue();
        if (SaFoxUtil::isEmpty($tokenValue)) {
            return;
        }

        // 2、删除 key
        $this->getSaTokenDao()->delete($this->splicingKeySafe($tokenValue, $service));

        // 3、$$ 发布事件，某某 token 令牌关闭了二级认证
        SaTokenEventCenter::doCloseSafe($this->loginType, $tokenValue, $service);
    }

    // ------------------- 拼接相应key -------------------

    /**
     * 获取：客户端 tokenName
     */
    public function splicingKeyTokenName(): string
    {
        return $this->getConfigOrGlobal()->getTokenName();
    }

    /**
     * 拼接： 在保存 token - id 映射关系时，应该使用的key
     */
    public function splicingKeyTokenValue(string $tokenValue): string
    {
        return $this->getConfigOrGlobal()->getTokenName() . ':' . $this->loginType . ':token:' . $tokenValue;
    }

    /**
     * 拼接： 在保存 Account-Session 时，应该使用的 key
     */
    public function splicingKeySession(mixed $loginId): string
    {
        return $this->getConfigOrGlobal()->getTokenName() . ':' . $this->loginType . ':session:' . $loginId;
    }

    /**
     * 拼接：在保存 Token-Session 时，应该使用的 key
     */
    public function splicingKeyTokenSession(string $tokenValue): string
    {
        return $this->getConfigOrGlobal()->getTokenName() . ':' . $this->loginType . ':token-session:' . $tokenValue;
    }

    /**
     * 拼接： 在保存 token 最后活跃时间时，应该使用的 key
     */
    public function splicingKeyLastActiveTime(string $tokenValue): string
    {
        return $this->getConfigOrGlobal()->getTokenName() . ':' . $this->loginType . ':last-active:' . $tokenValue;
    }

    /**
     * 拼接：在进行临时身份切换时，应该使用的 key
     */
    public function splicingKeySwitch(): string
    {
        return SaTokenConsts::SWITCH_TO_SAVE_KEY . $this->loginType;
    }

    /**
     * 如果 token 为本次请求新创建的，则以此字符串为 key 存储在当前 request 中
     */
    public function splicingKeyJustCreatedSave(): string
    {
        return SaTokenConsts::JUST_CREATED;
    }

    /**
     * 拼接： 在保存服务封禁标记时，应该使用的 key
     */
    public function splicingKeyDisable(mixed $loginId, string $service): string
    {
        return $this->getConfigOrGlobal()->getTokenName() . ':' . $this->loginType . ':disable:' . $service . ':' . $loginId;
    }

    /**
     * 拼接： 在保存业务二级认证标记时，应该使用的 key
     */
    public function splicingKeySafe(string $tokenValue, string $service): string
    {
        // 格式：<Token名称>:<账号类型>:<safe>:<业务标识>:<Token值>
        // 形如：satoken:login:safe:important:gr_SwoIN0MC1ewxHX_vfCW3BothWDZMMtx__
        return $this->getConfigOrGlobal()->getTokenName() . ':' . $this->loginType . ':safe:' . $service . ':' . $tokenValue;
    }

    // ------------------- Bean 对象、字段代理 -------------------

    /**
     * 返回当前 StpLogic 使用的持久化对象
     */
    public function getSaTokenDao(): SaTokenDao
    {
        return SaManager::getSaTokenDao();
    }

    /**
     * 返回当前 StpLogic 是否支持共享 token 策略
     */
    public function isSupportShareToken(): bool
    {
        return $this->getConfigOrGlobal()->getIsShare();
    }

    /**
     * 返回全局配置是否开启了 Token 活跃度校验，返回 true 代表已打开，返回 false 代表不打开，此时永不冻结 token
     */
    public function isOpenCheckActiveTimeout(): bool
    {
        $cfg = $this->getConfigOrGlobal();
        return $cfg->getActiveTimeout() !== SaTokenDao::NEVER_EXPIRE || $cfg->getDynamicActiveTimeout();
    }

    /**
     * 返回全局配置的 Cookie 保存时长，单位：秒 （根据全局 timeout 计算）
     */
    public function getConfigOfCookieTimeout(): int
    {
        $timeout = $this->getConfigOrGlobal()->getTimeout();
        if ($timeout === SaTokenDao::NEVER_EXPIRE) {
            return PHP_INT_MAX;
        }
        return $timeout;
    }

    /**
     * 返回全局配置的 maxTryTimes 值，在每次创建 token 时，对其唯一性测试的最高次数（-1=不测试）
     */
    public function getConfigOfMaxTryTimes(SaLoginParameter $loginParameter): int
    {
        return $loginParameter->getMaxTryTimes();
    }

    /**
     * 判断：集合中是否包含指定元素（模糊匹配）
     */
    public function hasElement(?array $list, string $element): bool
    {
        return (SaStrategy::instance()->hasElement)($list, $element);
    }

    /**
     * 当前 StpLogic 对象是否支持 token 扩展参数
     */
    public function isSupportExtra(): bool
    {
        return false;
    }

    /**
     * 根据当前配置对象创建一个 SaLoginParameter 对象
     */
    public function createSaLoginParameter(): SaLoginParameter
    {
        return new SaLoginParameter($this->getConfigOrGlobal());
    }

    /**
     * 根据当前配置对象创建一个 SaLogoutParameter 对象
     */
    public function createSaLogoutParameter(): SaLogoutParameter
    {
        return new SaLogoutParameter($this->getConfigOrGlobal());
    }

    // ------------------- 过期方法 -------------------

    /**
     * <h2>请更换为 getLoginDeviceType </h2>
     * 返回当前会话的登录设备类型
     */
    public function getLoginDevice(): ?string
    {
        return $this->getLoginDeviceType();
    }

    /**
     * <h2>请更换为 getLoginDeviceTypeByToken </h2>
     * 返回指定 token 会话的登录设备类型
     */
    public function getLoginDeviceByToken(string $tokenValue): ?string
    {
        return $this->getLoginDeviceTypeByToken($tokenValue);
    }
}
