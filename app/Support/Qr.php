<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class Qr
{
    /** Hasilkan QR sebagai data-URI SVG untuk disematkan di <img>/inline. */
    public static function svg(string $isi, int $ukuran = 120): string
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle($ukuran, 1),
            new SvgImageBackEnd
        ));

        return $writer->writeString($isi);
    }
}
