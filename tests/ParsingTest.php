<?php

namespace SimpleHtmlDom\Tests;

class ParsingTest extends TestCase
{
    public function testBasicDocument(): void
    {
        $dom = $this->dom('<html><body><h1 id="t">Title</h1><p class="a b">Text</p></body></html>');

        $this->assertSame('Title', $dom->find('h1', 0)->plaintext);
        $this->assertSame('Text', $dom->find('p', 0)->innertext);
        $this->assertSame('t', $dom->find('h1', 0)->id);
        $this->assertSame('a b', $dom->find('p', 0)->class);
    }

    public function testRoundTripIsIdentical(): void
    {
        $html = '<div id="x"><p class="a">One</p><p>Two <b>bold</b></p></div>';

        $this->assertSame($html, (string) $this->dom($html));
    }

    public function testUnclosedTagsAreClosed(): void
    {
        $dom = $this->dom('<div><p>One<p>Two</div>');

        $this->assertCount(2, $dom->find('p'));
    }

    public function testSelfClosingTags(): void
    {
        $dom = $this->dom('<p>a<br>b<img src="x.png"><input name="n"></p>');

        $this->assertCount(1, $dom->find('br'));
        $this->assertSame('x.png', $dom->find('img', 0)->src);
        $this->assertSame('n', $dom->find('input', 0)->name);
    }

    public function testAttributeQuoting(): void
    {
        $dom = $this->dom('<a href="d.html" title=\'s\' data-x=bare disabled>l</a>');
        $a = $dom->find('a', 0);

        $this->assertSame('d.html', $a->href);
        $this->assertSame('s', $a->title);
        $this->assertSame('bare', $a->{'data-x'});
        $this->assertTrue($a->disabled);
    }

    public function testScriptAndStyleContentsAreNotParsed(): void
    {
        $dom = $this->dom('<script>var a = "<p>no</p>";</script><style>p > a {}</style><p>yes</p>');

        $this->assertCount(1, $dom->find('p'));
        $this->assertSame('var a = "<p>no</p>";', $dom->find('script', 0)->innertext);
    }

    public function testComments(): void
    {
        $dom = $this->dom('<div><!-- a comment --><p>x</p></div>');

        $this->assertCount(1, $dom->find('comment'));
        $this->assertSame('<!-- a comment -->', $dom->find('comment', 0)->outertext);
    }

    public function testCdataIsPreserved(): void
    {
        $html = '<div><![CDATA[ some <data> ]]></div>';

        $this->assertSame($html, (string) $this->dom($html));
    }

    public function testDoctypeIsPreserved(): void
    {
        $html = '<!DOCTYPE html><html><body>x</body></html>';

        $this->assertSame($html, (string) $this->dom($html));
    }

    public function testUppercaseTagsAreLowercasedByDefault(): void
    {
        $dom = $this->dom('<DIV CLASS="A"><P>x</P></DIV>');

        $this->assertCount(1, $dom->find('div p'));
    }

    public function testPreserveCase(): void
    {
        $dom = \SimpleHtmlDom\str_get_html('<DIV CLASS="A">x</DIV>', false);

        $this->assertSame('<DIV CLASS="A">x</DIV>', (string) $dom);
    }

    public function testBrAndSpanTextDefaults(): void
    {
        $dom = $this->dom('<p>a<br>b</p><span>c</span><span>d</span>');

        $this->assertStringContainsString("a\r\nb", $dom->plaintext);
    }

    public function testMalformedInputDoesNotEmitDiagnostics(): void
    {
        $inputs = [
            '<',
            '<>',
            '</>',
            '<div',
            '<div class=',
            '<div class="unterminated>text</div>',
            '<a href=">x</a>',
            '<p></p></p></div>',
            '<!--',
            '<!-- unterminated',
            '<![CDATA[',
            '<script>',
            '<style>',
            '<<<<>>>>',
            "<div\0>nul</div>",
            "\xff\xfe<p>bad utf8 \xc3\x28</p>",
            '<table><tr><td>1<td>2<tr><td>3</table>',
            '<ul><li>a<li>b</ul>',
            '<select><option>a<option>b</select>',
            str_repeat('<div>', 200) . str_repeat('</div>', 200),
            '<p ' . str_repeat('a="b" ', 500) . '>x</p>',
        ];

        foreach ($inputs as $html) {
            $dom = \SimpleHtmlDom\str_get_html($html);
            if ($dom !== false) {
                // exercise the common read paths
                $dom->plaintext;
                (string) $dom;
                $dom->find('*');
                $dom->clear();
            }
        }

        $this->assertTrue(true);
    }

    public function testEmptyInputReturnsFalse(): void
    {
        $this->assertFalse(\SimpleHtmlDom\str_get_html(''));
    }

    public function testOversizedInputReturnsFalse(): void
    {
        $this->assertFalse(\SimpleHtmlDom\str_get_html(str_repeat('a', 600000 + 1)));
    }

    public function testUtf8Content(): void
    {
        $dom = $this->dom('<p>Zürich – 日本語 – 😀</p>');

        $this->assertSame('Zürich – 日本語 – 😀', $dom->find('p', 0)->plaintext);
    }

    public function testCharsetConversion(): void
    {
        $dom = \SimpleHtmlDom\str_get_html(
            '<html><head><meta http-equiv="Content-Type" content="text/html; charset=ISO-8859-1"></head><body><p>caf' . "\xe9" . '</p></body></html>'
        );

        $this->assertSame('café', $dom->find('p', 0)->plaintext);
    }

    public function testCallback(): void
    {
        $dom = $this->dom('<p>x</p>');
        $dom->set_callback(function ($element) {
            if ($element->tag === 'p') {
                $element->innertext = 'changed';
            }
        });

        $this->assertSame('<p>changed</p>', (string) $dom);

        $dom->remove_callback();
    }

    public function testDumpDoesNotEmitDiagnostics(): void
    {
        $dom = $this->dom('<div id="a"><p class="b">x</p><!-- c --></div>');

        ob_start();
        try {
            $dom->dump();
            \SimpleHtmlDom\dump_html_tree($dom->root);
            $dom->find('p', 0)->dump_node();
        } finally {
            ob_end_clean();
        }

        $this->assertTrue(true);
    }

    public function testClearAndReuse(): void
    {
        $dom = $this->dom('<p>x</p>');
        $dom->clear();
        unset($dom);

        $this->assertTrue(true);
    }
}
