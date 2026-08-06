<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use SaToken\Annotation\SaMode;
use SaToken\ApiKey\Annotation\SaCheckApiKey;
use SaToken\ApiKey\Config\SaApiKeyConfig;
use SaToken\ApiKey\Exception\ApiKeyException;
use SaToken\ApiKey\Exception\ApiKeyScopeException;
use SaToken\ApiKey\Loader\SaApiKeyDataLoader;
use SaToken\ApiKey\Model\ApiKeyModel;
use SaToken\ApiKey\SaApiKeyManager;
use SaToken\ApiKey\Template\SaApiKeyTemplate;
use SaToken\ApiKey\Template\SaApiKeyUtil;
use SaToken\Context\Mock\SaRequestForMock;
use SaToken\Context\Mock\SaTokenContextForMock;
use SaToken\Context\Mock\SaTokenContextMockUtil;
use SaToken\Context\Model\SaRequest;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\SaManager;
use SaToken\Strategy\SaAnnotationStrategy;

/**
 * API Key 模块测试（SaApiKeyUtil / SaApiKeyTemplate / ApiKeyModel / SaCheckApiKey）
 */
class ApiKeyModuleTest extends TestCase
{
    protected function setUp(): void
    {
        SaManager::setSaTokenDao(new SaTokenDaoDefaultImpl());
        SaApiKeyManager::setConfig(null);
        SaApiKeyManager::setSaApiKeyDataLoader(null);
        SaApiKeyManager::setSaApiKeyTemplate(null);
        SaTokenContextMockUtil::init();
    }

    // ------------------- 创建与读取 -------------------

    public function testCreateAndGetApiKey(): void
    {
        $ak = SaApiKeyUtil::createApiKeyModel(10001)
            ->setTitle('测试Key')
            ->addScope('user:read', 'user:write')
            ->addExtra('dept', 'IT');
        SaApiKeyUtil::saveApiKey($ak);

        $saved = SaApiKeyUtil::getApiKey($ak->getApiKey());
        self::assertNotNull($saved);
        self::assertSame('测试Key', $saved->getTitle());
        self::assertSame(10001, $saved->getLoginId());
        self::assertSame(['user:read', 'user:write'], $saved->getScopes());
        self::assertSame('IT', $saved->getExtra('dept'));
        self::assertTrue($saved->getIsValid());
    }

    public function testGetInvalidApiKeyReturnsNull(): void
    {
        self::assertNull(SaApiKeyUtil::getApiKey('AK-not-exist-123'));
    }

    public function testCreateApiKeyPrefix(): void
    {
        $ak = SaApiKeyUtil::createApiKeyModel(10001);
        self::assertStringStartsWith('AK-', $ak->getApiKey());
        self::assertGreaterThan(10, strlen($ak->getApiKey()));
    }

    public function testRandomKeyUnique(): void
    {
        $k1 = SaApiKeyUtil::createApiKeyModel(10001)->getApiKey();
        $k2 = SaApiKeyUtil::createApiKeyModel(10001)->getApiKey();
        self::assertNotSame($k1, $k2);
    }

    // ------------------- 校验 -------------------

    public function testCheckApiKey(): void
    {
        $ak = SaApiKeyUtil::createApiKeyModel(10001);
        SaApiKeyUtil::saveApiKey($ak);
        $checked = SaApiKeyUtil::checkApiKey($ak->getApiKey());
        self::assertSame(10001, $checked->getLoginId());
        self::assertSame(10001, SaApiKeyUtil::getLoginIdByApiKey($ak->getApiKey()));
    }

    public function testCheckApiKeyInvalidThrows(): void
    {
        try {
            SaApiKeyUtil::checkApiKey('AK-invalid');
            self::fail('应该抛出 ApiKeyException');
        } catch (ApiKeyException $e) {
            self::assertSame(12301, $e->getCode());
        }
    }

