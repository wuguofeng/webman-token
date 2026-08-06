<?php

namespace SaToken\Tests\Core\Util;

use PHPUnit\Framework\TestCase;
use SaToken\Util\SaResult;

/**
 * SaResult 结果集测试（1:1 移植自 Java 版 SaResultTest）
 *
 * @author click33
 */
class SaResultTest extends TestCase
{
    // 构造函数构建
    public function test(): void
    {
        // 无参构造时，默认所有参数为 null
        $res = new SaResult();
        self::assertNull($res->getCode());
        self::assertNull($res->getMsg());
        self::assertNull($res->getData());

        // 全参数构造
        $res2 = new SaResult(200, 'ok', 'zhangsan');
        self::assertSame(200, $res2->getCode());
        self::assertSame('ok', $res2->getMsg());
        self::assertSame('zhangsan', $res2->getData());

        // 自定义写值取值
        $res->set('age', 18);
        self::assertSame(18, $res->get('age'));
        self::assertSame(18, $res->getOrDefault('age', 20));
        self::assertSame(20, $res->getOrDefault('age2', 20));
    }

    // 静态函数快速构建
    public function test2(): void
    {
        // ok 和 error
        self::assertSame(200, SaResult::ok()->getCode());
        self::assertSame(500, SaResult::error()->getCode());
        self::assertSame('错误', SaResult::error('错误')->getMsg());

        // 指定 code
        $res = SaResult::code(201);
        self::assertSame(201, $res->getCode());

        // 全参数构造
        $res2 = new SaResult(200, 'ok', 'zhangsan');
        self::assertSame(200, $res2->getCode());
        self::assertSame('ok', $res2->getMsg());
        self::assertSame('zhangsan', $res2->getData());
        // 序列化
        self::assertSame('{"code":200,"msg":"ok","data":"zhangsan"}', (string)$res2);
        // data 为 int 时的序列化
        $res2->setData(1);
        self::assertSame('{"code":200,"msg":"ok","data":1}', (string)$res2);

        // Map 构造
        $map = ['key1' => 'value1', 'key2' => 'value2'];
        $res4 = new SaResult(map: $map);
        self::assertSame('value1', $res4->get('key1'));
        self::assertSame('value2', $res4->get('key2'));
    }
}
