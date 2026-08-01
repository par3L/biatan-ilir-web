<?php

declare(strict_types=1);

namespace App\Services;

use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Renders the verification QR printed on every issued letter (SRS F-08.5).
 *
 * SVG keeps the letter crisp at any print size and needs no image extension
 * on the server.
 */
final class QrCode
{
    /**
     * Inline SVG markup for the given payload.
     */
    public function svg(string $content, int $size = 160): string
    {
        $writer = new Writer(
            new ImageRenderer(
                new RendererStyle($size, 1),
                new SvgImageBackEnd,
            ),
        );

        $svg = $writer->writeString($content, Encoder::DEFAULT_BYTE_MODE_ECODING, null);

        // Drop the XML prolog so the markup can be inlined in an HTML document.
        return trim(preg_replace('/<\?xml[^>]*\?>\s*/', '', $svg) ?? $svg);
    }

    /**
     * Base64 data URI, for contexts where inline markup is impractical.
     */
    public function dataUri(string $content, int $size = 160): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->svg($content, $size));
    }
}