    public function testCheckApiKeyExpiredThrows(): void
    {
        // save 已过期的 key 会被直接删除，因此用「数据库加载器返回过期模型」来触发过期校验
        $expired = (new ApiKeyModel())
            ->setApiKey('AK-expired')
            ->setLoginId(10001)
            ->setExpiresTime(1); // 1970 年，必然过期
        SaApiKeyManager::setSaApiKeyDataLoader(new class($expired) extends SaApiKeyDataLoader {
            private ApiKeyModel $expired;

            public function __construct(ApiKeyModel $expired)
            {
                $this->expired = $expired;
            }

            public function getApiKeyModelFromDatabase(string $namespace, string $apiKey): ?ApiKeyModel
            {
                return $apiKey === 'AK-expired' ? $this->expired : null;
            }
        });

        try {
            SaApiKeyUtil::checkApiKey('AK-expired');
            self::fail('应该抛出 ApiKeyException');
        } catch (ApiKeyException $e) {
            self::assertSame(12302, $e->getCode());
        }
    }

    public function testCheckApiKeyDisabledThrows(): void
    {
        $ak = SaApiKeyUtil::createApiKeyModel(10001)->setIsValid(false);
        SaApiKeyUtil::saveApiKey($ak);
        try {
            SaApiKeyUtil::checkApiKey($ak->getApiKey());
            self::fail('应该抛出 ApiKeyException');
        } catch (ApiKeyException $e) {
            self::assertSame(12303, $e->getCode());
        }
    }

    // ------------------- Scope -------------------

    public function testScopeAndMode(): void
    {
        $ak = SaApiKeyUtil::createApiKeyModel(10001)->addScope('user:read', 'user:write');
        SaApiKeyUtil::saveApiKey($ak);
        $key = $ak->getApiKey();

        self::assertTrue(SaApiKeyUtil::hasApiKeyScope($key, ['user:read', 'user:write']));
        self::assertFalse(SaApiKeyUtil::hasApiKeyScope($key, ['user:read', 'order:list']));
        self::assertTrue(SaApiKeyUtil::hasApiKeyScopeOr($key, ['order:list', 'user:read']));
        self::assertFalse(SaApiKeyUtil::hasApiKeyScopeOr($key, ['order:list', 'order:delete']));

        try {
            SaApiKeyUtil::checkApiKeyScope($key, ['order:list']);
            self::fail('应该抛出 ApiKeyScopeException');
        } catch (ApiKeyScopeException $e) {
            self::assertSame(12311, $e->getCode());
            self::assertSame('order:list', $e->getScope());
        }
    }

    public function testScopeEmptyArrayPasses(): void
    {
        $ak = SaApiKeyUtil::createApiKeyModel(10001);
        SaApiKeyUtil::saveApiKey($ak);
        // 空 scope 数组直接通过
        SaApiKeyUtil::checkApiKeyScope($ak->getApiKey(), []);
        SaApiKeyUtil::checkApiKeyScopeOr($ak->getApiKey(), []);
        self::assertTrue(SaApiKeyUtil::hasApiKeyScope($ak->getApiKey(), []));
    }

    // ------------------- LoginId 归属 -------------------

    public function testCheckApiKeyLoginId(): void
    {
        $ak = SaApiKeyUtil::createApiKeyModel(10001);
        SaApiKeyUtil::saveApiKey($ak);

        self::assertTrue(SaApiKeyUtil::isApiKeyLoginId($ak->getApiKey(), 10001));
        self::assertTrue(SaApiKeyUtil::isApiKeyLoginId($ak->getApiKey(), '10001')); // 字符串比较
        self::assertFalse(SaApiKeyUtil::isApiKeyLoginId($ak->getApiKey(), 20002));

        try {
            SaApiKeyUtil::checkApiKeyLoginId($ak->getApiKey(), 20002);
            self::fail('应该抛出 ApiKeyException');
        } catch (ApiKeyException $e) {
            self::assertSame(12312, $e->getCode());
        }
    }

    // ------------------- 索引操作 -------------------

