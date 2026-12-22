<?php
declare(strict_types=1);

namespace APAR;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

final class PdfExporter
{
    public function render(string $html, string $css = ''): string
    {
        if (!class_exists(Dompdf::class)) {
            throw new RuntimeException(
                'Dompdf is not installed. Run composer install from the project root.'
            );
        }

        // Remove external CSS imports and external resource URLs.
        $css = preg_replace(
            '~@import\s+[^;]+;~i',
            '',
            $css
        ) ?? $css;

        $css = preg_replace(
            '~url\(\s*[\'"]?(?!data:)[^)]*\)~i',
            'none',
            $css
        ) ?? $css;

        /*
         * IMPORTANT:
         * Horizontal margins are enforced through pdf-content.
         * This prevents the report tables from extending to page edges.
         */

        $printCss = <<<'CSS'

@page {
    size: A4 portrait;
    margin: 12mm 0mm 16mm 0mm;
}

html,
body {
    margin: 0 !important;
    padding: 0 !important;
    width: 100% !important;
    background: #ffffff !important;
    color: #000000 !important;
    font-family: "DejaVu Serif", serif !important;
    font-size: 8pt !important;
    line-height: 1.25 !important;
}

* {
    box-sizing: border-box;
    box-shadow: none !important;
    text-shadow: none !important;
}

.pdf-content {
    display: block !important;
    width: auto !important;
    margin-left: 16mm !important;
    margin-right: 16mm !important;
    padding: 0 !important;
    background: #ffffff !important;
}

.report,
.apar-form,
article {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    border: none !important;
    background: #ffffff !important;
    color: #000000 !important;
}

.form-header {
    display: block !important;
    width: 100% !important;
    text-align: center !important;
    margin: 0 0 12pt 0 !important;
    padding: 0 !important;
}

.form-header h1 {
    width: 100% !important;
    font-size: 12pt !important;
    font-weight: bold !important;
    text-align: center !important;
    line-height: 1.2 !important;
    margin: 0 0 4pt 0 !important;
    padding: 0 !important;
}

.form-header h2 {
    font-size: 10pt !important;
    font-weight: bold !important;
    text-align: center !important;
    text-decoration: underline !important;
    margin: 0 0 10pt 0 !important;
    padding: 0 !important;
}

.form-header p {
    text-align: left !important;
    font-size: 8pt !important;
    line-height: 1.25 !important;
    margin: 3pt 0 !important;
}

h3 {
    font-size: 10pt !important;
    font-weight: bold !important;
    line-height: 1.25 !important;
    margin: 13pt 0 7pt 0 !important;
    padding: 0 0 3pt 0 !important;
    border: none !important;
    page-break-after: avoid !important;
}

h4 {
    font-size: 8.5pt !important;
    font-weight: bold !important;
    line-height: 1.2 !important;
    margin: 9pt 0 5pt 0 !important;
    padding: 0 !important;
    page-break-after: avoid !important;
}

p {
    font-size: 7.8pt !important;
    line-height: 1.25 !important;
    margin: 4pt 0 6pt 0 !important;
    padding: 0 !important;
}

.form-note {
    font-size: 7.3pt !important;
    line-height: 1.25 !important;
    margin: 4pt 0 7pt 0 !important;
}

.table-wrap {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 4pt 0 8pt 0 !important;
    padding: 0 !important;
    overflow: visible !important;
}

table {
    width: 100% !important;
    max-width: 100% !important;
    border-collapse: collapse !important;
    border-spacing: 0 !important;
    table-layout: fixed !important;
    margin: 0 !important;
    padding: 0 !important;
    font-family: "DejaVu Serif", serif !important;
    font-size: 7pt !important;
    line-height: 1.2 !important;
    color: #000000 !important;
    background: #ffffff !important;
    page-break-inside: auto !important;
}

thead {
    display: table-header-group !important;
}

tfoot {
    display: table-footer-group !important;
}

tbody {
    background: #ffffff !important;
}

tr {
    background: #ffffff !important;
    page-break-inside: avoid !important;
    page-break-after: auto !important;
}

th,
td {
    border: 0.55pt solid #555555 !important;
    background: #ffffff !important;
    color: #000000 !important;
    padding: 4pt 3pt !important;
    vertical-align: top !important;
    text-align: left !important;
    white-space: normal !important;
    overflow-wrap: break-word !important;
    word-wrap: break-word !important;
    word-break: normal !important;
}

th {
    font-weight: bold !important;
    vertical-align: middle !important;
    border-top: 0.8pt solid #000000 !important;
    border-bottom: 0.8pt solid #000000 !important;
}

td.empty {
    text-align: center !important;
    font-style: italic !important;
    padding: 6pt 3pt !important;
}

.written-response {
    min-height: 25pt !important;
    border: none !important;
    border-bottom: 0.55pt solid #777777 !important;
    padding: 5pt 2pt !important;
    margin: 4pt 0 8pt 0 !important;
    font-size: 8pt !important;
    line-height: 1.3 !important;
}

.blank-space {
    min-height: 32pt !important;
}

.sign {
    margin: 12pt 0 8pt 0 !important;
    text-align: right !important;
    font-size: 7.8pt !important;
}

.director {
    margin: 18pt 0 0 0 !important;
    text-align: right !important;
    font-size: 8pt !important;
    font-weight: bold !important;
}

section {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    page-break-inside: auto !important;
}

a {
    color: #000000 !important;
    text-decoration: none !important;
    overflow-wrap: break-word !important;
}

CSS;

        // Wrap the report in a dedicated horizontal-margin container.
        $document = '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Faculty Performance Appraisal Performa (APAR)</title>
<style>
' . $css . '
' . $printCss . '
</style>
</head>
<body>
<div class="pdf-content">
' . $html . '
</div>
</body>
</html>';

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Serif');
        $options->set('dpi', 96);
        $options->set('fontSubsetting', true);
        $options->set('defaultMediaType', 'print');

        $pdf = new Dompdf($options);

        $pdf->loadHtml($document, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        // Page numbers at bottom centre.
        $canvas = $pdf->getCanvas();

        $font = $pdf->getFontMetrics()->getFont(
            'DejaVu Serif',
            'normal'
        );

        if ($font !== null) {
            $canvas->page_text(
                $canvas->get_width() / 2 - 10,
                $canvas->get_height() - 22,
                '{PAGE_NUM}',
                $font,
                8,
                [0, 0, 0]
            );
        }

        $output = $pdf->output();

        if (
            !is_string($output) ||
            strlen($output) < 500 ||
            substr($output, 0, 4) !== '%PDF'
        ) {
            throw new RuntimeException(
                'PDF generation failed: Invalid PDF output.'
            );
        }

        return $output;
    }
}
