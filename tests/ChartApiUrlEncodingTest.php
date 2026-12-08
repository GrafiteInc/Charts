<?php

use Grafite\Charts\ChartAssets;

class ChartApiUrlEncodingTest extends TestCase
{
    /**
     * Extract the raw JS literal assigned to the chart's api_url variable.
     */
    protected function apiUrlLiteral(ExampleChart $chart, string $script): string
    {
        $pattern = '/^let ' . preg_quote($chart->getId(), '/') . '_api_url = (.*);$/m';

        $this->assertSame(1, preg_match($pattern, $script, $matches), 'api_url assignment not found on a single line');

        return $matches[1];
    }

    public function testNormalUrlRoundTrips()
    {
        $url = 'https://example.com/api/chart?a=1&b=2';
        $chart = app(ExampleChart::class)->load($url);

        $literal = $this->apiUrlLiteral($chart, $chart->script());

        $this->assertSame($url, json_decode($literal, false, 512, JSON_THROW_ON_ERROR));
    }

    public static function maliciousUrls(): array
    {
        return [
            'double quote breakout' => ['";alert(document.domain);//'],
            'single quote breakout' => ["'+alert(1)+'"],
            'backslash escape' => ['foo\\";alert(1);//'],
            'newline' => ["a\nb"],
            'crlf' => ["a\r\nb"],
            'script close' => ['</script><script>alert(1)</script>'],
            'html comment open' => ['<!--'],
            'line separator' => ["a\u{2028}b\u{2029}c"],
        ];
    }

    /**
     * @dataProvider maliciousUrls
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('maliciousUrls')]
    public function testMaliciousUrlCannotEscapeStringOrScript(string $url)
    {
        $chart = app(ExampleChart::class)->load($url);
        $script = $chart->script();

        $literal = $this->apiUrlLiteral($chart, $script);

        // The literal is one quoted JS string whose value is exactly the input.
        $this->assertStringStartsWith('"', $literal);
        $this->assertStringEndsWith('"', $literal);
        $this->assertSame($url, json_decode($literal, false, 512, JSON_THROW_ON_ERROR));

        // No unescaped quote, apostrophe, tag or line terminator inside it.
        $inner = substr($literal, 1, -1);
        $this->assertStringNotContainsString('"', str_replace('\\"', '', $inner));
        $this->assertStringNotContainsString("'", $inner);
        $this->assertStringNotContainsString('<', $inner);
        $this->assertStringNotContainsString('>', $inner);
        $this->assertDoesNotMatchRegularExpression("/[\r\n\u{2028}\u{2029}]/u", $inner);

        $this->assertStringNotContainsStringIgnoringCase('</script', $script);
        $this->assertStringNotContainsString('<!--', $script);

        // The rendered output only has the real closing tag of the module block.
        $rendered = app(ChartAssets::class)->render('scripts');
        $this->assertSame(1, substr_count(strtolower($rendered), '</script'));
    }

    public function testInvalidUtf8Throws()
    {
        $chart = app(ExampleChart::class)->load("\xB1\x31");

        $this->expectException(JsonException::class);

        $chart->script();
    }
}
