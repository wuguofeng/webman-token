<?php

namespace SaToken\Tests\Core\Util;

use PHPUnit\Framework\TestCase;
use SaToken\Util\SaFoxUtil;

/**
 * SaFoxUtil 工具类测试（1:1 移植自 Java 版 SaFoxUtilTest）
 *
 * @author click33
 */
class SaFoxUtilTest extends TestCase
{
    public function testGetRandomString(): void
    {
        $randomString = SaFoxUtil::getRandomString(8);
        self::assertSame(8, strlen($randomString));
    }

    public function testIsEmpty(): void
    {
        self::assertTrue(SaFoxUtil::isEmpty(''));
        self::assertTrue(SaFoxUtil::isEmpty(null));
        self::assertFalse(SaFoxUtil::isEmpty('abc'));

        self::assertTrue(SaFoxUtil::isNotEmpty('abc'));
        self::assertFalse(SaFoxUtil::isNotEmpty(null));
        self::assertFalse(SaFoxUtil::isNotEmpty(''));
    }

    public function testEquals(): void
    {
        self::assertTrue(SaFoxUtil::equals(null, null));
        self::assertTrue(SaFoxUtil::equals('a', 'a'));
        self::assertFalse(SaFoxUtil::equals('1', 1));
        self::assertFalse(SaFoxUtil::equals('1', null));
        self::assertFalse(SaFoxUtil::equals(null, '1'));
    }

    public function testGetMarking28(): void
    {
        self::assertNotSame(SaFoxUtil::getMarking28(), SaFoxUtil::getMarking28());
    }

    public function testFormatDate(): void
    {
        $date = (new \DateTimeImmutable('@1644328600'))->setTimezone(new \DateTimeZone('Asia/Shanghai'));
        self::assertSame('2022-02-08 21:56:40', SaFoxUtil::formatDate($date));

        $prevTz = date_default_timezone_get();
        date_default_timezone_set('Asia/Shanghai');
        self::assertSame('2022-02-08 21:56:40', SaFoxUtil::formatDate(1644328600));
        date_default_timezone_set($prevTz);
    }

    public function testSearchList(): void
    {
        $dataList = ['token1', 'token2', 'token3', 'token4', 'token5', 'aaa1'];

        // 分页
        $list1 = SaFoxUtil::searchList($dataList, '', '', 1, 2, true);
        self::assertCount(2, $list1);
        self::assertSame('token2', $list1[0]);
        self::assertSame('token3', $list1[1]);

        // 前缀筛选
        $list2 = SaFoxUtil::searchList($dataList, 'token', '', 0, 10, true);
        self::assertCount(5, $list2);

        // 关键字筛选
        $list3 = SaFoxUtil::searchList($dataList, '', '1', 0, 10, true);
        self::assertCount(2, $list3);

        // 综合筛选
        $list4 = SaFoxUtil::searchList($dataList, 'token', '1', 0, 10, true);
        self::assertCount(1, $list4);

        // 关键字为 null 时，效果和 "" 等同
        $list4_2 = SaFoxUtil::searchList($dataList, null, null, 0, 10, true);
        $list4_3 = SaFoxUtil::searchList($dataList, '', '', 0, 10, true);
        self::assertSame($list4_3[0], $list4_2[0]);

        // 不做分页
        $list5 = SaFoxUtil::searchList($dataList, '', '', 0, -1, true);
        self::assertCount(count($dataList), $list5);

        // 反序排列 list6 的第一个元素 == dataList 最后一个元素
        $list6 = SaFoxUtil::searchList($dataList, '', '', 0, -1, false);
        self::assertSame($dataList[count($dataList) - 1], $list6[0]);
    }

