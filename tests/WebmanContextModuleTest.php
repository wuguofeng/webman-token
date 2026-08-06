<?php

namespace SaToken\Tests;

use PHPUnit\Framework\TestCase;
use SaToken\Webman\Model\SaRequestForWebman;
use SaToken\Webman\Model\SaResponseForWebman;
use SaToken\Webman\Model\SaStorageForWebman;
use SaToken\Webman\SaTokenContextForWebman;
use Webman\Http\Request;
use Webman\Http\Response;

/**
 * webman 上下文集成测试（基于真实 Webman\Http\Request / Response / support\Context）
 */
class WebmanContextModuleTest extends TestCase
{
    protected function setUp(): void
    {
        \support\Context::reset();
    }

    protected function buildRequest(string $buffer): Request
    {
        return new Request($buffer);
    }

    public function testGetParams(): void
    {
        $req = $this->buildRequest(
            "GET /user/info?a=1&b=hello HTTP/1.1\r\n"
            . "Host: localhost\r\n"
            . "Connection: keep-alive\r\n\r\n"
        );
        $saReq = new SaRequestForWebman($req);

        self::assertSame('1', $saReq->getParam('a'));
        self::assertSame('hello', $saReq->getParam('b'));
        self::assertSame('', $saReq->getParamOrDefault('c', ''));
        self::assertSame('x', $saReq->getParamOrDefault('c', 'x'));
        self::assertTrue($saReq->isParam('a', '1'));
        self::assertTrue($saReq->hasParam('a'));
        self::assertFalse($saReq->hasParam('c'));
        self::assertSame('1', $saReq->getParamNotNull('a'));
        self::assertSame(['a', 'b'], $saReq->getParamNames());
        self::assertSame(['a' => '1', 'b' => 'hello'], $saReq->getParamMap());
    }

    public function testPostParams(): void
    {
        $req = $this->buildRequest(
            "POST /login HTTP/1.1\r\n"
            . "Host: localhost\r\n"
            . "Content-Type: application/x-www-form-urlencoded\r\n"
            . "Content-Length: 13\r\n"
            . "Connection: keep-alive\r\n\r\n"
            . "name=alice&pwd=123"
        );
        $saReq = new SaRequestForWebman($req);

        self::assertSame('alice', $saReq->getParam('name'));
        self::assertSame('123', $saReq->getParam('pwd'));
        self::assertSame('POST', $saReq->getMethod());
    }

    public function testJsonBody(): void
    {
        $body = json_encode(['name' => 'bob', 'age' => 20], JSON_UNESCAPED_UNICODE);
        $req = $this->buildRequest(
            "POST /user/save HTTP/1.1\r\n"
            . "Host: localhost\r\n"
            . "Content-Type: application/json\r\n"
            . "Content-Length: " . strlen($body) . "\r\n"
            . "Connection: keep-alive\r\n\r\n"
            . $body
        );
        $saReq = new SaRequestForWebman($req);

        self::assertSame('bob', $saReq->getParam('name'));
        self::assertSame('20', $saReq->getParam('age'));
    }

    public function testHeadersAndCookies(): void
    {
        $req = $this->buildRequest(
            "GET /x HTTP/1.1\r\n"
            . "Host: localhost\r\n"
            . "Authorization: Bearer tok-123\r\n"
            . "X-Requested-With: XMLHttpRequest\r\n"
            . "Cookie: satoken=abc123; theme=dark\r\n"
            . "Connection: keep-alive\r\n\r\n"
        );
        $saReq = new SaRequestForWebman($req);

        // 请求头大小写不敏感
        self::assertSame('Bearer tok-123', $saReq->getHeader('Authorization'));
        self::assertSame('Bearer tok-123', $saReq->getHeader('authorization'));
        self::assertSame('', $saReq->getHeaderOrDefault('X-Missing', ''));
        self::assertSame('fallback', $saReq->getHeaderOrDefault('X-Missing', 'fallback'));

        self::assertSame('abc123', $saReq->getCookieValue('satoken'));
        self::assertSame('dark', $saReq->getCookieLastValue('theme'));
        self::assertTrue($saReq->isAjax());
    }

    public function testPathMethodHostUrl(): void
    {
        $req = $this->buildRequest(
            "GET /user/info?page=2 HTTP/1.1\r\n"
            . "Host: example.com:8080\r\n"
            . "Connection: keep-alive\r\n\r\n"
        );
        $saReq = new SaRequestForWebman($req);

        self::assertSame('/user/info', $saReq->getRequestPath());
        self::assertTrue($saReq->isPath('/user/info'));
        self::assertSame('GET', $saReq->getMethod());
        self::assertTrue($saReq->isMethod('get'));
        self::assertSame('example.com:8080', $saReq->getHost());
        self::assertSame('//example.com:8080/user/info?page=2', $saReq->getUrl());
    }

    // ------------------- SaResponseForWebman -------------------

    public function testResponseAccumulateAndFinish(): void
    {
        $saRes = new SaResponseForWebman();
        $saRes->addCookie('satoken', 'tok-999', '/', 'example.com', 3600);
        $saRes->setHeader('X-Custom', 'v1');
        $saRes->setStatus(201);

        $response = new Response();
        $final = $saRes->finish($response);

        self::assertSame(201, $final->getStatusCode());
        self::assertSame('v1', $final->getHeader('X-Custom'));
        $headers = $final->getHeaders();
        self::assertStringContainsString('tok-999', implode(' ', $headers['Set-Cookie'] ?? []));
    }

    public function testResponseDeleteCookie(): void
    {
        $saRes = new SaResponseForWebman();
        $saRes->deleteCookie('satoken', '/', 'example.com');
        $final = $saRes->finish(new Response());
        $headers = $final->getHeaders();
        $cookie = implode(' ', $headers['Set-Cookie'] ?? []);
        self::assertStringContainsString('satoken=', $cookie);
        self::assertStringContainsString('Max-Age=0', $cookie);
    }

    public function testResponseRedirect(): void
    {
        $saRes = new SaResponseForWebman();
        $saRes->redirect('https://example.com/login');
        $final = $saRes->finish(new Response());
        self::assertSame(302, $final->getStatusCode());
        self::assertSame('https://example.com/login', $final->getHeader('Location'));
    }

    // ------------------- SaStorageForWebman + SaTokenContextForWebman -------------------

    public function testStorage(): void
    {
        $storage = new SaStorageForWebman();
        $storage->set('name', '张三');
        self::assertTrue($storage->has('name'));
        self::assertSame('张三', $storage->get('name'));

        $storage->setByNull('other', 'v1');
        $storage->setByNull('other', 'v2');
        self::assertSame('v1', $storage->get('other'));

        $storage->delete('name');
        self::assertFalse($storage->has('name'));
    }

    public function testContext(): void
    {
        $req = new SaRequestForWebman($this->buildRequest(
            "GET /ctx HTTP/1.1\r\nHost: localhost\r\nConnection: keep-alive\r\n\r\n"
        ));
        $res = new SaResponseForWebman();
        $stg = new SaStorageForWebman();

        $context = new SaTokenContextForWebman();
        $context->setContext($req, $res, $stg);

        self::assertTrue($context->isValid());
        self::assertSame($req, $context->getRequest());
        self::assertSame($res, $context->getResponse());
        self::assertSame($stg, $context->getStorage());

        $context->clearContext();
        self::assertFalse($context->isValid());
    }

    public function testContextInvalidWhenNotSet(): void
    {
        $context = new SaTokenContextForWebman();
        self::assertFalse($context->isValid());
        $this->expectException(\SaToken\Exception\SaTokenContextException::class);
        $context->getRequest();
    }
}
