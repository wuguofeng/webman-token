<?php

namespace SaToken\Annotation;

use Attribute;

/**
 * 权限校验注解
 *
 * <p> 被标注的方法/类在被访问时需要先通过权限校验 </p>
 *
 * @author click33
 * @since 1.27.0
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
class SaCheckPermission
{
    public function __construct(
        /**
         * 需要校验的权限码 [ 数组 ]
         */
        public array $value = [],
        /**
         * 验证模式：AND | OR，默认 AND
         */
        public SaMode $mode = SaMode::AND,
        /**
         * 在权限校验不通过时的次要选择，两者只要其一校验成功即可通过校验
         *
         * <p>
         * 例1：#[SaCheckPermission(value: ['user-add'], orRole: ['admin'])]，
         * 代表本次请求只要具有 user-add 权限 或 admin 角色 其一即可通过校验。
         * </p>
         *
         * <p>
         * 例2：orRole = ['admin', 'manager', 'staff']，具有三个角色其一即可。 <br>
         * 例3：orRole = ['admin, manager, staff']，必须三个角色同时具备。
         * </p>
         */
        public array $orRole = [],
        /**
         * 多账号体系下所属的账号体系标识，非多账号体系无需关注此值
         */
        public string $type = '',
    ) {
    }
}
