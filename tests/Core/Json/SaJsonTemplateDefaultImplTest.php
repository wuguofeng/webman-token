<?php

namespace SaToken\Tests\Core\Json;

use PHPUnit\Framework\TestCase;
use SaToken\Json\SaJsonTemplateDefaultImpl;

/**
 * json默认实现类测试（1:1 移植自 Java 版 SaJsonTemplateDefaultImplTest）
 *
 * <p>
 *     Java 版默认实现为“未实现组件（抛 NotImplException）”，
 *     PHP 版基于 json 扩展提供真实实现，故按实际行为做功能断言。
 * </p>
 *
 * @author click33
 */
class SaJsonTemplateDefaultImplTest extends TestCase
{
    public function testSaJsonTemplateDefaultImpl(): void
    {
        $saJsonTemplate = new SaJsonTemplateDefaultImpl();

        // 对象 → Json 字符串
        self::assertSame('{"name":"zhangsan"}', $saJsonTemplate->objectToJson(['name' => 'zhangsan']));

        // Json 字符串 → 对象
        self::assertSame(['name' => 'zhangsan'], $saJsonTemplate->jsonToObject('{"name":"zhangsan"}'));

        // Json 字符串 → Map
        self::assertSame(['name' => 'zhangsan'], $saJsonTemplate->jsonToMap('{"name":"zhangsan"}'));

        // 中文不转义
        self::assertSame('{"name":"张三"}', $saJsonTemplate->objectToJson(['name' => '张三']));
    }
}
