<?php

namespace SimpleHtmlDom\Tests;

class ManipulationTest extends TestCase
{
    public function testSetAndRemoveAttribute(): void
    {
        $dom = $this->dom('<a href="a">x</a>');
        $a = $dom->find('a', 0);

        $a->href = 'b';
        $a->title = 'new';
        $this->assertSame('<a href="b" title="new">x</a>', (string) $dom);

        $a->href = null;
        $this->assertStringNotContainsString('href', (string) $dom);

        unset($a->title);
        $this->assertSame('<a>x</a>', (string) $dom);
    }

    public function testSettingNullRemovesTheAttribute(): void
    {
        $dom = $this->dom('<a href="a" id="i">x</a>');
        $a = $dom->find('a', 0);

        $a->href = null;

        $this->assertFalse($a->hasAttribute('href'));
        $this->assertSame(['id' => 'i'], $a->getAllAttributes());
        $this->assertSame('<a id="i">x</a>', (string) $dom);
    }

    public function testRemovingMissingAttributeIsHarmless(): void
    {
        $dom = $this->dom('<a href="a">x</a>');
        $a = $dom->find('a', 0);

        $a->removeAttribute('nope');
        $a->nope = null;

        $this->assertSame('<a href="a">x</a>', (string) $dom);
    }

    public function testAttributeCanBeReAddedAfterRemoval(): void
    {
        $dom = $this->dom('<a href="a" id="i">x</a>');
        $a = $dom->find('a', 0);

        $a->removeAttribute('href');
        $a->href = 'b';

        $this->assertTrue($a->hasAttribute('href'));
        $this->assertSame('b', $a->href);
        $this->assertStringContainsString('href="b"', (string) $dom);
    }

    public function testIssetOnAttributes(): void
    {
        $a = $this->dom('<a href="a" disabled>x</a>')->find('a', 0);

        $this->assertTrue(isset($a->href));
        $this->assertTrue(isset($a->disabled));
        $this->assertFalse(isset($a->title));
    }

    public function testAttributeMethods(): void
    {
        $a = $this->dom('<a href="a" id="i">x</a>')->find('a', 0);

        $this->assertSame('a', $a->getAttribute('href'));
        $this->assertTrue($a->hasAttribute('id'));
        $this->assertFalse($a->hasAttribute('nope'));
        $this->assertSame(['href' => 'a', 'id' => 'i'], $a->getAllAttributes());

        $a->setAttribute('title', 't');
        $this->assertSame('t', $a->title);

        $a->removeAttribute('title');
        $this->assertStringNotContainsString('title', (string) $a);
        $this->assertFalse($a->hasAttribute('title'));
        $this->assertFalse(isset($a->title));
        $this->assertFalse($a->getAttribute('title'));
        $this->assertSame(['href' => 'a', 'id' => 'i'], $a->getAllAttributes());
    }

    public function testInnertextOuterTextPlaintext(): void
    {
        $dom = $this->dom('<div><p>a <b>b</b></p></div>');
        $p = $dom->find('p', 0);

        $this->assertSame('a <b>b</b>', $p->innertext);
        $this->assertSame('<p>a <b>b</b></p>', $p->outertext);
        $this->assertSame('a b', $p->plaintext);
        $this->assertSame('a b', $p->text());
    }

    public function testSetInnertext(): void
    {
        $dom = $this->dom('<div><p>old</p></div>');
        $dom->find('p', 0)->innertext = '<i>new</i>';

        $this->assertSame('<div><p><i>new</i></p></div>', (string) $dom);
    }

    public function testSetOuterText(): void
    {
        $dom = $this->dom('<div><p>old</p></div>');
        $dom->find('p', 0)->outertext = '<span>new</span>';

        $this->assertSame('<div><span>new</span></div>', (string) $dom);
    }

    public function testRemoveElementByEmptyOuterText(): void
    {
        $dom = $this->dom('<div><p>a</p><p>b</p></div>');
        $dom->find('p', 0)->outertext = '';

        $this->assertSame('<div><p>b</p></div>', (string) $dom);
    }

    public function testSetPlaintext(): void
    {
        $dom = $this->dom('<div><p>old</p></div>');
        $p = $dom->find('p', 0);
        $p->plaintext = 'new';

        $this->assertSame('<div><p>new</p></div>', (string) $dom);
        $this->assertSame('new', $p->plaintext);
    }

    public function testSetPlaintextDoesNotCreateAnAttribute(): void
    {
        $dom = $this->dom('<p class="a">old</p>');
        $p = $dom->find('p', 0);
        $p->plaintext = 'new';

        $this->assertSame(['class' => 'a'], $p->getAllAttributes());
        $this->assertSame('<p class="a">new</p>', (string) $dom);
    }

    public function testSetPlaintextReplacesChildElements(): void
    {
        $dom = $this->dom('<p>a <b>b</b> c</p>');
        $dom->find('p', 0)->plaintext = 'x';

        $this->assertSame('<p>x</p>', (string) $dom);
        $this->assertCount(0, $this->dom((string) $dom)->find('b'));
    }

