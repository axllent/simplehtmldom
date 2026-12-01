<?php

namespace SimpleHtmlDom\Tests;

/**
 * Loading the library must not emit anything, on any PHP version.
 *
 * Some deprecations (such as $http_response_header in PHP 8.5) are raised
 * at compile time, before any test code runs. They can only be caught by
 * loading the library in a clean process with every error enabled.
 */
class LoadTest extends TestCase
{
    public function testLibraryLoadsWithoutDiagnostics(): void
    {
        $root = dirname(__DIR__);
        $code = 'require ' . var_export($root . '/src/simple_html_dom.php', true) . ';'
            . 'echo "loaded";';

        $output = $this->runPhp($code);

        $this->assertSame('loaded', $output, 'Loading the library produced diagnostics');
    }

    public function testLibraryParsesWithoutDiagnosticsAtMaximumStrictness(): void
    {
        $root = dirname(__DIR__);
        $code = 'require ' . var_export($root . '/src/simple_html_dom.php', true) . ';'
            . '$d = SimpleHtmlDom\str_get_html("<div class=\"a\"><p>Hi</p></div>");'
            . 'echo $d->find("p", 0)->plaintext;';

        $this->assertSame('Hi', $this->runPhp($code));
    }

    private function runPhp(string $code): string
    {
        // Same ini as the parent (so extensions are available), but with
        // every diagnostic enabled and displayed.
        $cmd = escapeshellarg(PHP_BINARY)
            . ' -d error_reporting=-1 -d display_errors=1 -d display_startup_errors=1'
            . ' -r ' . escapeshellarg($code) . ' 2>&1';

        return trim((string) shell_exec($cmd));
    }
}
