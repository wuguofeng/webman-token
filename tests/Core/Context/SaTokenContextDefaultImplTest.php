<?php

namespace SaToken\Tests\Core\Context;

use PHPUnit\Framework\TestCase;
use SaToken\Context\SaTokenContextDefaultImpl;
use SaToken\Exception\SaTokenContextException;

/**
 * SaTokenContextDefaultImpl 测试（1:1 移植自 Java 版 SaTokenContextDefaultImplTest）
 *
 * @author click33
 */
class SaTokenContextDefaultImplTest extends TestCase
{
    public function testSaTokenContextDefaultImpl(): void
    {
        $context = new SaTokenContextDefaultImpl();

        self::expectException(SaTokenContextException::class);
        $context->getStorage();

        self::expectException(SaTokenContextException::class);
        $context->getRequest();

        self::expectException(SaTokenContextException::class);
        $context->getResponse();
    }
}
