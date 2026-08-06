<?php

namespace SaToken\Stp\Enums;

/**
 * 新设备登录后，旧设备退出登录的模式（枚举）
 *
 * @author click33
 * @since 1.42.0
 */
enum SaReplacedLoginExitMode: string
{
    /** 旧设备退出登录 */
    case OLD_DEVICE = 'OLD_DEVICE';

    /** 新设备退出登录 */
    case NEW_DEVICE = 'NEW_DEVICE';
}
