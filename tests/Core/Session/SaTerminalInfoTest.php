<?php

namespace SaToken\Tests\Core\Session;

use PHPUnit\Framework\TestCase;
use SaToken\Session\SaTerminalInfo;

/**
 * SaTerminalInfo 相关测试（1:1 移植自 Java 版 SaTerminalInfoTest）
 *
 * @author click33
 */
class SaTerminalInfoTest extends TestCase
{
    public function testSaTerminalInfo(): void
    {
        $terminal = new SaTerminalInfo();
        $terminal->setDeviceType('PC');
        $terminal->setTokenValue('ttt-value');

        self::assertSame('PC', $terminal->getDeviceType());
        self::assertSame('ttt-value', $terminal->getTokenValue());

        self::assertNotNull((string)$terminal);
    }
}
