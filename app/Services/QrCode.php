<?php

declare(strict_types=1);

namespace App\Services;

use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * renders the verification qr printed on every issued letter (srs f-08.5).
 *
 * svg keeps the letter crisp at any print size and needs no image extension
 * on the server.
 */
final class QrCode
{
    /**
     * inline svg markup for the given payload.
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

        // drop the xml prolog so the markup can be inlined in an html document.
        return trim(preg_replace('/<\?xml[^>]*\?>\s*/', '', $svg) ?? $svg);
    }

    /**
     * base64 data uri, for contexts where inline markup is impractical.
     */
    public function dataUri(string $content, int $size = 160): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->svg($content, $size));
    }
}
