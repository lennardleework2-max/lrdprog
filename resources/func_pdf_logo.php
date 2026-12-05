<?php
// RYU logo in the top-right corner of every page of an ezpdf report.
// Call right after creating $pdf (before anything is drawn) so the logo lands on page 1 and every page after it.
function pdf_add_logo($pdf)
{
    $file = __DIR__ . '/../images/ryu_pdf.jpg';

    // tab_ezpdf is the plain-text/Excel export - no images there
    if ($pdf instanceof tab_ezpdf || !is_file($file)) {
        return;
    }

    $size  = 45; // points, same on every report
    $top   = 15; // gap from the top edge
    $right = 22; // gap from the right edge (landscape report lines end at x=770)

    $x = $pdf->ez['pageWidth'] - $right - $size;
    $y = $pdf->ez['pageHeight'] - $top - $size;

    $logo = $pdf->openObject();
    $pdf->addJpegFromFile($file, $x, $y, $size, $size);
    $pdf->closeObject();
    $pdf->addObject($logo, 'all');
}