    public function testGetApiKeyList(): void
    {
        $ak1 = SaApiKeyUtil::createApiKeyModel(10001)->setTitle('k1');
        $ak2 = SaApiKeyUtil::createApiKeyModel(10001)->setTitle('k2');
        SaApiKeyUtil::saveApiKey($ak1);
        SaApiKeyUtil::saveApiKey($ak2);

        $list = SaApiKeyUtil::getApiKeyList(10001);
        self::assertCount(2, $list);
        $titles = array_map(fn(ApiKeyModel $ak) => $ak->getTitle(), $list);
        sort($titles);
        self::assertSame(['k1', 'k2'], $titles);

        // 其它用户无记录
        self::assertSame([], SaApiKeyUtil::getApiKeyList(20002));
    }

    public function testDeleteApiKey(): void
    {
        $ak = SaApiKeyUtil::createApiKeyModel(10001);
        SaApiKeyUtil::saveApiKey($ak);
        self::assertCount(1, SaApiKeyUtil::getApiKeyList(10001));

        SaApiKeyUtil::deleteApiKey($ak->getApiKey());
        self::assertNull(SaApiKeyUtil::getApiKey($ak->getApiKey()));
        self::assertSame([], SaApiKeyUtil::getApiKeyList(10001));
    }

    public function testDeleteApiKeyByLoginId(): void
    {
        $ak1 = SaApiKeyUtil::createApiKeyModel(10001);
        $ak2 = SaApiKeyUtil::createApiKeyModel(10001);
        SaApiKeyUtil::saveApiKey($ak1);
        SaApiKeyUtil::saveApiKey($ak2);

        SaApiKeyUtil::deleteApiKeyByLoginId(10001);
        self::assertNull(SaApiKeyUtil::getApiKey($ak1->getApiKey()));
        self::assertNull(SaApiKeyUtil::getApiKey($ak2->getApiKey()));
        self::assertSame([], SaApiKeyUtil::getApiKeyList(10001));
    }

    public function testDeleteApiKeyByLoginIdWhenNoRecordIndex(): void
    {
        SaApiKeyManager::getConfig()->setIsRecordIndex(false);
        // 未开启索引：直接返回，不报错
        SaApiKeyUtil::deleteApiKeyByLoginId(10001);
        self::assertSame([], SaApiKeyUtil::getApiKeyList(10001));
    }

    // ------------------- 自定义命名空间 -------------------

    public function testCustomNamespace(): void
    {
        $template = new SaApiKeyTemplate('custom');
        SaApiKeyManager::setSaApiKeyTemplate($template);

        $ak = SaApiKeyUtil::createApiKeyModel(1);
        SaApiKeyUtil::saveApiKey($ak);

        // 默认命名空间下查不到
        self::assertNull((new SaApiKeyTemplate())->getApiKey($ak->getApiKey()));
        // 自定义命名空间下可查到
        self::assertNotNull($template->getApiKey($ak->getApiKey()));
    }

    // ------------------- 数据加载器 -------------------

    public function testCustomDataLoaderFallback(): void
    {
        $stored = (new ApiKeyModel())
            ->setApiKey('AK-from-db')
            ->setLoginId(999)
            ->setExpiresTime(-1);
        $loader = new class($stored) extends SaApiKeyDataLoader {
            private ApiKeyModel $stored;

            public function __construct(ApiKeyModel $stored)
            {
                $this->stored = $stored;
            }

            public function getApiKeyModelFromDatabase(string $namespace, string $apiKey): ?ApiKeyModel
            {
                return $apiKey === 'AK-from-db' ? $this->stored : null;
            }
        };
        SaApiKeyManager::setSaApiKeyDataLoader($loader);

        // 缓存中没有时从数据库加载，并自动缓存
        $ak = SaApiKeyUtil::getApiKey('AK-from-db');
        self::assertNotNull($ak);
        self::assertSame(999, $ak->getLoginId());

        // 已缓存：直接命中
        self::assertNotNull(SaApiKeyUtil::getApiKey('AK-from-db'));
        self::assertNull(SaApiKeyUtil::getApiKey('AK-not-in-db'));
    }

    // ------------------- 请求读取 -------------------

