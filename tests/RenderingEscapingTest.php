<?php

use Grafite\Charts\ChartAssets;
use Grafite\Charts\Builder\GeoChart;
use Grafite\Charts\Builder\WordCloud;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\DataProvider;

class RenderingEscapingTest extends TestCase
{
    public static function htmlPayloads(): array
    {
        return [
            'tag breakout' => ['"><script>alert(1)</script>'],
            'double quote handler' => ['" onload="alert(1)'],
            'single quote handler' => ["' onmouseover='alert(1)"],
            'style close' => ['</style><script>'],
        ];
    }

    /**
     * Attribute-breakout payloads that are also valid URL characters (no
     * whitespace), so they get past URL validation and must be encoded.
     */
    public static function urlPayloads(): array
    {
        return [
            'tag breakout' => ['"><script>alert(1)</script>'],
            'double quote handler' => ['"onload="alert(1)'],
            'single quote handler' => ["'onmouseover='alert(1)"],
            'style close' => ['</style><script>'],
        ];
    }

    /**
     * Assert an encoded payload left no raw quote, tag or injected attribute.
     */
    protected function assertNoRawPayload(string $payload, string $output): void
    {
        $this->assertStringNotContainsString($payload, $output);
        $this->assertStringNotContainsString('<script>alert', $output);
        $this->assertStringNotContainsString('</style><script>', $output);
        $this->assertDoesNotMatchRegularExpression('/["\'\s]on(load|mouseover)=["\']/i', $output);
    }

    // ------------------------------------------------------------------
    // ChartAssets: asset URLs
    // ------------------------------------------------------------------

    #[DataProvider('urlPayloads')]
    public function testScriptSourcesAreAttributeEncoded(string $payload)
    {
        $assets = app(ChartAssets::class)->addScripts(['https://x.test/a.js?q=' . $payload]);
        $output = $assets->render('scripts');

        $this->assertNoRawPayload($payload, $output);
        $this->assertStringContainsString(htmlspecialchars($payload, ENT_QUOTES, 'UTF-8'), $output);
        // One source tag plus the module block.
        $this->assertSame(2, substr_count($output, '<script'));
        $this->assertSame(2, substr_count($output, '</script>'));
    }

    #[DataProvider('urlPayloads')]
    public function testStylesheetSourcesAreAttributeEncoded(string $payload)
    {
        $assets = app(ChartAssets::class)->addStylesheets(['https://x.test/a.css?q=' . $payload]);
        $output = $assets->render('styles');

        $this->assertNoRawPayload($payload, $output);
        $this->assertStringContainsString(htmlspecialchars($payload, ENT_QUOTES, 'UTF-8'), $output);
        $this->assertSame(1, substr_count($output, '<link'));
        $this->assertSame(1, substr_count($output, '<style'));
    }

    #[DataProvider('urlPayloads')]
    public function testCdnSourcesAreAttributeEncoded(string $payload)
    {
        $output = app(ChartAssets::class)->setCdn(['//cdn.test/a.js#' . $payload])->cdn();

        $this->assertNoRawPayload($payload, $output);
        $this->assertSame(1, substr_count($output, '<script'));
    }

    public static function disallowedUrls(): array
    {
        return [
            'javascript' => ['javascript:alert(1)'],
            'mixed case javascript' => ['JaVaScRiPt:alert(1)'],
            'data' => ['data:text/javascript,alert(1)'],
            'vbscript' => ['vbscript:msgbox(1)'],
            'blob' => ['blob:https://x.test/uuid'],
            'leading space' => [' javascript:alert(1)'],
            'embedded tab' => ["java\tscript:alert(1)"],
            'embedded newline' => ["https://x.test/a.js\n"],
            'null byte' => ["https://x.test/a.js\0"],
            'space in url' => ['https://x.test/a b.js'],
            'empty' => [''],
        ];
    }

    #[DataProvider('disallowedUrls')]
    public function testDisallowedScriptUrlsThrow(string $url)
    {
        $this->expectException(InvalidArgumentException::class);

        app(ChartAssets::class)->addScripts([$url]);
    }

    #[DataProvider('disallowedUrls')]
    public function testDisallowedStylesheetUrlsThrow(string $url)
    {
        $this->expectException(InvalidArgumentException::class);

        app(ChartAssets::class)->addStylesheets([$url]);
    }

    #[DataProvider('disallowedUrls')]
    public function testDisallowedCdnUrlsThrow(string $url)
    {
        $this->expectException(InvalidArgumentException::class);

        app(ChartAssets::class)->setCdn([$url])->cdn();
    }

    public static function allowedUrls(): array
    {
        return [
            'protocol relative' => ['//cdn.jsdelivr.net/npm/chart.js@4.6.1/dist/chart.umd.js'],
            'root relative' => ['/js/app.js'],
            'path relative' => ['js/app.js'],
            'https' => ['https://cdn.example.com/lib.js?v=1&x=2'],
            'http dev server' => ['http://localhost:5173/x.js'],
        ];
    }

