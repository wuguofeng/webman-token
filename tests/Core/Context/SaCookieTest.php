<?php

namespace SaToken\Tests\Core\Context;

use PHPUnit\Framework\TestCase;
use SaToken\Context\Model\SaCookie;

/**
 * SaCookie 测试（1:1 移植自 Java 版 SaCookieTest）
 *
 * @author click33
 */
class SaCookieTest extends TestCase
{
    public function test(): void
    {
        $cookie = (new SaCookie('satoken', 'xxxx-xxxx-xxxx-xxxx'))
            ->setDomain('https://sa-token.cc/')
            ->setMaxAge(-1)
            ->setPath('/')
            ->setSameSite('Lax')
            ->setHttpOnly(true)
            ->setSecure(true);

        self::assertSame('satoken', $cookie->getName());
        self::assertSame('xxxx-xxxx-xxxx-xxxx', $cookie->getValue());
        self::assertSame('https://sa-token.cc/', $cookie->getDomain());
        self::assertSame(-1, $cookie->getMaxAge());
        self::assertSame('/', $cookie->getPath());
        self::assertSame('Lax', $cookie->getSameSite());
        self::assertTrue($cookie->getHttpOnly());
        self::assertTrue($cookie->getSecure());
        self::assertSame(
            'satoken=xxxx-xxxx-xxxx-xxxx; Domain=https://sa-token.cc/; Path=/; Secure; HttpOnly; SameSite=Lax',
            $cookie->toHeaderValue()
        );

        self::assertNotNull((string)$cookie);
    }
}
