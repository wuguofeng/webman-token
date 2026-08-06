<?php

namespace SaToken\Tests\Core\Application;

use PHPUnit\Framework\TestCase;
use SaToken\Context\SaHolder;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\SaManager;

/**
 * SaApplication 存取值测试（1:1 移植自 Java 版 SaApplicationTest）
 *
 * @author click33
 */
class SaApplicationTest extends TestCase
{
    protected function setUp(): void
    {
        SaManager::setSaTokenDao(new SaTokenDaoDefaultImpl());
        SaHolder::getApplication()->clear();
    }

    public function testSaApplication(): void
    {
        $application = SaHolder::getApplication();

        // 取值
        $application->set('age', '18');
        self::assertSame('18', (string)$application->get('age'));
        self::assertSame(18, $application->getInt('age'));
        self::assertSame(18, $application->getLong('age'));
        self::assertSame(18.0, $application->getFloat('age'));
        self::assertSame(18.0, $application->getDouble('age'));
        self::assertSame('18', $application->getString('age'));
        self::assertSame(18, $application->getOrDefault('age', 20));
        self::assertSame(20, $application->getOrDefault('age2', 20));
        self::assertNull($application->getString('age2'));
        // 有值时依然是原值
        self::assertSame('18', $application->getByFun('age', fn() => '23'));
        self::assertSame(18, $application->getInt('age'));
        // 无值时被写入新值
        self::assertSame('23', $application->getByFun('age2', fn() => '23'));
        self::assertSame(23, $application->getInt('age2'));

        // getModel 取值
        self::assertSame(18, $application->getModel('age', 'int'));
        self::assertSame(18, $application->getModelWithDefault('age', 'int', 30));
        self::assertSame(30, $application->getModelWithDefault('age3', 'int', 30));

        // 删除值
        $application->delete('age');
        self::assertNull($application->get('age'));

        // 是否为空
        self::assertTrue($application->valueIsNull(null));
        self::assertTrue($application->valueIsNull(''));
        self::assertFalse($application->valueIsNull('abc'));

        // 为空时才能写入
        $application->setByNull('age4', '18');
        self::assertSame(18, $application->getInt('age4'));
        $application->setByNull('age4', '20');
        self::assertSame(18, $application->getInt('age4'));

        // 清空
        $application->clear();
        self::assertCount(0, $application->keys());

        // 获取所有值
        $application->set('key1', 'value1');
        $application->set('key2', 'value2');
        $application->set('key3', 'value3');
        self::assertCount(3, $application->keys());

        // 空列表
        $application->clear();
        self::assertCount(0, $application->keys());
    }
}
