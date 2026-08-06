<?php

namespace SaToken\Stp\Enums;

/**
 * 注销范围（枚举）
 *
 * <p> 决定注销时，是仅清除当前 token，还是清空整个账号的登录状态 </p>
 *
 * @author click33
 * @since 1.42.0
 */
enum SaLogoutRange: string
{
    /** 仅注销当前 token */
    case TOKEN = 'TOKEN';

    /** 注销整个账号（所有 token） */
    case ACCOUNT = 'ACCOUNT';
}
