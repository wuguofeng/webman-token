<?php

namespace SaToken\Stp\Enums;

/**
 * 多端登录被顶下线时，跳转策略（枚举）
 *
 * @author click33
 * @since 1.42.0
 */
enum SaReplacedRange: string
{
    /** 仅当前端被顶下线 */
    case CURR_DEVICE_TYPE = 'CURR_DEVICE_TYPE';

    /** 所有端都被顶下线 */
    case ALL_DEVICE_TYPE = 'ALL_DEVICE_TYPE';
}
