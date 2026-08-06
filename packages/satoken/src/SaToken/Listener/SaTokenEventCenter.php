<?php

namespace SaToken\Listener;

use SaToken\Annotation\SaAnnotationHandlerInterface;
use SaToken\Stp\Parameter\SaLoginParameter;

/**
 * Sa-Token 事件中心（内部）
 *
 * <p> 集中注册 / 维护事件监听器，并在框架关键动作发生时触发对应事件 </p>
 *
 * @author click33
 * @since 1.37.0
 */
class SaTokenEventCenter
{
    /** 事件监听器列表 */
    protected static array $listenerList = [];

    public static function getListenerList(): array
    {
        return static::$listenerList;
    }

    public static function setListenerList(array $listenerList): void
    {
        static::$listenerList = $listenerList;
    }

    /**
     * 注册一个监听器
     */
    public static function registerListener(SaTokenListener $listener): void
    {
        static::$listenerList[] = $listener;
    }

    /**
     * 注册一批监听器
     */
    public static function registerListenerList(array $listenerList): void
    {
        foreach ($listenerList as $listener) {
            static::$listenerList[] = $listener;
        }
    }

    /**
     * 移除一个监听器
     */
    public static function removeListener(SaTokenListener $listener): void
    {
        foreach (static::$listenerList as $key => $item) {
            if ($item === $listener) {
                unset(static::$listenerList[$key]);
            }
        }
        static::$listenerList = array_values(static::$listenerList);
    }

    /**
     * 移除指定 class 的监听器
     */
    public static function removeListenerByClass(string $cls): void
    {
        foreach (static::$listenerList as $key => $item) {
            if (get_class($item) === $cls || $item instanceof $cls) {
                unset(static::$listenerList[$key]);
            }
        }
        static::$listenerList = array_values(static::$listenerList);
    }

    /**
     * 清空监听器
     */
    public static function clearListener(): void
    {
        static::$listenerList = [];
    }

    /**
     * 是否包含此监听器
     */
    public static function hasListener(SaTokenListener $listener): bool
    {
        return in_array($listener, static::$listenerList, true);
    }

    /**
     * 是否包含此 class 的监听器
     */
    public static function hasListenerByClass(string $cls): bool
    {
        foreach (static::$listenerList as $item) {
            if (get_class($item) === $cls || $item instanceof $cls) {
                return true;
            }
        }
        return false;
    }

    // --------------------- 事件分发 ---------------------

    public static function doLogin(string $loginType, mixed $loginId, string $tokenValue, SaLoginParameter $loginParameter): void
    {
        foreach (static::$listenerList as $listener) {
            $listener->doLogin($loginType, $loginId, $tokenValue, $loginParameter);
        }
    }

    public static function doLogout(string $loginType, mixed $loginId, string $tokenValue): void
    {
        foreach (static::$listenerList as $listener) {
            $listener->doLogout($loginType, $loginId, $tokenValue);
        }
    }

    public static function doKickout(string $loginType, mixed $loginId, string $tokenValue): void
    {
        foreach (static::$listenerList as $listener) {
            $listener->doKickout($loginType, $loginId, $tokenValue);
        }
    }

    public static function doReplaced(string $loginType, mixed $loginId, string $tokenValue): void
    {
        foreach (static::$listenerList as $listener) {
            $listener->doReplaced($loginType, $loginId, $tokenValue);
        }
    }

    public static function doDisable(string $loginType, mixed $loginId, string $service, int $level, int $disableTime): void
    {
        foreach (static::$listenerList as $listener) {
            $listener->doDisable($loginType, $loginId, $service, $level, $disableTime);
        }
    }

    public static function doUntieDisable(string $loginType, mixed $loginId, string $service): void
    {
        foreach (static::$listenerList as $listener) {
            $listener->doUntieDisable($loginType, $loginId, $service);
        }
    }

    public static function doOpenSafe(string $loginType, string $tokenValue, string $service, int $safeTime): void
    {
        foreach (static::$listenerList as $listener) {
            $listener->doOpenSafe($loginType, $tokenValue, $service, $safeTime);
        }
    }

    public static function doCloseSafe(string $loginType, string $tokenValue, string $service): void
    {
        foreach (static::$listenerList as $listener) {
            $listener->doCloseSafe($loginType, $tokenValue, $service);
        }
    }

    public static function doCreateSession(string $id): void
    {
        foreach (static::$listenerList as $listener) {
            $listener->doCreateSession($id);
        }
    }

    public static function doLogoutSession(string $id): void
    {
        foreach (static::$listenerList as $listener) {
            $listener->doLogoutSession($id);
        }
    }

    public static function doRenewTimeout(string $loginType, mixed $loginId, string $tokenValue, int $timeout): void
    {
        foreach (static::$listenerList as $listener) {
            $listener->doRenewTimeout($loginType, $loginId, $tokenValue, $timeout);
        }
    }

    public static function doRegisterComponent(string $compName, ?object $compObj): void
    {
        foreach (static::$listenerList as $listener) {
            if (method_exists($listener, 'doRegisterComponent')) {
                $listener->doRegisterComponent($compName, $compObj);
            }
        }
    }

    public static function doRegisterAnnotationHandler(SaAnnotationHandlerInterface $handler): void
    {
        foreach (static::$listenerList as $listener) {
            if (method_exists($listener, 'doRegisterAnnotationHandler')) {
                $listener->doRegisterAnnotationHandler($handler);
            }
        }
    }

    public static function doSetStpLogic(object $stpLogic): void
    {
        foreach (static::$listenerList as $listener) {
            if (method_exists($listener, 'doSetStpLogic')) {
                $listener->doSetStpLogic($stpLogic);
            }
        }
    }

    public static function doSetConfig(object $config): void
    {
        foreach (static::$listenerList as $listener) {
            if (method_exists($listener, 'doSetConfig')) {
                $listener->doSetConfig($config);
            }
        }
    }
}
