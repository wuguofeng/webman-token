<?php

namespace SaToken\Stp\Enums;

/**
 * 注销模式（枚举）
 *
 * @author click33
 * @since 1.37.0
 */
enum SaLogoutMode: string
{
    /** 注销（清除所有端登录状态） */
    case LOGOUT = 'LOGOUT';

    /** 踢下线（仅清除指定端登录状态） */
    case KICKOUT = 'KICKOUT';

    /** 被顶下线（仅清除指定端登录状态） */
    case REPLACED = 'REPLACED';
}
