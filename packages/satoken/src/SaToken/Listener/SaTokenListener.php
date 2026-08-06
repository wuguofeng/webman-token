<?php

namespace SaToken\Listener;

use SaToken\Stp\Parameter\SaLoginParameter;

/**
 * Sa-Token 事件监听器接口
 *
 * <p> 在 SaTokenEventCenter 中注册监听器后，框架的关键行为将触发对应回调 </p>
 *
 * @author click33
 * @since 1.37.0
 */
interface SaTokenListener
{
    /**
     * 每次登录时触发
     */
    public function doLogin(string $loginType, mixed $loginId, string $tokenValue, SaLoginParameter $loginParameter): void;

    /**
     * 每次注销时触发
     */
    public function doLogout(string $loginType, mixed $loginId, string $tokenValue): void;

    /**
     * 每次被踢下线时触发
     */
    public function doKickout(string $loginType, mixed $loginId, string $tokenValue): void;

    /**
     * 每次被顶下线时触发
     */
    public function doReplaced(string $loginType, mixed $loginId, string $tokenValue): void;

    /**
     * 每次被封禁时触发
     */
    public function doDisable(string $loginType, mixed $loginId, string $service, int $level, int $disableTime): void;

    /**
     * 每次被解封时触发
     */
    public function doUntieDisable(string $loginType, mixed $loginId, string $service): void;

    /**
     * 每次打开二级认证时触发
     */
    public function doOpenSafe(string $loginType, string $tokenValue, string $service, int $safeTime): void;

    /**
     * 每次关闭二级认证时触发
     */
    public function doCloseSafe(string $loginType, string $tokenValue, string $service): void;

    /**
     * 每次创建 SaSession 时触发
     */
    public function doCreateSession(string $id): void;

    /**
     * 每次注销 SaSession 时触发
     */
    public function doLogoutSession(string $id): void;

    /**
     * 每次 Token 续期时触发
     */
    public function doRenewTimeout(string $loginType, mixed $loginId, string $tokenValue, int $timeout): void;
}