    public function testVagueMatch(): void
    {
        // 不模糊
        self::assertTrue(SaFoxUtil::vagueMatch('hello', 'hello'));

        // 正常模糊
        self::assertTrue(SaFoxUtil::vagueMatch('hello*', 'hello'));
        self::assertTrue(SaFoxUtil::vagueMatch('hello*', 'hello world'));
        self::assertTrue(SaFoxUtil::vagueMatch('hello*', 'hello*'));
        self::assertFalse(SaFoxUtil::vagueMatch('hello*', 'he'));

        // 带 -
        self::assertTrue(SaFoxUtil::vagueMatch('user-*', 'user-'));
        self::assertTrue(SaFoxUtil::vagueMatch('user-*', 'user-add'));
        self::assertTrue(SaFoxUtil::vagueMatch('user-*', 'user-*'));
        self::assertFalse(SaFoxUtil::vagueMatch('user-*', 'user'));
        self::assertTrue(SaFoxUtil::vagueMatch('user-*-add-*', 'user-xx-add-1'));
        self::assertFalse(SaFoxUtil::vagueMatch('user-*-add-*', 'user-add-1'));
        self::assertFalse(SaFoxUtil::vagueMatch('user-*', 'usermgt-list'));

        // 带 /
        self::assertTrue(SaFoxUtil::vagueMatch('user/*', 'user/'));
        self::assertTrue(SaFoxUtil::vagueMatch('user/*', 'user/add'));
        self::assertTrue(SaFoxUtil::vagueMatch('user/*', 'user/*'));
        self::assertFalse(SaFoxUtil::vagueMatch('user/*', 'user'));
        self::assertTrue(SaFoxUtil::vagueMatch('user/*/add/*', 'user/xx/add/1'));
        self::assertFalse(SaFoxUtil::vagueMatch('user/*/add/*', 'user/add/1'));
        self::assertFalse(SaFoxUtil::vagueMatch('user/*', 'usermgt/list'));

        // 带 :
        self::assertTrue(SaFoxUtil::vagueMatch('user:*', 'user:'));
        self::assertTrue(SaFoxUtil::vagueMatch('user:*', 'user:add'));
        self::assertTrue(SaFoxUtil::vagueMatch('user:*', 'user:*'));
        self::assertFalse(SaFoxUtil::vagueMatch('user:*', 'user'));
        self::assertTrue(SaFoxUtil::vagueMatch('user:*:add:*', 'user:xx:add:1'));
        self::assertFalse(SaFoxUtil::vagueMatch('user:*:add:*', 'user:add:1'));
        self::assertFalse(SaFoxUtil::vagueMatch('user:*', 'usermgt:list'));

        // 带 .
        self::assertTrue(SaFoxUtil::vagueMatch('user.*', 'user.'));
        self::assertTrue(SaFoxUtil::vagueMatch('user.*', 'user.add'));
        self::assertTrue(SaFoxUtil::vagueMatch('user.*', 'user.*'));
        self::assertFalse(SaFoxUtil::vagueMatch('user.*', 'user'));
        self::assertTrue(SaFoxUtil::vagueMatch('user.*.add.*', 'user.xx.add.1'));
        self::assertFalse(SaFoxUtil::vagueMatch('user.*.add.*', 'user.add.1'));
        self::assertFalse(SaFoxUtil::vagueMatch('user.*', 'usermgt.list'));

        // 极端情况
        self::assertTrue(SaFoxUtil::vagueMatch(null, null));
        self::assertFalse(SaFoxUtil::vagueMatch(null, 'hello'));
        self::assertFalse(SaFoxUtil::vagueMatch('hello*', null));

        // url 匹配
        self::assertTrue(SaFoxUtil::vagueMatch('*', 'http://sa-sso-client1.com:9001/sso/login'));
        self::assertTrue(SaFoxUtil::vagueMatch('http://sa-sso-client1.com:9001/*', 'http://sa-sso-client1.com:9001/sso/login'));
        self::assertTrue(SaFoxUtil::vagueMatch('http://sa-sso-client1.com:9001/*', 'http://sa-sso-client1.com:9001/sso/login?name=1'));
        self::assertTrue(SaFoxUtil::vagueMatch('http://sa-sso-client1.com:9001/*', 'http://sa-sso-client1.com:9001/sso/login?name=1&age=2'));
        self::assertFalse(SaFoxUtil::vagueMatch('http://sa-sso-client1.com:9001/*', 'http://sa-sso-client1.com:9002'));
    }

    public function testIsBasicType(): void
    {
        self::assertTrue(SaFoxUtil::isBasicType(1));
        self::assertTrue(SaFoxUtil::isBasicType(1.5));
        self::assertTrue(SaFoxUtil::isBasicType(true));
        self::assertTrue(SaFoxUtil::isBasicType('abc'));
        self::assertTrue(SaFoxUtil::isBasicType(null));

        self::assertFalse(SaFoxUtil::isBasicType([1, 2]));
        self::assertFalse(SaFoxUtil::isBasicType(new \stdClass()));
    }

