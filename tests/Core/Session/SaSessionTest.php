<?php

namespace SaToken\Tests\Core\Session;

use PHPUnit\Framework\TestCase;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\SaManager;
use SaToken\Session\SaSession;
use SaToken\Session\SaTerminalInfo;

/**
 * SaSession 测试（1:1 移植自 Java 版 SaSessionTest）
 *
 * @author click33
 */
class SaSessionTest extends TestCase
{
    protected function setUp(): void
    {
        SaManager::setSaTokenDao(new SaTokenDaoDefaultImpl());
    }

    // 基础属性
    public function testProp(): void
    {
        $session = new SaSession('session-1001');
        self::assertSame('session-1001', $session->getId());

        // 属性读取
        $session = new SaSession();
        $session->setId('session-1009');
        self::assertSame('session-1009', $session->getId());

        $session->setCreateTime(1662241013902);
        self::assertSame(1662241013902, $session->getCreateTime());
    }

    // 基础存取值
    public function testSetGet(): void
    {
        $session = new SaSession('session-1002');
        $session->set('name', 'zhangsan');
        $session->set('age', 18);
        self::assertSame('zhangsan', $session->get('name'));
        self::assertSame(18, $session->get('age', 20));
        self::assertSame(20, $session->get('age2', 20));

        // 原本无值时才会写入
        $session->setByNull('name', 'lisi');
        self::assertSame('zhangsan', $session->get('name'));
        $session->setByNull('name2', 'lisi');
        self::assertSame('lisi', $session->get('name2'));

        // 复杂取值（对象原样存取）
        $user = new class ('zhangsan', 18) {
            public string $name;
            public int $age;

            public function __construct(string $name, int $age)
            {
                $this->name = $name;
                $this->age = $age;
            }
        };
        $session->set('user', $user);
        $user2 = $session->get('user');
        self::assertNotNull($user2);
        self::assertSame('zhangsan', $user2->name);
        self::assertSame(18, $user2->age);
    }

    // 测试有效期
    public function testSessionTimeout(): void
    {
        $session = new SaSession('session-1005');
        SaManager::getSaTokenDao()->setSession($session, 20000);
        $session->updateMaxTimeout(100);
        self::assertLessThanOrEqual(100, $session->timeout());
        // 仍然是 <=100
        $session->updateMaxTimeout(1000);
        self::assertLessThanOrEqual(100, $session->timeout());
        // Min 修改
        $session->updateMinTimeout(-1);
        self::assertSame(-1, $session->timeout());
    }

    // 测试 token 签名
    public function testSaTerminalInfo(): void
    {
        $session = new SaSession('session-1002');

        // 添加 Token 签名
        $session->addTerminal(new SaTerminalInfo(1, 'xxxx-xxxx-xxxx-xxxx-1', 'PC'));
        $session->addTerminal(new SaTerminalInfo(2, 'xxxx-xxxx-xxxx-xxxx-2', 'APP'));

        // 查询
        self::assertCount(2, $session->getTerminalList());
        self::assertSame('PC', $session->getTerminal('xxxx-xxxx-xxxx-xxxx-1')->getDeviceType());
        self::assertSame('APP', $session->getTerminal('xxxx-xxxx-xxxx-xxxx-2')->getDeviceType());

        // 删除一个
        $session->removeTerminal('xxxx-xxxx-xxxx-xxxx-1');
        self::assertCount(1, $session->getTerminalList());

        // 删除一个不存在的，则不影响 SaTerminalInfo 列表
        $session->removeTerminal('xxxx-xxxx-xxxx-xxxx-999');
        self::assertCount(1, $session->getTerminalList());

        // 重置整个签名列表
        $list = [
            new SaTerminalInfo(1, 'xxxx-xxxx-xxxx-xxxx-1', 'WEB'),
            new SaTerminalInfo(2, 'xxxx-xxxx-xxxx-xxxx-2', 'phone'),
            new SaTerminalInfo(3, 'xxxx-xxxx-xxxx-xxxx-3', 'ipad'),
        ];
        $session->setTerminalList($list);
        self::assertCount(3, $session->getTerminalList());
        self::assertSame('WEB', $session->getTerminal('xxxx-xxxx-xxxx-xxxx-1')->getDeviceType());
        self::assertSame('phone', $session->getTerminal('xxxx-xxxx-xxxx-xxxx-2')->getDeviceType());
        self::assertSame('ipad', $session->getTerminal('xxxx-xxxx-xxxx-xxxx-3')->getDeviceType());
    }

    // 测试重置 DataMap
    public function testDataMap(): void
    {
        $session = new SaSession('session-1003');
        $session->set('key1', 'value1');
        $session->set('key2', 'value2');
        $session->set('key3', 'value3');

        // 所有数据
        self::assertCount(3, $session->keys());
        self::assertCount(3, $session->getDataMap());

        // 重置所有数据
        $dataMap = ['aaa' => '111', 'bbb' => '222'];
        $session->refreshDataMap($dataMap);
        self::assertCount(2, $session->keys());
    }
}