    private function buildRequest(array $paramMap = [], array $headerMap = []): SaRequest
    {
        return (new SaRequestForMock())
            ->setParamMap($paramMap)
            ->setHeaderMap($headerMap);
    }

    public function testReadApiKeyValueFromParam(): void
    {
        $request = $this->buildRequest(['apikey' => 'AK-param-001']);
        self::assertSame('AK-param-001', SaApiKeyUtil::readApiKeyValue($request));
    }

    public function testReadApiKeyValueFromHeader(): void
    {
        $request = $this->buildRequest([], ['apikey' => 'AK-header-001']);
        self::assertSame('AK-header-001', SaApiKeyUtil::readApiKeyValue($request));
    }

    public function testReadApiKeyValueFromAuthorizationBasic(): void
    {
        $request = $this->buildRequest([], ['Authorization' => 'Basic AK-basic-001:']);
        self::assertSame('AK-basic-001', SaApiKeyUtil::readApiKeyValue($request));
    }

    public function testReadApiKeyValueFromAuthorizationPlain(): void
    {
        $request = $this->buildRequest([], ['Authorization' => 'AK-plain-001']);
        self::assertSame('AK-plain-001', SaApiKeyUtil::readApiKeyValue($request));
    }

    public function testReadApiKeyValueNotFound(): void
    {
        $request = $this->buildRequest([], []);
        self::assertNull(SaApiKeyUtil::readApiKeyValue($request));
    }

    public function testCurrentApiKey(): void
    {
        $ak = SaApiKeyUtil::createApiKeyModel(10001);
        SaApiKeyUtil::saveApiKey($ak);

        SaTokenContextForMock::setRequestObject(
            $this->buildRequest([], ['apikey' => $ak->getApiKey()])
        );
        self::assertSame($ak->getApiKey(), SaApiKeyUtil::currentApiKey()->getApiKey());
    }

    public function testCurrentApiKeyInvalidThrows(): void
    {
        SaTokenContextForMock::setRequestObject(
            $this->buildRequest([], ['apikey' => 'AK-invalid'])
        );
        try {
            SaApiKeyUtil::currentApiKey();
            self::fail('应该抛出 ApiKeyException');
        } catch (ApiKeyException $e) {
            self::assertSame(12301, $e->getCode());
        }
    }

    // ------------------- 注解校验 -------------------

    public function testAnnotationCheckApiKey(): void
    {
        SaApiKeyManager::install();

        $ak = SaApiKeyUtil::createApiKeyModel(10001);
        SaApiKeyUtil::saveApiKey($ak);
        SaTokenContextForMock::setRequestObject(
            $this->buildRequest([], ['apikey' => $ak->getApiKey()])
        );

        $strategy = SaAnnotationStrategy::instance();
        ($strategy->checkMethodAnnotation)(new ReflectionMethod(ApiKeyAnnoController::class, 'needApiKey'));

        // 无 scope 的注解校验通过，无需断言失败
        self::assertTrue(true);
    }

    public function testAnnotationCheckApiKeyInvalidThrows(): void
    {
        SaApiKeyManager::install();
        SaTokenContextForMock::setRequestObject(
            $this->buildRequest([], ['apikey' => 'AK-invalid'])
        );

        try {
            $strategy = SaAnnotationStrategy::instance();
            ($strategy->checkMethodAnnotation)(new ReflectionMethod(ApiKeyAnnoController::class, 'needApiKey'));
            self::fail('应该抛出 ApiKeyException');
        } catch (ApiKeyException $e) {
            self::assertSame(12301, $e->getCode());
        }
    }