    public function testGetValueByType(): void
    {
        // 基础类型，转换
        self::assertSame(1, SaFoxUtil::getValueByType('1', 'int'));
        self::assertSame(1, SaFoxUtil::getValueByType('1', 'long'));
        self::assertSame('1', SaFoxUtil::getValueByType('1', 'string'));
        self::assertSame(1.0, SaFoxUtil::getValueByType('1', 'float'));
        self::assertSame(1.0, SaFoxUtil::getValueByType('1', 'double'));
        self::assertSame(false, SaFoxUtil::getValueByType('1', 'boolean'));
        self::assertSame(true, SaFoxUtil::getValueByType('true', 'boolean'));
        self::assertSame(true, SaFoxUtil::getValueByType('TRUE', 'boolean'));
        self::assertSame(false, SaFoxUtil::getValueByType('false', 'boolean'));
        self::assertSame('1', SaFoxUtil::getValueByType(1, 'string'));

        // 复杂类型，还原
        self::assertSame([], SaFoxUtil::getValueByType([], 'array'));
    }

    public function testJoinParam(): void
    {
        // 参数为空时，返回原 url
        self::assertSame('https://sa-token.cc', SaFoxUtil::joinParam('https://sa-token.cc', null));
        self::assertSame('https://sa-token.cc', SaFoxUtil::joinParam('https://sa-token.cc', ''));
        // url 为空时，视为空字符串
        self::assertSame('?id=1', SaFoxUtil::joinParam(null, 'id=1'));
        self::assertSame('?id=1', SaFoxUtil::joinParam('', 'id=1'));

        // 各种情况的测试
        self::assertSame('https://sa-token.cc?id=1', SaFoxUtil::joinParam('https://sa-token.cc', 'id=1'));
        self::assertSame('https://sa-token.cc?id=1', SaFoxUtil::joinParam('https://sa-token.cc?', 'id=1'));
        self::assertSame('https://sa-token.cc?name=zhang&id=1', SaFoxUtil::joinParam('https://sa-token.cc?name=zhang', 'id=1'));
        self::assertSame('https://sa-token.cc?name=zhang&id=1', SaFoxUtil::joinParam('https://sa-token.cc?name=zhang&', 'id=1'));

        // 重载方法测试
        self::assertSame('https://sa-token.cc?name=zhang&id=1', SaFoxUtil::joinParamKv('https://sa-token.cc?name=zhang&', 'id', 1));
        // url 或 key 为 null 时，不拼接
        self::assertSame(null, SaFoxUtil::joinParamKv(null, 'id', 1));
        self::assertSame('https://sa-token.cc', SaFoxUtil::joinParamKv('https://sa-token.cc', null, 1));
        // value 为 null 时，会拼接出一个 null 字符串
        self::assertSame('https://sa-token.cc?id=null', SaFoxUtil::joinParamKv('https://sa-token.cc', 'id', null));
    }

    public function testJoinSharpParam(): void
    {
        // 参数为空时，返回原 url
        self::assertSame('https://sa-token.cc', SaFoxUtil::joinSharpParam('https://sa-token.cc', null));
        self::assertSame('https://sa-token.cc', SaFoxUtil::joinSharpParam('https://sa-token.cc', ''));
        // url 为空时，视为空字符串
        self::assertSame('#id=1', SaFoxUtil::joinSharpParam(null, 'id=1'));
        self::assertSame('#id=1', SaFoxUtil::joinSharpParam('', 'id=1'));

        // 各种情况的测试
        self::assertSame('https://sa-token.cc#id=1', SaFoxUtil::joinSharpParam('https://sa-token.cc', 'id=1'));
        self::assertSame('https://sa-token.cc#id=1', SaFoxUtil::joinSharpParam('https://sa-token.cc#', 'id=1'));
        self::assertSame('https://sa-token.cc#name=zhang&id=1', SaFoxUtil::joinSharpParam('https://sa-token.cc#name=zhang', 'id=1'));
        self::assertSame('https://sa-token.cc#name=zhang&id=1', SaFoxUtil::joinSharpParam('https://sa-token.cc#name=zhang&', 'id=1'));

        // 重载方法测试
        self::assertSame('https://sa-token.cc#name=zhang&id=1', SaFoxUtil::joinSharpParamKv('https://sa-token.cc#name=zhang&', 'id', 1));
        // url 或 key 为 null 时，不拼接
        self::assertSame(null, SaFoxUtil::joinSharpParamKv(null, 'id', 1));
        self::assertSame('https://sa-token.cc', SaFoxUtil::joinSharpParamKv('https://sa-token.cc', null, 1));
        // value 为 null 时，会拼接出一个 null 字符串
        self::assertSame('https://sa-token.cc#id=null', SaFoxUtil::joinSharpParamKv('https://sa-token.cc', 'id', null));
    }

