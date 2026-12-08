<?php

namespace Grafite\Charts\Support;

use InvalidArgumentException;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Contextual output encoding for the markup the package renders.
 *
 * @internal
 */
final class Html
{
    /**
     * URL schemes an asset source may use. Anything else (data:, javascript:,
     * blob:, ...) is rejected because <script src="data:..."> executes.
     */
    private const ASSET_SCHEMES = ['https', 'http'];

    /**
     * Encode a value for use inside a quoted HTML attribute.
     */
    public static function attr(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Encode a value for use as HTML text content.
     *
     * Htmlable values (e.g. Illuminate\Support\HtmlString) are trusted markup
     * and are returned as-is; this is the explicit opt-in for raw HTML.
     */
    public static function text(mixed $value): string
    {
        if ($value instanceof Htmlable) {
            return $value->toHtml();
        }

        return self::attr($value);
    }

    /**
     * Validate an asset source and encode it for a src/href attribute.
     *
     * Allowed: protocol-relative (//host/path), relative or root-relative
     * paths, and http(s) URLs.
     *
     * @throws \InvalidArgumentException
     */
    public static function assetUrl(mixed $url): string
    {
        $url = (string) $url;

        if ($url === '' || preg_match('/[\x00-\x20\x7F]/', $url)) {
            throw new InvalidArgumentException('Chart asset URL is empty or contains whitespace/control characters.');
        }

        if (! str_starts_with($url, '//')) {
            // A scheme is any leading "name:" before the first /, ? or #.
            if (preg_match('/^([^\/?#]*):/', $url, $matches)) {
                $scheme = strtolower($matches[1]);

                if (! in_array($scheme, self::ASSET_SCHEMES, true)) {
                    throw new InvalidArgumentException("Chart asset URL scheme [{$scheme}] is not allowed.");
                }
            }
        }

        return self::attr($url);
    }
}
