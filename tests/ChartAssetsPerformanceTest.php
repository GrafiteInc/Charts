<?php

use Grafite\Charts\ChartAssets;

/**
 * Regression guard: chart assets must not be minified (or otherwise
 * re-parsed) during the request cycle, even in production. The generated
 * script embeds request-specific datasets, so any per-request processing
 * scales with chart count and data size.
 */
class ChartAssetsPerformanceTest extends TestCase
{
    protected const CHART_COUNT = 25;

    protected const POINTS_PER_CHART = 5000;

    public function setUp(): void
    {
        parent::setUp();

        $this->app['env'] = 'production';
    }

    protected function makeLargeChart(int $seed): ExampleChart
    {
        return new class($seed, self::POINTS_PER_CHART) extends ExampleChart {
            public function __construct(public int $seed, public int $points)
            {
                parent::__construct();
            }

            public function labels()
            {
                return collect(range(1, $this->points))->map(fn ($i) => "Label {$i}");
            }

            public function datasets()
            {
                return [
                    $this->makeDataset("Series {$this->seed}", collect(range(1, $this->points))->map(
                        fn ($i) => ($i * 7919 + $this->seed) % 1000
                    )),
                ];
            }
        };
    }

    public function testManyLargeChartsAreEmittedVerbatimInProduction()
    {
        $this->assertTrue(app()->environment('production'));

        $scripts = [];

        for ($i = 0; $i < self::CHART_COUNT; $i++) {
            $chart = $this->makeLargeChart($i);
            $chart->html();
            $scripts[$chart->getId()] = $chart->script();
        }

        $assets = app(ChartAssets::class);
        $output = $assets->render('all');

        $this->assertCount(self::CHART_COUNT, collect($assets->js)->unique());

        foreach ($scripts as $id => $script) {
            $this->assertStringContainsString("Series", $script);
            $this->assertStringContainsString($script, $output, "Script for {$id} was altered during render.");
        }
    }

    public function testScriptReturnsExactlyWhatIsRegistered()
    {
        $chart = $this->makeLargeChart(1);

        $script = $chart->script();

        $this->assertSame([$script], app(ChartAssets::class)->js);
    }

    public function testStylesAreEmittedVerbatimInProduction()
    {
        $css = ".chart-wrapper {\n    margin: 0 auto;\n    /* keep me */\n}";

        $output = app(ChartAssets::class)->addStyles($css)->render('styles');

        $this->assertStringContainsString($css, $output);
    }
}