    #[DataProvider('allowedUrls')]
    public function testAllowedUrlsRender(string $url)
    {
        $assets = app(ChartAssets::class)->addScripts([$url])->addStylesheets([$url]);
        $encoded = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');

        $this->assertContains('<script src="' . $encoded . '"></script>', $assets->scripts);
        $this->assertContains('<link href="' . $encoded . '" rel="stylesheet">', $assets->stylesheets);
    }

    public function testBuiltInPluginCdnUrlsAreAccepted()
    {
        $charts = [
            new class extends GeoChart {
                public function datasets()
                {
                    return [$this->makeDataset('Geo', collect([1]))];
                }
            },
            new class extends WordCloud {
                public function datasets()
                {
                    return [$this->makeDataset('Words', collect([1]))];
                }
            },
        ];

        foreach ($charts as $chart) {
            $chart->zoom = true;
            $output = $chart->cdn();

            foreach ($chart->plugins as $plugin) {
                $this->assertStringContainsString('<script src="' . $plugin . '"></script>', $output);
            }

            $this->assertStringContainsString('chartjs-plugin-zoom', $output);
        }
    }

    // ------------------------------------------------------------------
    // ChartAssets: CSP nonce
    // ------------------------------------------------------------------

    #[DataProvider('htmlPayloads')]
    public function testNonceIsAttributeEncoded(string $payload)
    {
        app(ExampleChart::class)->html();

        $output = app(ChartAssets::class)->render('all', $payload);

        $this->assertNoRawPayload($payload, $output);
        $this->assertStringContainsString(' nonce="' . htmlspecialchars($payload, ENT_QUOTES, 'UTF-8') . '"', $output);
        $this->assertSame(1, substr_count($output, '<style'));
        $this->assertSame(1, substr_count($output, '<script type="module"'));
    }

    public function testPlainNonceIsUnchanged()
    {
        $output = app(ChartAssets::class)->render('all', 'abc123XYZ');

        $this->assertStringContainsString('<style  nonce="abc123XYZ">', $output);
        $this->assertStringContainsString('<script type="module"  nonce="abc123XYZ">', $output);
    }

    // ------------------------------------------------------------------
    // Chart: id
    // ------------------------------------------------------------------

    public static function invalidIds(): array
    {
        return [
            'tag breakout' => ['x"><img src=x onerror=alert(1)>'],
            'hyphen' => ['a-b'],
            'leading digit' => ['1abc'],
            'js injection' => ['a;alert(1)//'],
            'space' => ['a b'],
            'empty' => [''],
            'non string' => [['a']],
        ];
    }

    #[DataProvider('invalidIds')]
    public function testInvalidIdThrowsInHtml(mixed $id)
    {
        $chart = app(ExampleChart::class);
        $chart->id = $id;

        $this->expectException(InvalidArgumentException::class);

        $chart->html();
    }

    #[DataProvider('invalidIds')]
    public function testInvalidIdThrowsInScript(mixed $id)
    {
        $chart = app(ExampleChart::class);
        $chart->id = $id;

        $this->expectException(InvalidArgumentException::class);

        $chart->script();
    }

    #[DataProvider('invalidIds')]
    public function testInvalidIdThrowsInResetZoomButton(mixed $id)
    {
        $chart = app(ExampleChart::class);
        $chart->id = $id;

        $this->expectException(InvalidArgumentException::class);

        $chart->resetZoomButton();
    }

    public function testValidIdRenders()
    {
        $chart = app(ExampleChart::class);
        $chart->id = 'my_chart';

        $this->assertStringContainsString('id="my_chart_chart"', $chart->html());
        $this->assertStringContainsString('window.my_chart_chart = new Chart', $chart->script());
        $this->assertStringContainsString('window.my_chart_chart.resetZoom()', $chart->resetZoomButton());
    }

    // ------------------------------------------------------------------
    // Chart: width / height
    // ------------------------------------------------------------------

    public static function invalidDimensions(): array
    {
        return array_merge(self::htmlPayloads(), [
            'percent with quote' => ['50%"'],
            'px with quote' => ["10px'"],
            'css injection' => ['10px; background: url(x)'],
            'calc' => ['calc(100% - 1px)'],
            'negative' => ['-5px'],
            'js string breakout' => ["1px';alert(1);//"],
        ]);
    }

    #[DataProvider('invalidDimensions')]
    public function testInvalidWidthThrows(string $value)
    {
        $chart = app(ExampleChart::class);
        $chart->width = $value;

        $this->expectException(InvalidArgumentException::class);

        $chart->html();
    }

    #[DataProvider('invalidDimensions')]
    public function testInvalidHeightThrowsInScript(string $value)
    {
        $chart = app(ExampleChart::class);
        $chart->height = $value;

        $this->expectException(InvalidArgumentException::class);

        $chart->script();
    }

