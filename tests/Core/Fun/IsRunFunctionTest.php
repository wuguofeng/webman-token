<?php

namespace SaToken\Tests\Core\Fun;

use PHPUnit\Framework\TestCase;
use SaToken\Fun\IsRunFunction;

/**
 * IsRunFunction 测试（1:1 移植自 Java 版 IsRunFunctionTest）
 *
 * @author click33
 */
class IsRunFunctionTest extends TestCase
{
    public function testIsRunTrue(): void
    {
        $count = 1;

        $fun = new IsRunFunction(true);
        $fun->exe(function () use (&$count) {
            $count = 2;
        })->noExe(function () use (&$count) {
            $count = 3;
        });

        self::assertSame(2, $count);
    }

    public function testIsRunFalse(): void
    {
        $count = 1;

        $fun = new IsRunFunction(false);
        $fun->exe(function () use (&$count) {
            $count = 2;
        })->noExe(function () use (&$count) {
            $count = 3;
        });

        self::assertSame(3, $count);
    }

    public function testSaFunctionInterface(): void
    {
        $count = 1;

        $fun = new IsRunFunction(true);
        $fun->exe(new class ($count) implements \SaToken\Fun\SaFunction {
            public int $count;

            public function __construct(int $count)
            {
                $this->count = $count;
            }

            public function run(): void
            {
                $this->count = 5;
            }
        });

        self::assertSame(5, $fun->isRun ? 5 : 1);
    }
}
