<?php
/**
 * اختبارات لفئة Response (Extended)
 *
 * تشغيل: php zfast test Unit/ResponseExtendedTest
 */

use ZFast\System\Http\Response;

class ResponseExtendedTest extends ZFast\System\Console\TestCase
{
    public function testJson(): void
    {
        $response = Response::json(['name' => 'Ali', 'age' => 30]);

        $this->assertEquals(200, $response->getStatus());
        $this->assertTrue(str_contains($response->getContent(), '"name":"Ali"'));
        $this->assertTrue(str_contains($response->getContent(), '"age":30'));
    }

    public function testHtml(): void
    {
        $response = Response::html('<h1>Hello</h1>');

        $this->assertEquals(200, $response->getStatus());
        $this->assertEquals('<h1>Hello</h1>', $response->getContent());
    }

    public function testText(): void
    {
        $response = Response::text('Plain text');

        $this->assertEquals('Plain text', $response->getContent());
    }

    public function testRedirect(): void
    {
        $response = Response::redirect('/login');

        $this->assertEquals(302, $response->getStatus());
    }

    public function testRedirectPermanent(): void
    {
        $response = Response::redirectPermanent('/new-page');

        $this->assertEquals(301, $response->getStatus());
    }

    public function testNotFound(): void
    {
        $response = Response::notFound('Page not found');

        $this->assertEquals(404, $response->getStatus());
        $this->assertEquals('Page not found', $response->getContent());
    }

    public function testNoContent(): void
    {
        $response = Response::noContent();

        $this->assertEquals(204, $response->getStatus());
        $this->assertEquals('', $response->getContent());
    }

    public function testEmpty(): void
    {
        $response = Response::empty();

        $this->assertEquals(204, $response->getStatus());
    }

    public function testMethodNotAllowed(): void
    {
        $response = Response::methodNotAllowed(['GET', 'POST']);

        $this->assertEquals(405, $response->getStatus());
    }

    public function testWithHeader(): void
    {
        $response = Response::html('test')->withHeader('X-Custom', 'value');

        $headers = $response->getHeaders();
        $this->assertEquals('value', $headers['X-Custom'] ?? null);
    }

    public function testWithHeaders(): void
    {
        $response = Response::html('test')->withHeaders([
            'X-Header-1' => 'value1',
            'X-Header-2' => 'value2',
        ]);

        $headers = $response->getHeaders();
        $this->assertEquals('value1', $headers['X-Header-1'] ?? null);
        $this->assertEquals('value2', $headers['X-Header-2'] ?? null);
    }

    public function testWithStatus(): void
    {
        $response = Response::html('test')->withStatus(418);

        $this->assertEquals(418, $response->getStatus());
    }

    public function testSetContent(): void
    {
        $response = Response::html('original');
        $response->setContent('updated');

        $this->assertEquals('updated', $response->getContent());
    }

    public function testStatusText(): void
    {
        $this->assertEquals('OK', Response::statusText(200));
        $this->assertEquals('Not Found', Response::statusText(404));
        $this->assertEquals('Internal Server Error', Response::statusText(500));
        $this->assertEquals('Unknown', Response::statusText(999));
    }

    public function testXml(): void
    {
        $response = Response::xml('<?xml version="1.0"?><root><item>test</item></root>');

        $this->assertEquals(200, $response->getStatus());
        $this->assertTrue(str_contains($response->getContent(), '<root>'));
    }

    public function testCsv(): void
    {
        $data = [
            ['name' => 'Ali', 'age' => 30],
            ['name' => 'Sara', 'age' => 25],
        ];

        $response = Response::csv($data, 'users.csv');

        $this->assertEquals(200, $response->getStatus());
        $content = $response->getContent();
        $this->assertTrue(str_contains($content, 'Ali'));
        $this->assertTrue(str_contains($content, 'Sara'));
        $this->assertTrue(str_contains($content, '30'));
    }

    public function testCookie(): void
    {
        $response = Response::html('test')->withCookie(
            'session_id',
            'abc123',
            60,
            '/',
            '',
            false,
            true,
            'Lax'
        );

        $headers = $response->getHeaders();
        $this->assertTrue(isset($headers['Set-Cookie']));
        $this->assertTrue(str_contains($headers['Set-Cookie'], 'session_id=abc123'));
        $this->assertTrue(str_contains($headers['Set-Cookie'], 'HttpOnly'));
        $this->assertTrue(str_contains($headers['Set-Cookie'], 'SameSite=Lax'));
    }

    public function testChainable(): void
    {
        $response = Response::html('test')
            ->withStatus(201)
            ->withHeader('X-Custom', 'value')
            ->withHeaders(['X-Another' => 'value2']);

        $this->assertEquals(201, $response->getStatus());
        $headers = $response->getHeaders();
        $this->assertEquals('value', $headers['X-Custom'] ?? null);
        $this->assertEquals('value2', $headers['X-Another'] ?? null);
    }

    public function testIsSent(): void
    {
        $response = Response::html('test');
        $this->assertFalse($response->isSent());
        // لا يمكننا استدعاء send() في الاختبار لأنها تُخرج محتوى فعلياً
    }

    public function testJsonWithUnicode(): void
    {
        $response = Response::json(['name' => 'أحمد محمد']);

        $content = $response->getContent();
        // JSON_UNESCAPED_UNICODE يجب أن يُبقي الأحرف العربية
        $this->assertTrue(str_contains($content, 'أحمد محمد'));
    }

    public function testJsonWithStatus(): void
    {
        $response = Response::json(['error' => 'Not found'], 404);

        $this->assertEquals(404, $response->getStatus());
    }

    public function testJsonWithError(): void
    {
        // عند فشل json_encode (بيانات غير قابلة للترميز)
        $response = Response::json(fopen('php://memory', 'r'));

        $this->assertEquals(500, $response->getStatus());
    }
}