    public function testSpliceTwoUrl(): void
    {
        // 其中一个为 null 时，直接返回另一个
        self::assertSame('https://sa-sso-server.com/sso/auth', SaFoxUtil::spliceTwoUrl('https://sa-sso-server.com/sso/auth', null));
        self::assertSame('https://sa-sso-server.com/sso/auth', SaFoxUtil::spliceTwoUrl(null, 'https://sa-sso-server.com/sso/auth'));

        // 正常情况，拼接
        self::assertSame('https://sa-sso-server.com/sso/auth', SaFoxUtil::spliceTwoUrl('https://sa-sso-server.com', '/sso/auth'));

        // url2 以 http 开头时，直接返回 url2
        self::assertSame('https://sa-sso-server.com/sso/auth2', SaFoxUtil::spliceTwoUrl('https://sa-sso-server2.com', 'https://sa-sso-server.com/sso/auth2'));
    }

    public function testArrayJoin(): void
    {
        self::assertSame('a,b,c', SaFoxUtil::arrayJoin(['a', 'b', 'c']));
        self::assertSame('', SaFoxUtil::arrayJoin([]));
        self::assertSame('', SaFoxUtil::arrayJoin(null));
    }

    public function testIsUrl(): void
    {
        self::assertTrue(SaFoxUtil::isUrl('https://sa-token.cc'));
        self::assertTrue(SaFoxUtil::isUrl('https://www.baidu.com/'));

        self::assertFalse(SaFoxUtil::isUrl(null));
        self::assertFalse(SaFoxUtil::isUrl(''));
        self::assertFalse(SaFoxUtil::isUrl('htt://www.baidu.com/'));
        self::assertFalse(SaFoxUtil::isUrl('https:www.baidu.com/'));
        self::assertFalse(SaFoxUtil::isUrl('httpswwwbaiducom/'));
        self::assertFalse(SaFoxUtil::isUrl('https://www.baidu.com/,'));
    }

    public function testEncodeUrl(): void
    {
        self::assertSame('https%3A%2F%2Fsa-token.cc', SaFoxUtil::encodeUrl('https://sa-token.cc'));
        self::assertSame('https://sa-token.cc', SaFoxUtil::decoderUrl('https%3A%2F%2Fsa-token.cc'));
    }

    public function testConvertStringToList(): void
    {
        $list = SaFoxUtil::convertStringToList('a,b,,c');
        self::assertCount(3, $list);
        self::assertSame('a', $list[0]);
        self::assertSame('b', $list[1]);
        self::assertSame('c', $list[2]);

        self::assertCount(1, SaFoxUtil::convertStringToList('a,'));
        self::assertCount(0, SaFoxUtil::convertStringToList(','));
        self::assertCount(0, SaFoxUtil::convertStringToList(''));
        self::assertCount(0, SaFoxUtil::convertStringToList(null));
    }

    public function testConvertListToString(): void
    {
        self::assertSame('a,b,c', SaFoxUtil::convertListToString(['a', 'b', 'c']));
        self::assertSame('', SaFoxUtil::convertListToString([]));
        self::assertSame('', SaFoxUtil::convertListToString(null));
    }

    public function testConvertStringToArray(): void
    {
        $array = SaFoxUtil::convertStringToArray('a,b,c');
        self::assertCount(3, $array);
        self::assertSame('a', $array[0]);
        self::assertSame('b', $array[1]);
        self::assertSame('c', $array[2]);

        self::assertCount(1, SaFoxUtil::convertStringToArray('a,'));
        self::assertCount(0, SaFoxUtil::convertStringToArray(','));
        self::assertCount(0, SaFoxUtil::convertStringToArray(''));
        self::assertCount(0, SaFoxUtil::convertStringToArray(null));
    }

    public function testHasNonPrintableASCII(): void
    {
        self::assertFalse(SaFoxUtil::hasNonPrintableASCII('Hello World!'));
        self::assertTrue(SaFoxUtil::hasNonPrintableASCII("Hello\x07World"));
        self::assertTrue(SaFoxUtil::hasNonPrintableASCII("Hello\tWorld"));
        self::assertTrue(SaFoxUtil::hasNonPrintableASCII("Hello\nWorld"));
    }
}
