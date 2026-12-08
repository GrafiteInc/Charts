<?php

namespace Grafite\Charts;

use Grafite\Charts\Support\Html;

class ChartAssets
{
    public $stylesheets = [];

    public $scripts = [];

    public $styles = [];

    public $js = [];

    public $cdn;

    /**
     * Render the form assets
     *
     * @return string
     */
    public function render($type = 'all', $nonce = false)
    {
        $output = '';

        $output .= $this->compileStyles($type, $nonce);
        $output .= $this->compileScripts($type, $nonce);

        return $output;
    }

    public function setCdn($collection)
    {
        $this->cdn = $collection;

        return $this;
    }

    public function cdn()
    {
        return "<!-- Chart CDN -->\n".collect($this->cdn)->map(function ($source) {
            return $this->scriptTag($source);
        })->implode("\n");
    }

    /**
     * Add field stylesheets to a form
     *
     * @param array $stylesheets
     * @return self
     */
    public function addStylesheets($stylesheets)
    {
        foreach ($stylesheets as $sheet) {
            $this->stylesheets[] = $this->stylesheetTag($sheet);
        }

        return $this;
    }

    /**
     * Add field scripts to a form
     *
     * @param array $scripts
     * @return self
     */
    public function addScripts($scripts)
    {
        foreach ($scripts as $script) {
            $this->scripts[] = $this->scriptTag($script);
        }

        return $this;
    }

    /**
     * Add raw CSS to the rendered <style> block.
     *
     * Trusted code only: the value is emitted verbatim, so never pass
     * request- or database-derived input.
     *
     * @param string $styles
     * @return self
     */
    public function addStyles($styles)
    {
        if (! is_null($styles)) {
            $this->styles[] = $styles;
        }

        return $this;
    }

    /**
     * Add raw JavaScript to the rendered module <script> block.
     *
     * Trusted code only: the value is emitted verbatim, so never pass
     * request- or database-derived input.
     *
     * @param string $js
     * @return self
     */
    public function addJs($js)
    {
        if (! is_null($js)) {
            $this->js[] = $js;
        }

        return $this;
    }

    protected function compileStyles($type, $nonce)
    {
        $nonce = $this->nonceAttribute($nonce);
        $output = "<!-- Chart Stylesheets -->\n";

        if (in_array($type, ['all', 'styles'])) {
            $output .= collect($this->stylesheets)->unique()->implode("\n");
            $styles = collect($this->styles)->unique()->implode("\n");

            $output .= "<!-- Chart Styles -->\n<style {$nonce}>\n{$styles}\n</style>\n";
        }

        return $output;
    }

    protected function compileScripts($type, $nonce)
    {
        $nonce = $this->nonceAttribute($nonce);
        $output = "<!-- Chart Script Sources -->\n";

        if (in_array($type, ['all', 'scripts'])) {
            $output .= collect($this->scripts)->unique()->implode("\n");
            $js = collect($this->js)->unique()->implode("\n");

            $output .= "<!-- Chart Scripts -->\n<script type=\"module\" {$nonce}>\n{$js}\n</script>\n";
        }

        return $output;
    }

    /**
     * Build a script tag for a validated, attribute-encoded source.
     *
     * @param string $source
     * @return string
     */
    protected function scriptTag($source)
    {
        return '<script src="' . Html::assetUrl($source) . '"></script>';
    }

    /**
     * Build a stylesheet link for a validated, attribute-encoded source.
     *
     * @param string $source
     * @return string
     */
    protected function stylesheetTag($source)
    {
        return '<link href="' . Html::assetUrl($source) . '" rel="stylesheet">';
    }

    /**
     * Build the CSP nonce attribute, encoded for an HTML attribute.
     *
     * @param mixed $nonce
     * @return string
     */
    protected function nonceAttribute($nonce)
    {
        return $nonce ? ' nonce="' . Html::attr($nonce) . '"' : '';
    }
}
