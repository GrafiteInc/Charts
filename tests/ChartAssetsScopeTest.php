<?php

use Grafite\Charts\ChartAssets;

class ChartAssetsScopeTest extends TestCase
{
    public function testAssetsAreSharedWithinAScope()
    {
        $this->assertSame(app(ChartAssets::class), app(ChartAssets::class));
    }

    public function testAssetsDoNotLeakAcrossScopes()
    {
        $chart = app(ExampleChart::class);
        $chart->script();
        $chart->cdn();

        $first = app(ChartAssets::class);

        $this->assertNotEmpty($first->js);
        $this->assertNotEmpty($first->scripts);
        $this->assertStringContainsString($chart->id, implode("\n", $first->js));

        // Octane and the queue worker call this between requests / jobs.
        $this->app->forgetScopedInstances();

        $second = app(ChartAssets::class);

        $this->assertNotSame($first, $second);
        $this->assertEmpty($second->js);
        $this->assertEmpty($second->scripts);
        $this->assertStringNotContainsString($chart->id, $second->render('scripts'));
    }
}
