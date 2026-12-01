<?php

namespace SimpleHtmlDom\Tests;

class SelectorTest extends TestCase
{
    private const HTML = '<div id="main" class="box wide"><ul class="list"><li class="first">A</li><li>B</li><li class="last" data-id="3">C</li></ul>'
        . '<p title="hello world">P1</p><p>P2</p><a href="http://example.com/x.pdf">link</a><a href="/local">local</a></div>'
        . '<span id="s">S</span>';

    public function testSelectorCounts(): void
    {
        // A loop (not a data provider) keeps this working across PHPUnit 9 to 12
        foreach ($this->selectors() as $name => [$selector, $expected]) {
            $this->assertCount($expected, $this->dom(self::HTML)->find($selector), $name . ': ' . $selector);
        }
    }

    private function selectors(): array
    {
        return [
            'tag' => ['li', 3],
            'id' => ['#main', 1],
            'class' => ['.box', 1],
            'second class of element' => ['.wide', 1],
            'tag with id' => ['div#main', 1],
            'tag with class' => ['li.first', 1],
            'descendant' => ['div li', 3],
            'child' => ['ul > li', 3],
            'attribute exists' => ['[data-id]', 1],
            'attribute equals' => ['[data-id=3]', 1],
            'attribute equals quoted' => ['a[href="/local"]', 1],
            'attribute not equals' => ['a[href!="/local"]', 1],
            'attribute starts with' => ['a[href^="http"]', 1],
            'attribute ends with' => ['a[href$=".pdf"]', 1],
            'attribute contains' => ['p[title*="lo wo"]', 1],
            'comma list' => ['li.first, li.last', 2],
            'wildcard' => ['ul *', 3],
            'no match' => ['table', 0],
        ];
    }

    public function testFindWithIndex(): void
    {
        $dom = $this->dom(self::HTML);

        $this->assertSame('B', $dom->find('li', 1)->plaintext);
        $this->assertSame('C', $dom->find('li', -1)->plaintext);
        $this->assertNull($dom->find('li', 10));
    }

    public function testNullSelector(): void
    {
        $this->assertSame([], $this->dom(self::HTML)->find(null));
    }

    public function testEmptySelector(): void
    {
        $this->assertSame([], $this->dom(self::HTML)->find(''));
    }

    public function testNodeLevelFind(): void
    {
        $dom = $this->dom(self::HTML);

        $this->assertCount(3, $dom->find('ul', 0)->find('li'));
        $this->assertCount(0, $dom->find('span', 0)->find('li'));
    }

    public function testDomAliases(): void
    {
        $dom = $this->dom(self::HTML);

        $this->assertSame('S', trim($dom->getElementById('s')->plaintext));
        $this->assertCount(3, $dom->getElementsByTagName('li', null));
        $this->assertSame('A', $dom->getElementByTagName('li')->plaintext);
    }

    public function testTreeNavigation(): void
    {
        $dom = $this->dom(self::HTML);
        $li = $dom->find('li', 1);

        $this->assertSame('A', $li->prev_sibling()->plaintext);
        $this->assertSame('C', $li->next_sibling()->plaintext);
        $this->assertSame('ul', $li->parent()->tag);
        $this->assertSame('div', $li->find_ancestor_tag('div')->tag);
        $this->assertCount(3, $li->parent()->children());
        $this->assertSame('A', $li->parent()->first_child()->plaintext);
        $this->assertSame('C', $li->parent()->last_child()->plaintext);
        $this->assertTrue($li->parent()->has_child());
        $this->assertFalse($li->has_child());
        $this->assertNull($li->parent()->children(10));
    }

    public function testNavigationAliases(): void
    {
        $li = $this->dom(self::HTML)->find('li', 1);

        $this->assertSame('ul', $li->parentNode()->tag);
        $this->assertSame('C', $li->nextSibling()->plaintext);
        $this->assertSame('A', $li->previousSibling()->plaintext);
        $this->assertSame('li', $li->nodeName());
        $this->assertTrue($li->parentNode()->hasChildNodes());
        $this->assertSame('A', $li->parentNode()->firstChild()->plaintext);
        $this->assertSame('C', $li->parentNode()->lastChild()->plaintext);
        $this->assertCount(3, $li->parentNode()->childNodes());
    }

    public function testMissingNavigationReturnsNull(): void
    {
        $dom = $this->dom('<div><p>only</p></div>');
        $p = $dom->find('p', 0);

        $this->assertNull($p->next_sibling());
        $this->assertNull($p->prev_sibling());
        $this->assertNull($p->find_ancestor_tag('table'));
    }
}
