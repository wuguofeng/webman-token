<?php

namespace SaToken\ApiKey\Annotation\Handler;

use SaToken\Annotation\SaAnnotationHandlerInterface;
use SaToken\Annotation\SaMode;
use SaToken\ApiKey\Annotation\SaCheckApiKey;
use SaToken\ApiKey\Template\SaApiKeyUtil;
use SaToken\Context\SaHolder;

/**
 * 注解 SaCheckApiKey 的处理器
 *
 * @author click33
 * @since 1.42.0
 */
class SaCheckApiKeyHandler implements SaAnnotationHandlerInterface
{
    public function getHandlerAnnotationClass(): string
    {
        return SaCheckApiKey::class;
    }

    public function check(object $at, mixed $element): void
    {
        $this->checkMethod($at, $element);
    }

    public function checkMethod(object $at, mixed $element): void
    {
        static::_checkMethod($at->scope, $at->mode);
    }

    public static function _checkMethod(array $scope, SaMode $mode): void
    {
        $apiKey = SaApiKeyUtil::readApiKeyValue(SaHolder::getRequest());
        if ($mode === SaMode::AND) {
            SaApiKeyUtil::checkApiKeyScope($apiKey, $scope);
        } else {
            SaApiKeyUtil::checkApiKeyScopeOr($apiKey, $scope);
        }
    }
}
