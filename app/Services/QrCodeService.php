<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

class QrCodeService
{
    // dompdf can only embed raster/SVG via <img src>, so every tag QR is
    // rendered to a PNG data URI at request time rather than referencing
    // a stored file — the payload (job card no., tag id, etc.) varies per
    // print and is cheap enough to regenerate each time.
    public function dataUri(string $value): string
    {
        $result = Builder::create()
            ->writer(new PngWriter())
            ->data($value)
            ->size(300)
            ->margin(10)
            ->build();

        return $result->getDataUri();
    }
}
