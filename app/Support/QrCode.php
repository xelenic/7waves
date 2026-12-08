<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCode
{
    /**
     * Render the given URL as inline SVG markup.
     */
    public static function svg(string $url): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(320, 2), new SvgImageBackEnd));

        $svg = $writer->writeString($url, ecLevel: ErrorCorrectionLevel::M());

        return trim(substr($svg, strpos($svg, '<svg')));
    }
}