    public function testSetPlaintextEscapesMarkup(): void
    {
        $dom = $this->dom('<p>old</p>');
        $dom->find('p', 0)->plaintext = '<b>x</b> & y';

        $this->assertSame('<p>&lt;b&gt;x&lt;/b&gt; &amp; y</p>', (string) $dom);
        // the result is text, not markup, when parsed again
        $this->assertCount(0, $this->dom((string) $dom)->find('b'));
    }

    public function testSetPlaintextToEmptyOrNull(): void
    {
        $dom = $this->dom('<div><p>a</p><p>b</p></div>');
        $dom->find('p', 0)->plaintext = '';
        $dom->find('p', 1)->plaintext = null;

        $this->assertSame('<div><p></p><p></p></div>', (string) $dom);
    }

    public function testSetPlaintextKeepsUtf8(): void
    {
        $dom = $this->dom('<p>old</p>');
        $dom->find('p', 0)->plaintext = 'Zürich – 日本語';

        $this->assertSame('<p>Zürich – 日本語</p>', (string) $dom);
    }

    public function testSetPlaintextWithInvalidUtf8DoesNotDropTheText(): void
    {
        $dom = $this->dom('<p>old</p>');
        $dom->find('p', 0)->plaintext = "caf\xe9";

        $this->assertStringStartsWith('<p>caf', (string) $dom);
        $this->assertNotSame('<p></p>', (string) $dom);
    }

    public function testSetPlaintextOnTextNode(): void
    {
        $dom = $this->dom('<p>old</p>');
        $dom->find('text', 0)->plaintext = 'new <i>';

        $this->assertSame('<p>new &lt;i&gt;</p>', (string) $dom);
    }

    public function testAppendChildWithCreatedElement(): void
    {
        $dom = $this->dom('<ul id="u"><li>a</li></ul>');
        $ul = $dom->find('ul', 0);

        $appended = $ul->appendChild($dom->createElement('li', 'b'));

        $this->assertSame('li', $appended->tag);
        $this->assertSame($ul, $appended->parent());
        $this->assertCount(2, $ul->children());
        $this->assertSame('<ul id="u"><li>a</li><li>b</li></ul>', (string) $dom);
    }

    public function testAppendChildWithNode(): void
    {
        $dom = $this->dom('<ul><li>a</li></ul>');
        $ul = $dom->find('ul', 0);
        $li = $dom->createElement('li', 'b')->firstChild();

        $this->assertSame($li, $ul->appendChild($li));
        $this->assertSame('<ul><li>a</li><li>b</li></ul>', (string) $dom);
    }

    public function testAppendChildWithNestedElement(): void
    {
        $dom = $this->dom('<div></div>');
        $dom->find('div', 0)->appendChild($dom->createElement('p', '<b>x</b>'));

        $this->assertSame('<div><p><b>x</b></p></div>', (string) $dom);
    }

    public function testAppendChildRejectsInvalidValues(): void
    {
        $dom = $this->dom('<div></div>');
        $div = $dom->find('div', 0);

        $this->assertFalse($div->appendChild(false));
        $this->assertFalse($div->appendChild(null));
        $this->assertFalse($div->appendChild('<p>x</p>'));
        $this->assertSame('<div></div>', (string) $dom);
    }

    public function testAppendTextNode(): void
    {
        $dom = $this->dom('<p>a</p>');
        $dom->find('p', 0)->appendChild($dom->createTextNode('b'));

        $this->assertSame('<p>ab</p>', (string) $dom);
    }

    public function testCreateTextNode(): void
    {
        $dom = $this->dom('<p>a</p>');

        $this->assertNotNull($dom->createTextNode('x'));
    }

    public function testSaveToFile(): void
    {
        $dom = $this->dom('<p>saved</p>');
        $file = tempnam(sys_get_temp_dir(), 'shd');

        try {
            $this->assertSame('<p>saved</p>', $dom->save($file));
            $this->assertSame('<p>saved</p>', file_get_contents($file));
        } finally {
            unlink($file);
        }
    }

    public function testXmltext(): void
    {
        $dom = $this->dom('<p><![CDATA[x]]></p>');

        $this->assertIsString($dom->find('p', 0)->xmltext());
    }

    public function testNodeToStringAndMakeup(): void
    {
        $p = $this->dom('<p class="a">x</p>')->find('p', 0);

        $this->assertSame('<p class="a">x</p>', (string) $p);
        $this->assertSame('<p class="a">', $p->makeup());
    }

    public function testDomSizeProperties(): void
    {
        $dom = $this->dom('<p>abc</p>');

        $this->assertSame(strlen('<p>abc</p>'), $dom->original_size);
        $this->assertGreaterThan(0, $dom->size);
    }

    public function testLoadReplacesPreviousDocument(): void
    {
        $dom = $this->dom('<p>one</p>');
        $dom->load('<b>two</b>');

        $this->assertCount(0, $dom->find('p'));
        $this->assertSame('two', $dom->find('b', 0)->plaintext);
    }

    public function testUndefinedPropertyReadDoesNotEmitDiagnostics(): void
    {
        $p = $this->dom('<p>x</p>')->find('p', 0);

        $this->assertFalse($p->nonexistent);
        $this->assertFalse(isset($p->nonexistent));
    }
}
