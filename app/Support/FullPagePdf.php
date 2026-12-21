<?php

namespace App\Support;

use Barryvdh\DomPDF\PDF;

/**
 * Stretches a one-page document to the bottom of its page.
 *
 * The view grows by a blank "filler" of the given height (e.g. an empty row
 * in its items table). Dompdf can't report how much space is left, so this
 * renders the document a few times and keeps the tallest filler that still
 * fits on one page. A document that's already longer than a page gets no
 * filler and flows over pages as normal.
 */
class FullPagePdf
{
    /** Tallest filler tried, in CSS px — more than an empty A4 page holds. */
    private const MAX_FILLER = 1200;

    /** Stop once the search is this close, in px. */
    private const PRECISION = 8;

    /**
     * @param  callable(int $fillerHeight): PDF  $make  builds a fresh, unrendered PDF
     */
    public static function make(callable $make): PDF
    {
        $empty = self::rendered($make, 0);

        if (self::pages($empty) > 1) {
            return $empty;
        }

        $best = $empty;
        $low = 0;
        $high = self::MAX_FILLER;

        while ($high - $low > self::PRECISION) {
            $mid = intdiv($low + $high, 2);
            $pdf = self::rendered($make, $mid);

            if (self::pages($pdf) === 1) {
                $best = $pdf;
                $low = $mid;
            } else {
                $high = $mid;
            }
        }

        return $best;
    }

    private static function rendered(callable $make, int $fillerHeight): PDF
    {
        $pdf = $make($fillerHeight);
        $pdf->render();

        return $pdf;
    }

    private static function pages(PDF $pdf): int
    {
        return $pdf->getDomPDF()->getCanvas()->get_page_count();
    }
}
