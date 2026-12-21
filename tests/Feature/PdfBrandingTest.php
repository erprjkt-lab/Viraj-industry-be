<?php

namespace Tests\Feature;

use App\Models\CompanyInfo;
use App\Support\FullPagePdf;
use Barryvdh\DomPDF\PDF;
use Tests\TestCase;

class PdfBrandingTest extends TestCase
{
    public function test_logo_falls_back_to_the_bundled_virat_logo(): void
    {
        $expected = 'data:image/png;base64,' . base64_encode(file_get_contents(resource_path(CompanyInfo::DEFAULT_LOGO)));

        // Nothing uploaded.
        $this->assertSame($expected, (new CompanyInfo(['name' => 'X']))->logoDataUri());

        // Uploaded once, but the file isn't on this server.
        $missing = new CompanyInfo(['name' => 'X', 'logo_path' => 'company/missing-' . uniqid() . '.png']);
        $this->assertSame($expected, $missing->logoDataUri());
    }

    public function test_filler_grows_to_the_bottom_of_a_single_page(): void
    {
        $heights = [];
        $pdf = FullPagePdf::make(function (int $h) use (&$heights) {
            $pdf = app('dompdf.wrapper')->loadHTML("<p>Header</p><div style=\"height: {$h}px\"></div><p>Footer</p>");
            $heights[spl_object_id($pdf)] = $h;

            return $pdf;
        });

        $this->assertSame(1, $this->pages($pdf));
        // An A4 page holds roughly 1000px of content; the filler should take most of it.
        $this->assertGreaterThan(800, $heights[spl_object_id($pdf)]);
    }

    public function test_a_document_longer_than_a_page_gets_no_filler(): void
    {
        $heights = [];
        $long = str_repeat('<p>Line</p>', 200);
        $pdf = FullPagePdf::make(function (int $h) use (&$heights, $long) {
            $heights[] = $h;

            return app('dompdf.wrapper')->loadHTML($long . "<div style=\"height: {$h}px\"></div>");
        });

        $this->assertSame([0], $heights);
        $this->assertGreaterThan(1, $this->pages($pdf));
    }

    private function pages(PDF $pdf): int
    {
        return $pdf->getDomPDF()->getCanvas()->get_page_count();
    }
}
