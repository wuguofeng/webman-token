<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use SaToken\Webman\Util\SaAntPathMatcher;

/**
 * Ant 风格路径匹配器测试
 */
class AntPathMatcherTest extends TestCase
{
    public function testExactMatch(): void
    {
        self::assertTrue(SaAntPathMatcher::match('/user/info', '/user/info'));
        self::assertFalse(SaAntPathMatcher::match('/user/info', '/user/list'));
    }

    public function testDoubleStar(): void
    {
        self::assertTrue(SaAntPathMatcher::match('/user/**', '/user/1/detail'));
        self::assertTrue(SaAntPathMatcher::match('/user/**', '/user'));
        self::assertTrue(SaAntPathMatcher::match('/**', '/a/b/c'));
        self::assertTrue(SaAntPathMatcher::match('/user/**/detail', '/user/x/y/detail'));
        self::assertFalse(SaAntPathMatcher::match('/user/**', '/admin'));
    }

    public function testSingleStar(): void
    {
        self::assertTrue(SaAntPathMatcher::match('/user/*', '/user/1'));
        self::assertFalse(SaAntPathMatcher::match('/user/*', '/user/1/detail'));
        self::assertTrue(SaAntPathMatcher::match('/user/*/info', '/user/1/info'));
        self::assertFalse(SaAntPathMatcher::match('/user/*/info', '/user/1/2/info'));
    }

    public function testQuestionMark(): void
    {
        self::assertTrue(SaAntPathMatcher::match('/user/?', '/user/a'));
        self::assertFalse(SaAntPathMatcher::match('/user/?', '/user/ab'));
    }

    public function testMixedWildcards(): void
    {
        self::assertTrue(SaAntPathMatcher::match('/u*er/**', '/user/a/b'));
        self::assertTrue(SaAntPathMatcher::match('/**/info', '/a/b/c/info'));
        self::assertFalse(SaAntPathMatcher::match('/**/info', '/a/b/c/post'));
    }
}
