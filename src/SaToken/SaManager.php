<?php

namespace SaToken;

use SaToken\Application\StpInterface;
use SaToken\Application\StpInterfaceDefaultImpl;
use SaToken\Config\SaTokenConfig;
use SaToken\Config\SaTokenConfigFactory;
use SaToken\Context\SaTokenContext;
use SaToken\Context\SaTokenContextForThreadLocal;
use SaToken\Dao\SaTokenDao;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\Error\SaErrorCode;
use SaToken\Exception\SaTokenException;
use SaToken\Http\SaHttpTemplate;
use SaToken\Http\SaHttpTemplateDefaultImpl;
use SaToken\Json\SaJsonTemplate;
use SaToken\Json\SaJsonTemplateDefaultImpl;
use SaToken\Listener\SaTokenEventCenter;
use SaToken\Log\SaLog;
use SaToken\Log\SaLogForConsole;
use SaToken\Same\SaSameTemplate;
use SaToken\Serializer\SaSerializerTemplate;
use SaToken\Serializer\SaSerializerTemplateForJson;
use SaToken\Strategy\SaStrategy;
use SaToken\Temp\SaTempTemplate;
use SaToken\Totp\SaTotpTemplate;
use SaToken\Util\SaFoxUtil;

/**
 * 管理 Sa-Token 所有全局组件，可通过此类快速获取、写入各种全局组件对象
 *
 * @author click33
 * @since 1.18.0
 */
class SaManager
{
    /**
     * 全局配置对象
     */
    public static ?SaTokenConfig $config = null;

    public static function setConfig(?SaTokenConfig $config): void
    {
        static::$config = $config;

        // 打印 banner
        if ($config !== null && $config->getIsPrint()) {
            SaFoxUtil::printSaToken();
        }

        // 如果此 config 对象没有配置 isColorLog 的值，则框架为它自动判断一下
        if ($config !== null && $config->getIsLog() && $config->getIsColorLog() === null) {
            $config->setIsColorLog(SaFoxUtil::isCanColorLog());
        }

        // $$ 全局事件
        SaTokenEventCenter::doSetConfig($config);
    }

    /**
     * 获取 Sa-Token 的全局配置信息
     */
    public static function getConfig(): SaTokenConfig
    {
        if (static::$config === null) {
            static::$config = SaTokenConfigFactory::createConfig();
        }
        return static::$config;
    }

    // ------------------- 持久化组件 -------------------

    protected static ?SaTokenDao $saTokenDao = null;

    public static function setSaTokenDao(?SaTokenDao $saTokenDao): void
    {
        static::setSaTokenDaoMethod($saTokenDao);
        SaTokenEventCenter::doRegisterComponent('SaTokenDao', $saTokenDao);
    }

    protected static function setSaTokenDaoMethod(?SaTokenDao $saTokenDao): void
    {
        if (static::$saTokenDao !== null) {
            static::$saTokenDao->destroy();
        }
        static::$saTokenDao = $saTokenDao;
        if (static::$saTokenDao !== null) {
            static::$saTokenDao->init();
        }
    }

    public static function getSaTokenDao(): SaTokenDao
    {
        if (static::$saTokenDao === null) {
            static::$saTokenDao = new SaTokenDaoDefaultImpl();
        }
        return static::$saTokenDao;
    }

    // ------------------- 权限数据源组件 -------------------

    protected static ?StpInterface $stpInterface = null;

    public static function setStpInterface(?StpInterface $stpInterface): void
    {
        static::$stpInterface = $stpInterface;
        SaTokenEventCenter::doRegisterComponent('StpInterface', $stpInterface);
    }

    public static function getStpInterface(): StpInterface
    {
        if (static::$stpInterface === null) {
            static::$stpInterface = new StpInterfaceDefaultImpl();
        }
        return static::$stpInterface;
    }

    // ------------------- 上下文组件 -------------------

    protected static ?SaTokenContext $saTokenContext = null;

    public static function setSaTokenContext(?SaTokenContext $saTokenContext): void
    {
        static::$saTokenContext = $saTokenContext;
        SaTokenEventCenter::doRegisterComponent('SaTokenContext', $saTokenContext);
    }

    public static function getSaTokenContext(): SaTokenContext
    {
        if (static::$saTokenContext === null) {
            static::$saTokenContext = new SaTokenContextForThreadLocal();
        }
        return static::$saTokenContext;
    }

    // ------------------- 临时 token 认证模块 -------------------

    protected static ?SaTempTemplate $saTempTemplate = null;

    public static function setSaTempTemplate(?SaTempTemplate $saTempTemplate): void
    {
        static::$saTempTemplate = $saTempTemplate;
        SaTokenEventCenter::doRegisterComponent('SaTempTemplate', $saTempTemplate);
    }

    public static function getSaTempTemplate(): SaTempTemplate
    {
        if (static::$saTempTemplate === null) {
            static::$saTempTemplate = new SaTempTemplate();
        }
        return static::$saTempTemplate;
    }

    // ------------------- JSON 转换器 -------------------

    protected static ?SaJsonTemplate $saJsonTemplate = null;

    public static function setSaJsonTemplate(?SaJsonTemplate $saJsonTemplate): void
    {
        static::$saJsonTemplate = $saJsonTemplate;
        SaTokenEventCenter::doRegisterComponent('SaJsonTemplate', $saJsonTemplate);
    }

