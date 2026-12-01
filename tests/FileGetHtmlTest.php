<?php

namespace SimpleHtmlDom\Tests;

use function SimpleHtmlDom\file_get_html;

/**
 * file_get_html() against a real HTTP server (PHP's built-in server).
 *
 * The response header handling is version specific
 * ($http_response_header vs http_get_last_response_headers()), so this
 * must run on every supported PHP version.
 *
 * A context with a "header" option is deliberately not used: file_get_html()
 * then always goes through compress.zlib://, which is a separate, existing issue.
 */
class FileGetHtmlTest extends TestCase
{
    /** @var resource|null */
    private static $server;

    /** @var string */
    private static $base = '';

    public static function setUpBeforeClass(): void
    {
        $sock = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if (!$sock) {
            self::markTestSkipped('Cannot allocate a port: ' . $errstr);
        }
        $port = (int) substr(strrchr(stream_socket_get_name($sock, false), ':'), 1);
        fclose($sock);

        $cmd = [PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/fixtures/router.php'];
        self::$server = proc_open($cmd, [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        self::$base = 'http://127.0.0.1:' . $port;

        for ($i = 0; $i < 50; $i++) {
            $c = @fsockopen('127.0.0.1', $port, $e, $s, 0.2);
            if ($c) {
                fclose($c);

                return;
            }
            usleep(100000);
        }

        self::markTestSkipped('Built-in web server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    public function testSuccessfulResponse(): void
    {
        $dom = file_get_html(self::$base . '/ok');

        $this->assertNotFalse($dom);
        $this->assertSame('hello', $dom->find('#v', 0)->plaintext);
    }

    public function testRedirectIsFollowed(): void
    {
        $dom = file_get_html(self::$base . '/redirect');

        $this->assertNotFalse($dom);
        $this->assertSame('hello', $dom->find('#v', 0)->plaintext);
    }

    /**
     * PHP follows redirects itself by default. Disable that so the library's
     * own redirect handling is what is being tested.
     */
    private function noFollowContext()
    {
        return stream_context_create(['http' => ['follow_location' => 0]]);
    }

    public function testRelativeRedirectIsFollowed(): void
    {
        foreach ([null, $this->noFollowContext()] as $context) {
            $dom = file_get_html(self::$base . '/redirect-relative', false, $context);

            $this->assertNotFalse($dom);
            $this->assertSame('hello', $dom->find('#v', 0)->plaintext);
        }
    }

    public function testRelativeRedirectToSiblingPathIsFollowed(): void
    {
        $dom = file_get_html(self::$base . '/dir/redirect', false, $this->noFollowContext());

        $this->assertNotFalse($dom);
        $this->assertSame('hello', $dom->find('#v', 0)->plaintext);
    }

    public function testRedirectLoopReturnsFalse(): void
    {
        $this->assertFalse(file_get_html(self::$base . '/loop', false, $this->noFollowContext()));
    }

    public function testRedirectLoopWithDefaultContextReturnsFalse(): void
    {
        // PHP gives up following the loop itself, with a warning
        $this->allowDiagnostic('/redirect|HTTP request failed/i');

        $this->assertFalse(file_get_html(self::$base . '/loop'));
    }

    public function testResolveRedirectUrl(): void
    {
        $base = 'http://example.com:8080/a/b/page?x=1';
        $cases = [
            'http://other.com/z' => 'http://other.com/z',
            '//other.com/z' => 'http://other.com/z',
            '/z' => 'http://example.com:8080/z',
            'z' => 'http://example.com:8080/a/b/z',
            '?y=2' => 'http://example.com:8080/a/b/page?y=2',
            '' => $base,
        ];

        foreach ($cases as $location => $expected) {
            $this->assertSame($expected, \SimpleHtmlDom\resolve_redirect_url($base, (string) $location), 'Location: ' . $location);
        }
    }

    public function testNotFoundReturnsFalse(): void
    {
        $this->allowDiagnostic('/HTTP request failed/i');

        $this->assertFalse(file_get_html(self::$base . '/missing'));
    }

    public function testErrorStatusWithBodyReturnsFalse(): void
    {
        // With ignore_errors the body of a 404 is returned by PHP, so the
        // HTTP status in the response headers is the only thing that rejects it
        $context = stream_context_create(['http' => ['ignore_errors' => true]]);

        $this->assertFalse(file_get_html(self::$base . '/missing', false, $context));
    }

    public function testServerErrorReturnsFalse(): void
    {
        $this->allowDiagnostic('/HTTP request failed/i');

        $this->assertFalse(file_get_html(self::$base . '/error'));
    }

    public function testEmptyResponseReturnsFalse(): void
    {
        $this->assertFalse(file_get_html(self::$base . '/empty'));
    }

    public function testStreamContext(): void
    {
        $context = stream_context_create(['http' => ['timeout' => 5, 'user_agent' => 'simplehtmldom-tests']]);
        $dom = file_get_html(self::$base . '/ok', false, $context);

        $this->assertNotFalse($dom);
        $this->assertSame('hello', $dom->find('#v', 0)->plaintext);
    }

    public function testLocalFile(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'shd');
        file_put_contents($file, '<p>local</p>');

        try {
            $dom = file_get_html($file);
            $this->assertNotFalse($dom);
            $this->assertSame('local', $dom->find('p', 0)->plaintext);
        } finally {
            unlink($file);
        }
    }

    public function testGzipResponseIsDecoded(): void
    {
        $context = stream_context_create(['http' => ['header' => "Accept-Encoding: gzip\r\n"]]);
        $dom = file_get_html(self::$base . '/gzip', false, $context);

        $this->assertNotFalse($dom);
        $this->assertSame('hello', $dom->find('#v', 0)->plaintext);
    }

    public function testNonGzipHeaderDoesNotUseGzipWrapper(): void
    {
        $context = stream_context_create(['http' => ['header' => "Accept: text/html\r\n"]]);
        $dom = file_get_html(self::$base . '/ok', false, $context);

        $this->assertNotFalse($dom);
        $this->assertSame('hello', $dom->find('#v', 0)->plaintext);
    }

    public function testHeaderGivenAsArray(): void
    {
        $context = stream_context_create(['http' => ['header' => ['Accept: text/html', 'Accept-Encoding: gzip']]]);
        $dom = file_get_html(self::$base . '/gzip', false, $context);

        $this->assertNotFalse($dom);
        $this->assertSame('hello', $dom->find('#v', 0)->plaintext);
    }

    public function testMaxLenLimitsTheContentRead(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'shd');
        file_put_contents($file, '<b>one</b><i>two</i>');

        try {
            $dom = file_get_html($file, false, null, 0, 10);
            $this->assertCount(1, $dom->find('b'));
            $this->assertCount(0, $dom->find('i'));

            $dom = file_get_html($file);
            $this->assertCount(1, $dom->find('i'));
        } finally {
            unlink($file);
        }
    }

    public function testMaxLenWithOffset(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'shd');
        file_put_contents($file, '<b>one</b><i>two</i><u>three</u>');

        try {
            $dom = file_get_html($file, false, null, 10, 10);
            $this->assertCount(1, $dom->find('i'));
            $this->assertCount(0, $dom->find('b'));
            $this->assertCount(0, $dom->find('u'));
        } finally {
            unlink($file);
        }
    }

    public function testLoadFileIgnoresPendingUnrelatedError(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'shd');
        file_put_contents($file, '<p>file</p>');

        try {
            // Leave an unrelated error pending, as would be the case in a real application
            set_error_handler(null);
            @file_get_contents('/nonexistent/file');
            restore_error_handler();
            $this->assertNotNull(error_get_last());

            $dom = new \SimpleHtmlDom\simple_html_dom($file);
            $this->assertSame('file', $dom->find('p', 0)->plaintext);
        } finally {
            unlink($file);
        }
    }

    public function testLoadFileMissingFileReturnsFalse(): void
    {
        $this->allowDiagnostic('/failed to open stream/i');

        $dom = new \SimpleHtmlDom\simple_html_dom();

        $this->assertFalse($dom->load_file('/nonexistent/file'));
    }

    public function testLoadFileMethods(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'shd');
        file_put_contents($file, '<p>file</p>');

        try {
            $dom = new \SimpleHtmlDom\simple_html_dom($file);
            $this->assertSame('file', $dom->find('p', 0)->plaintext);
        } finally {
            unlink($file);
        }
    }
}
