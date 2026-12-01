<?php

namespace SimpleHtmlDom\Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;

/**
 * Base test case.
 *
 * Every PHP diagnostic (deprecation, notice, warning) raised while a test
 * runs is turned into an exception, so a test fails if the library emits
 * anything at all. This is the main guard against new PHP versions
 * deprecating something the library relies on.
 */
abstract class TestCase extends BaseTestCase
{
    /** @var callable|null */
    private $previousHandler;

    /** @var int */
    private $previousLevel;

    /** @var array Diagnostics which the current test explicitly expects */
    private $expectedDiagnostics = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousLevel = error_reporting(E_ALL);
        $this->expectedDiagnostics = [];
        $this->previousHandler = set_error_handler(function ($no, $str, $file, $line) {
            foreach ($this->expectedDiagnostics as $pattern) {
                if (preg_match($pattern, $str)) {
                    return true;
                }
            }
            throw new \ErrorException($str, 0, $no, $file, $line);
        });
    }

    protected function tearDown(): void
    {
        restore_error_handler();
        error_reporting($this->previousLevel);

        parent::tearDown();
    }

    /**
     * Tolerate a PHP diagnostic (matched by regex) for the current test only.
     */
    protected function allowDiagnostic(string $pattern): void
    {
        $this->expectedDiagnostics[] = $pattern;
    }

    protected function dom(string $html)
    {
        $dom = \SimpleHtmlDom\str_get_html($html);
        $this->assertNotFalse($dom, 'str_get_html() returned false');

        return $dom;
    }
}