    public static function getSaJsonTemplate(): SaJsonTemplate
    {
        if (static::$saJsonTemplate === null) {
            static::$saJsonTemplate = new SaJsonTemplateDefaultImpl();
        }
        return static::$saJsonTemplate;
    }

    // ------------------- HTTP 转换器 -------------------

    protected static ?SaHttpTemplate $saHttpTemplate = null;

    public static function setSaHttpTemplate(?SaHttpTemplate $saHttpTemplate): void
    {
        static::$saHttpTemplate = $saHttpTemplate;
        SaTokenEventCenter::doRegisterComponent('SaHttpTemplate', $saHttpTemplate);
    }

    public static function getSaHttpTemplate(): SaHttpTemplate
    {
        if (static::$saHttpTemplate === null) {
            static::$saHttpTemplate = new SaHttpTemplateDefaultImpl();
        }
        return static::$saHttpTemplate;
    }

    // ------------------- 序列化器 -------------------

    protected static ?SaSerializerTemplate $saSerializerTemplate = null;

    public static function setSaSerializerTemplate(?SaSerializerTemplate $saSerializerTemplate): void
    {
        static::$saSerializerTemplate = $saSerializerTemplate;
        SaTokenEventCenter::doRegisterComponent('SaSerializerTemplate', $saSerializerTemplate);
    }

    public static function getSaSerializerTemplate(): SaSerializerTemplate
    {
        if (static::$saSerializerTemplate === null) {
            static::$saSerializerTemplate = new SaSerializerTemplateForJson();
        }
        return static::$saSerializerTemplate;
    }

    /**
     * 获取序列化器（兼容别名）
     */
    public static function getSerializer(): SaSerializerTemplate
    {
        return static::getSaSerializerTemplate();
    }

    // ------------------- Same-Token 同源系统认证模块 -------------------

    protected static ?SaSameTemplate $saSameTemplate = null;

    public static function setSaSameTemplate(?SaSameTemplate $saSameTemplate): void
    {
        static::$saSameTemplate = $saSameTemplate;
        SaTokenEventCenter::doRegisterComponent('SaSameTemplate', $saSameTemplate);
    }

    public static function getSaSameTemplate(): SaSameTemplate
    {
        if (static::$saSameTemplate === null) {
            static::$saSameTemplate = new SaSameTemplate();
        }
        return static::$saSameTemplate;
    }

    // ------------------- 日志输出器 -------------------

    public static SaLog $log;

    public static function setLog(SaLog $log): void
    {
        static::$log = $log;
        SaTokenEventCenter::doRegisterComponent('SaLog', $log);
    }

    public static function getLog(): SaLog
    {
        return static::$log ??= new SaLogForConsole();
    }

    // ------------------- TOTP 算法类 -------------------

    protected static ?SaTotpTemplate $totpTemplate = null;

    public static function setSaTotpTemplate(?SaTotpTemplate $totpTemplate): void
    {
        static::$totpTemplate = $totpTemplate;
        SaTokenEventCenter::doRegisterComponent('SaTotpTemplate', $totpTemplate);
    }

    public static function getSaTotpTemplate(): SaTotpTemplate
    {
        if (static::$totpTemplate === null) {
            static::$totpTemplate = new SaTotpTemplate();
        }
        return static::$totpTemplate;
    }

    // ------------------- StpLogic 相关 -------------------

    /**
     * StpLogic 集合, 记录框架所有成功初始化的 StpLogic
     */
    public static array $stpLogicMap = [];

    /**
     * 向全局集合中 put 一个 StpLogic
     */
    public static function putStpLogic(object $stpLogic): void
    {
        static::$stpLogicMap[$stpLogic->getLoginType()] = $stpLogic;
    }

    /**
     * 在全局集合中移除一个 StpLogic
     */
    public static function removeStpLogic(string $loginType): void
    {
        unset(static::$stpLogicMap[$loginType]);
    }

    /**
     * 根据 LoginType 获取对应的 StpLogic，如果不存在则新建并返回
     */
    public static function getStpLogic(?string $loginType): object
    {
        return static::getStpLogicByCreate($loginType, true);
    }

    /**
     * 根据 LoginType 获取对应的 StpLogic（isCreate=是否自动创建）
     */
    public static function getStpLogicByCreate(?string $loginType, bool $isCreate): object
    {
        // 如果 type 为空则返回默认类型
        if ($loginType === null || $loginType === '') {
            $loginType = 'login';
        }

        // 从集合中获取
        $stpLogic = static::$stpLogicMap[$loginType] ?? null;
        if ($stpLogic === null) {
            // isCreate=true 时，自创建模式：自动创建并返回
            if ($isCreate) {
                $stpLogic = static::$stpLogicMap[$loginType] ?? null;
                if ($stpLogic === null) {
                    $stpLogic = (SaStrategy::instance()->createStpLogic)($loginType);
                }
            }
            // isCreate=false 时，严格校验模式：抛出异常
            else {
                throw (new SaTokenException('未能获取对应StpLogic，type=' . $loginType))->setCode(SaErrorCode::CODE_10002);
            }
        }
        return $stpLogic;
    }
}