    public function testAnnotationCheckApiKeyScopeAnd(): void
    {
        SaApiKeyManager::install();

        $ak = SaApiKeyUtil::createApiKeyModel(10001)->addScope('user:read', 'user:write');
        SaApiKeyUtil::saveApiKey($ak);

        // 具备全部 scope 通过
        SaTokenContextForMock::setRequestObject(
            $this->buildRequest([], ['apikey' => $ak->getApiKey()])
        );
        $strategy = SaAnnotationStrategy::instance();
        ($strategy->checkMethodAnnotation)(new ReflectionMethod(ApiKeyAnnoController::class, 'needScope'));

        // 缺少 scope 抛出异常
        $ak2 = SaApiKeyUtil::createApiKeyModel(10001)->addScope('user:read');
        SaApiKeyUtil::saveApiKey($ak2);
        SaTokenContextForMock::setRequestObject(
            $this->buildRequest([], ['apikey' => $ak2->getApiKey()])
        );
        try {
            ($strategy->checkMethodAnnotation)(new ReflectionMethod(ApiKeyAnnoController::class, 'needScope'));
            self::fail('应该抛出 ApiKeyScopeException');
        } catch (ApiKeyScopeException $e) {
            self::assertSame(12311, $e->getCode());
        }
    }

    public function testAnnotationCheckApiKeyScopeOr(): void
    {
        SaApiKeyManager::install();

        // OR 模式：具备其一即可
        $ak = SaApiKeyUtil::createApiKeyModel(10001)->addScope('user:read');
        SaApiKeyUtil::saveApiKey($ak);
        SaTokenContextForMock::setRequestObject(
            $this->buildRequest([], ['apikey' => $ak->getApiKey()])
        );

        $strategy = SaAnnotationStrategy::instance();
        ($strategy->checkMethodAnnotation)(new ReflectionMethod(ApiKeyAnnoController::class, 'needScopeOr'));
        self::assertTrue(true);
    }

    // ------------------- Model 自检 -------------------

    public function testCheckByCanSaved(): void
    {
        // apiKey 为空
        try {
            (new ApiKeyModel())->setLoginId(1)->setExpiresTime(-1)->checkByCanSaved();
            self::fail('应该抛出 ApiKeyException');
        } catch (ApiKeyException $e) {
            self::assertSame(12304, $e->getCode());
        }

        // loginId 为空
        try {
            (new ApiKeyModel())->setApiKey('AK-x')->setExpiresTime(-1)->checkByCanSaved();
            self::fail('应该抛出 ApiKeyException');
        } catch (ApiKeyException $e) {
            self::assertSame(12304, $e->getCode());
        }

        // expiresTime 为 0
        $ak = (new ApiKeyModel())->setApiKey('AK-x')->setLoginId(1);
        self::assertSame(0, $ak->getExpiresTime());
        try {
            $ak->checkByCanSaved();
            self::fail('应该抛出 ApiKeyException');
        } catch (ApiKeyException $e) {
            self::assertSame(12304, $e->getCode());
        }
    }

    public function testExpiresInAndTimeExpired(): void
    {
        $now = (int) (microtime(true) * 1000);

        // 永不过期
        $ak = (new ApiKeyModel())->setExpiresTime(-1);
        self::assertSame(-1, $ak->expiresIn());
        self::assertFalse($ak->timeExpired());

        // 未过期
        $ak->setExpiresTime($now + 60_000);
        self::assertGreaterThan(0, $ak->expiresIn());
        self::assertFalse($ak->timeExpired());

        // 已过期
        $ak->setExpiresTime($now - 1000);
        self::assertSame(-2, $ak->expiresIn());
        self::assertTrue($ak->timeExpired());
    }

    public function testAddExtraAndRemoveExtra(): void
    {
        $ak = (new ApiKeyModel())->addExtra('a', 1)->addExtra('b', 2);
        self::assertSame(1, $ak->getExtra('a'));
        self::assertSame(2, $ak->removeExtra('b'));
        self::assertNull($ak->getExtra('b'));
        self::assertNull($ak->getExtra('not-exist'));
    }
}

/**
 * 注解鉴权测试用控制器
 */
class ApiKeyAnnoController
{
    #[SaCheckApiKey]
    public function needApiKey(): void
    {
    }

    #[SaCheckApiKey(scope: ['user:read', 'user:write'])]
    public function needScope(): void
    {
    }

    #[SaCheckApiKey(scope: ['order:list', 'user:read'], mode: SaMode::OR)]
    public function needScopeOr(): void
    {
    }
}