    public function testInvalidDimensionThrowsAtConstruction()
    {
        $this->expectException(InvalidArgumentException::class);

        new class extends ExampleChart {
            public $height = '"><script>alert(1)</script>';
        };
    }

    public static function validDimensions(): array
    {
        return [
            'int' => [300, '300px'],
            'numeric string' => ['300', '300px'],
            'percent' => ['50%', '50%'],
            'px' => ['367px', '367px'],
            'decimal px' => ['12.5px', '12.5px'],
        ];
    }

    #[DataProvider('validDimensions')]
    public function testValidDimensionsRender(mixed $value, string $expected)
    {
        $chart = app(ExampleChart::class);
        $chart->width = $value;
        $chart->height = $value;

        $html = $chart->html();

        $this->assertStringContainsString("width: {$expected}; height: {$expected};", $html);
        $this->assertStringContainsString("height=\"{$expected}\" width=\"{$expected}\"", $html);
        $this->assertStringContainsString("style.width = '{$expected}';", $chart->script());
    }

    // ------------------------------------------------------------------
    // Chart: loader color
    // ------------------------------------------------------------------

    public static function invalidColors(): array
    {
        return array_merge(self::htmlPayloads(), [
            'declaration injection' => ['red;x'],
            'url' => ['url(javascript:alert(1))'],
            'expression' => ['expression(alert(1))'],
            'var with breakout' => ['var(--a)"'],
            'bad hex' => ['#12345'],
            'rgb with quote' => ['rgb(0,0,0)"'],
        ]);
    }

    #[DataProvider('invalidColors')]
    public function testInvalidLoaderColorThrows(string $color)
    {
        $chart = app(ExampleChart::class);
        $chart->loaderColor = $color;

        $this->expectException(InvalidArgumentException::class);

        $chart->html();
    }

    public static function validColors(): array
    {
        return [
            'hex' => ['#187bcd'],
            'short hex' => ['#fff'],
            'hex alpha' => ['#187bcd80'],
            'var' => ['var(--primary)'],
            'rgba' => ['rgba(0, 0, 0, 0.5)'],
            'hsl modern' => ['hsl(120 50% 50% / .5)'],
            'named' => ['red'],
        ];
    }

    #[DataProvider('validColors')]
    public function testValidLoaderColorsRender(string $color)
    {
        $chart = app(ExampleChart::class);
        $chart->loaderColor = $color;

        $html = $chart->html();

        $this->assertSame(3, substr_count($html, 'stop-color="' . $color . '"'));
        $this->assertStringContainsString('fill="' . $color . '"', $html);
    }

    // ------------------------------------------------------------------
    // Chart: reset zoom button
    // ------------------------------------------------------------------

    #[DataProvider('htmlPayloads')]
    public function testResetZoomButtonEscapesClassAndText(string $payload)
    {
        $chart = app(ExampleChart::class);

        $output = $chart->resetZoomButton($payload, $payload);
        $encoded = htmlspecialchars($payload, ENT_QUOTES, 'UTF-8');

        $this->assertNoRawPayload($payload, $output);
        $this->assertStringStartsWith('<button class="' . $encoded . '" onclick=', $output);
        $this->assertStringEndsWith('>' . $encoded . '</button>', $output);
        $this->assertSame(1, substr_count($output, '<button'));
    }

    public function testResetZoomButtonDefaultsAreUnchanged()
    {
        $chart = app(ExampleChart::class);
        $id = $chart->getId();

        $this->assertSame(
            '<button class="btn btn-sm btn-outline-primary" onclick="window.' . $id . '.resetZoom();">Reset Zoom</button>',
            $chart->resetZoomButton()
        );
    }

    public function testResetZoomButtonAcceptsTrustedHtml()
    {
        $chart = app(ExampleChart::class);

        $output = $chart->resetZoomButton('btn', new HtmlString('<i class="icon"></i> Reset'));

        $this->assertStringEndsWith('><i class="icon"></i> Reset</button>', $output);
    }

    // ------------------------------------------------------------------
    // Chart: type in generated script
    // ------------------------------------------------------------------

    public function testChartTypeIsEncodedAsJsString()
    {
        $chart = app(ExampleChart::class);
        $chart->type = '"});alert(1);</script><script>//';

        $script = $chart->script();

        $this->assertStringNotContainsString('</script', $script);
        $this->assertStringNotContainsString('"});alert(1)', $script);
        $expected = json_encode($chart->type, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $this->assertStringNotContainsString('<', $expected);
        $this->assertStringContainsString('type: ' . $expected . ',', $script);
        $this->assertSame($chart->type, json_decode($expected));
    }

    public function testDefaultChartTypeIsUnchanged()
    {
        $this->assertStringContainsString('type: "line",', app(ExampleChart::class)->script());
    }
}
