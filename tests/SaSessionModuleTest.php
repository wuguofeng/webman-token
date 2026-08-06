<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use SaToken\Context\Mock\SaTokenContextMockUtil;
use SaToken\Dao\SaTokenDaoDefaultImpl;
use SaToken\Same\SaSameTemplate;
use SaToken\SaManager;
use SaToken\Session\SaSessionCustomUtil;
use SaToken\Temp\SaTempTemplate;
use SaToken\Totp\SaTotpTemplate;

/**
 * 会话、Same-Token、临时 Token、TOTP 等模块测试
 */
class SaSessionModuleTest extends TestCase
{
    protected function setUp(): void
    {
        SaManager::setSaTokenDao(new SaTokenDaoDefaultImpl());
        SaTokenContextMockUtil::init();
    }

    public function testSameToken(): void
    {
        $st = new SaSameTemplate();
        $token = $st->getToken();
        self::assertSame(64, strlen($token));
        self::assertTrue($st->isValid($token));
        $st->refreshToken();
        self::assertSame($token, $st->getPastTokenNh());
    }

    public function testSameTokenCheck(): void
    {
        $st = new SaSameTemplate();
        $token = $st->getToken();
        $st->checkToken($token);
        $this->expectException(\SaToken\Exception\SameTokenInvalidException::class);
        $st->checkToken('invalid-token');
    }

    public function testCustomSession(): void
    {
        $session = SaSessionCustomUtil::getSessionById('custom-1');
        self::assertNotNull($session);
        $session->set('name', '张三');
        $loaded = SaSessionCustomUtil::getSessionById('custom-1');
        self::assertSame('张三', $loaded->get('name'));
        SaSessionCustomUtil::deleteSessionById('custom-1');
        self::assertFalse(SaSessionCustomUtil::isExists('custom-1'));
    }

    public function testTotp(): void
    {
        $totp = new SaTotpTemplate();
        $secret = $totp->generateSecretKey();
        $code = $totp->generateTOTP($secret);
        self::assertTrue($totp->validateTOTP($secret, $code, 1));
        self::assertFalse($totp->validateTOTP($secret, '000000', 1));
    }

    public function testTempToken(): void
    {
        $temp = new SaTempTemplate();
        $token = $temp->createTokenWithIndex('payload-1', 60, true);
        self::assertSame('payload-1', $temp->parseToken($token));
        self::assertContains($token, $temp->getTempTokenList('payload-1'));
        $temp->deleteToken($token);
        self::assertNull($temp->parseToken($token));
    }

    public function testMockContext(): void
    {
        self::assertTrue(SaManager::getSaTokenContext()->isValid());
        $request = SaManager::getSaTokenContext()->getRequest();
        self::assertInstanceOf(\SaToken\Context\Model\SaRequest::class, $request);
        $request->setRequestPath('/user/info');
        self::assertSame('/user/info', SaManager::getSaTokenContext()->getRequest()->getRequestPath());
    }

    public function testSaResult(): void
    {
        $result = \SaToken\Util\SaResult::ok('成功')->set('extra', 'value');
        self::assertSame(200, $result->getCode());
        self::assertSame('成功', $result->getMsg());
        $arr = json_decode((string)$result, true);
        self::assertSame('value', $arr['extra']);
    }
}
