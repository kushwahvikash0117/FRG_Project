<?php
declare(strict_types=1);

namespace APAR;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use RuntimeException;

final class LatexExporter
{
    /**
     * Escape plain text for LaTeX.
     * All replacements happen in one pass so generated LaTeX
     * commands are not escaped a second time.
     */
    private function escape(string $value): string
    {
        $value = html_entity_decode(
            $value,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        $value = str_replace(
            ["\r\n", "\r", "\u{00A0}"],
            ["\n", "\n", ' '],
            $value
        );

        $map = [
            '\\' => '\\textbackslash{}',
            '&'  => '\\&',
            '%'  => '\\%',
            '$'  => '\\$',
            '#'  => '\\#',
            '_'  => '\\_',
            '{'  => '\\{',
            '}'  => '\\}',
            '~'  => '\\textasciitilde{}',
            '^'  => '\\textasciicircum{}',

            '—' => '---',
            '–' => '--',
            '−' => '-',
            '’' => "'",
            '‘' => "'",
            '“' => '``',
            '”' => "''",
            '…' => '\\ldots{}',
            '×' => '\\ensuremath{\\times}',
            '÷' => '\\ensuremath{\\div}',
            '≥' => '\\ensuremath{\\geq}',
            '≤' => '\\ensuremath{\\leq}',
            '₹' => 'INR ',
            '•' => '\\textbullet{} '
        ];

        $value = strtr($value, $map);

        return str_replace(
            "\n",
            '\\newline{} ',
            $value
        );
    }

    private function plainText(DOMNode $node): string
    {
        $out = '';

        foreach ($node->childNodes as $child) {

            if (
                $child instanceof DOMElement &&
                strtolower($child->tagName) === 'br'
            ) {
                $out .= "\n";

            } elseif ($child instanceof DOMText) {
                $out .= $child->nodeValue ?? '';

            } else {
                $out .= $this->plainText($child);
            }
        }

        $out = preg_replace('/[\t ]+/u', ' ', $out) ?? $out;
        $out = preg_replace('/ *\n */u', "\n", $out) ?? $out;

        return trim($out);
    }

    private function cellText(DOMElement $cell): string
    {
        $text = $this->plainText($cell);

        if ($text === '') {
            return '';
        }

        if (
            preg_match(
                '~https?://[^\s<>]+~u',
                $text,
                $match,
                PREG_OFFSET_CAPTURE
            )
        ) {
            $rawUrl = $match[0][0];
            $offset = $match[0][1];

            $url = rtrim($rawUrl, '.,;:)');
            $trailing = substr($rawUrl, strlen($url));

            $before = substr($text, 0, $offset);
            $after = substr(
                $text,
                $offset + strlen($rawUrl)
            );

            $safeUrl = str_replace(
                ['{', '}', "\n", "\r"],
                '',
                $url
            );

            return $this->escape($before)
                . '\\url{' . $safeUrl . '}'
                . $this->escape($trailing . $after);
        }

        return $this->escape($text);
    }

    /**
     * Collect table rows without accidentally counting nested cells.
     */
    private function collectRows(DOMElement $table): array
    {
        $rows = [];

        foreach ($table->getElementsByTagName('tr') as $tr) {

            $cells = [];

            foreach ($tr->childNodes as $child) {

                if (!$child instanceof DOMElement) {
                    continue;
                }

                $tag = strtolower($child->tagName);

                if (!in_array($tag, ['th', 'td'], true)) {
                    continue;
                }

                $cells[] = [
                    'text' => $this->plainText($child),
                    'latex' => $this->cellText($child),
                    'span' => max(
                        1,
                        (int)($child->getAttribute('colspan') ?: 1)
                    ),
                    'header' => $tag === 'th'
                ];
            }

            if (!$cells) {
                continue;
            }

            $inHead = false;

            for (
                $parent = $tr->parentNode;
                $parent instanceof DOMNode && $parent !== $table;
                $parent = $parent->parentNode
            ) {
                if (
                    $parent instanceof DOMElement &&
                    strtolower($parent->tagName) === 'thead'
                ) {
                    $inHead = true;
                    break;
                }
            }

            $rows[] = [
                'cells' => $cells,
                'thead' => $inHead
            ];
        }

        return $rows;
    }

    /**
     * Calculate column widths from the table contents.
     */
    private function calculateWidths(
        array $rows,
        int $columnCount
    ): array {

        $weights = array_fill(0, $columnCount, 1.0);

        foreach ($rows as $row) {

            $column = 0;

            foreach ($row['cells'] as $cell) {

                $span = $cell['span'];

                $length = preg_match_all(
                    '/./us',
                    $cell['text']
                );

                if ($length === false) {
                    $length = strlen($cell['text']);
                }

                $weight = max(
                    1.0,
                    min(3.0, 0.8 + ($length / 24.0))
                );

                $share = $weight / $span;

                for (
                    $i = 0;
                    $i < $span && ($column + $i) < $columnCount;
                    $i++
                ) {
                    $weights[$column + $i] = max(
                        $weights[$column + $i],
                        $share
                    );
                }

                $column += $span;
            }
        }

        $total = array_sum($weights);

        // Leave room for cell padding and vertical borders.
        $usableWidth = max(
            0.80,
            0.94 - ($columnCount * 0.002)
        );

        return array_map(
            static fn(float $weight): float =>
                ($weight / $total) * $usableWidth,
            $weights
        );
    }

    /**
     * Render one table row, including colspan cells.
     */
    private function renderRow(
        array $cells,
        array $widths,
        int $columnCount
    ): string {

        $parts = [];
        $column = 0;

        foreach ($cells as $cell) {

            $span = $cell['span'];
            $content = $cell['latex'];

            if ($cell['header']) {
                $content = '\\textbf{' . $content . '}';
            }

            if ($span > 1) {

                $spanWidth = 0.0;

                for (
                    $i = $column;
                    $i < min(count($widths), $column + $span);
                    $i++
                ) {
                    $spanWidth += $widths[$i];
                }

                $content =
                    '\\multicolumn{' . $span . '}' .
                    '{|>{\\raggedright\\arraybackslash}p{' .
                    number_format($spanWidth, 5, '.', '') .
                    '\\linewidth}|}{' .
                    $content .
                    '}';
            }

            $parts[] = $content;
            $column += $span;
        }

        while ($column < $columnCount) {
            $parts[] = '';
            $column++;
        }

        return implode(' & ', $parts) . " \\\\\n";
    }

    /**
     * Convert an HTML table into a fixed-width longtable.
     */
    private function renderTable(DOMElement $table): string
    {
        $rows = $this->collectRows($table);

        if (!$rows) {
            return '';
        }

        $columnCount = 1;

        foreach ($rows as $row) {

            $rowColumns = 0;

            foreach ($row['cells'] as $cell) {
                $rowColumns += $cell['span'];
            }

            $columnCount = max(
                $columnCount,
                $rowColumns
            );
        }

        $widths = $this->calculateWidths(
            $rows,
            $columnCount
        );

        $specification = '@{}';

        foreach ($widths as $width) {

            $specification .=
                '|>{\\raggedright\\arraybackslash\\hspace{0pt}}p{' .
                number_format($width, 5, '.', '') .
                '\\linewidth}';
        }

        $specification .= '|@{}';

        $headerRows = array_values(
            array_filter(
                $rows,
                static fn(array $row): bool => $row['thead']
            )
        );

        $bodyRows = array_values(
            array_filter(
                $rows,
                static fn(array $row): bool => !$row['thead']
            )
        );

        $out = "\n\\begingroup\n";

        $out .= "\\fontsize{6.8}{8.2}\\selectfont\n";
        $out .= "\\setlength{\\tabcolsep}{1pt}\n";
        $out .= "\\renewcommand{\\arraystretch}{1.16}\n";
        $out .= "\\setlength{\\LTleft}{0pt}\n";
        $out .= "\\setlength{\\LTright}{0pt}\n";

        // Correct longtable syntax: column specification is in braces.
        $out .= "\\begin{longtable}{" . $specification . "}\n";

        // First-page table heading.
        if ($headerRows) {

            foreach ($headerRows as $headerRow) {
                $out .= $this->renderRow(
                    $headerRow['cells'],
                    $widths,
                    $columnCount
                );
            }

            $out .= "\\hline\n";
            $out .= "\\endfirsthead\n";

            // Repeat the heading on subsequent pages.
            foreach ($headerRows as $headerRow) {
                $out .= $this->renderRow(
                    $headerRow['cells'],
                    $widths,
                    $columnCount
                );
            }

            $out .= "\\hline\n";
            $out .= "\\endhead\n";
        }

        foreach ($bodyRows as $bodyRow) {

            $out .= $this->renderRow(
                $bodyRow['cells'],
                $widths,
                $columnCount
            );

            $out .= "\\hline\n";
        }

        $out .= "\\end{longtable}\n";
        $out .= "\\endgroup\n";
        $out .= "\\vspace{3pt}\n";

        return $out;
    }

    /**
     * Convert HTML elements to LaTeX.
     */
    private function renderNode(DOMNode $node): string
    {
        if ($node instanceof DOMText) {

            $text = trim($node->nodeValue ?? '');

            return $text === ''
                ? ''
                : $this->escape($text) . ' ';
        }

        if (!$node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);

        if ($tag === 'table') {
            return $this->renderTable($node);
        }

        if ($tag === 'h1') {

            return "\n\\begin{center}{\\bfseries\\fontsize{13}{15}\\selectfont "
                . $this->escape($this->plainText($node))
                . "}\\end{center}\n";
        }

        if ($tag === 'h2') {

            return "\n\\begin{center}{\\large\\bfseries "
                . $this->escape($this->plainText($node))
                . "}\\end{center}\n";
        }

        if ($tag === 'h3') {

            return "\n\\vspace{7pt}\\noindent\\textbf{\\large "
                . $this->escape($this->plainText($node))
                . "}\\par\\vspace{3pt}\n";
        }

        if ($tag === 'h4') {

            return "\n\\vspace{5pt}\\noindent\\textbf{"
                . $this->escape($this->plainText($node))
                . "}\\par\\vspace{2pt}\n";
        }

        if ($tag === 'p') {

            $text = $this->plainText($node);

            return $text === ''
                ? ''
                : $this->escape($text) . "\\par\\smallskip\n";
        }

        if ($tag === 'br') {
            return "\\newline{}\n";
        }

        if (in_array($tag, ['strong', 'b'], true)) {

            return '\\textbf{' .
                $this->escape($this->plainText($node)) .
                '}';
        }

        if (in_array($tag, ['em', 'i'], true)) {

            return '\\textit{' .
                $this->escape($this->plainText($node)) .
                '}';
        }

        if ($tag === 'a') {

            $href = trim($node->getAttribute('href'));
            $label = $this->plainText($node);

            if (filter_var($href, FILTER_VALIDATE_URL)) {

                $safeHref = str_replace(
                    ['{', '}', "\n", "\r"],
                    '',
                    $href
                );

                return '\\href{' .
                    $safeHref .
                    '}{' .
                    $this->escape($label) .
                    '}';
            }

            return $this->escape($label);
        }

        if ($tag === 'li') {

            return '\\item ' .
                $this->escape($this->plainText($node)) .
                "\n";
        }

        if ($tag === 'ul' || $tag === 'ol') {

            $environment = $tag === 'ul'
                ? 'itemize'
                : 'enumerate';

            $out = "\n\\begin{" . $environment . "}\n";

            foreach ($node->childNodes as $child) {
                $out .= $this->renderNode($child);
            }

            return $out . "\\end{" . $environment . "}\n";
        }

        // Generic wrappers: article, header, section, div, etc.
        $out = '';

        foreach ($node->childNodes as $child) {
            $out .= $this->renderNode($child);
        }

        return $out;
    }

    /**
     * Main entry point called by ReportRenderer.
     */
    public function render(string $html): string
    {
        if (!class_exists(DOMDocument::class)) {

            throw new RuntimeException(
                'PHP DOM extension is required for LaTeX export. ' .
                'Enable extension=dom in php.ini.'
            );
        }

        $dom = new DOMDocument('1.0', 'UTF-8');

        $previous = libxml_use_internal_errors(true);

        try {

            $loaded = $dom->loadHTML(
                '<?xml encoding="UTF-8"><html><body>' .
                $html .
                '</body></html>',
                LIBXML_NONET | LIBXML_COMPACT
            );

            if (!$loaded) {
                throw new RuntimeException(
                    'Unable to parse APAR HTML for LaTeX export.'
                );
            }

        } finally {

            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $body = $dom->getElementsByTagName('body')->item(0);

        if (!$body) {

            throw new RuntimeException(
                'APAR HTML body was not found.'
            );
        }

        $content = '';

        foreach ($body->childNodes as $child) {
            $content .= $this->renderNode($child);
        }

        $preamble = <<<'LATEX'
\documentclass[10pt,a4paper]{article}
\usepackage[a4paper,top=1.55cm,bottom=1.65cm,left=1.5cm,right=1.5cm,includefoot]{geometry}
\usepackage[T1]{fontenc}
\usepackage[utf8]{inputenc}
\usepackage{newtxtext,newtxmath}
\usepackage{longtable,array,ragged2e}
\usepackage[hidelinks]{hyperref}
\usepackage{xurl}
\usepackage{fancyhdr}
\pagestyle{fancy}
\fancyhf{}
\fancyfoot[C]{\thepage}
\renewcommand{\headrulewidth}{0pt}
\renewcommand{\footrulewidth}{0pt}
\setlength{\parindent}{0pt}
\setlength{\parskip}{2pt}
\setlength{\LTpre}{3pt}
\setlength{\LTpost}{5pt}
\setlength{\emergencystretch}{3em}
\setlength{\arrayrulewidth}{0.4pt}
\setlength{\tabcolsep}{1pt}
\renewcommand{\arraystretch}{1.16}
\sloppy
\raggedbottom
\begin{document}
LATEX;

        return $preamble
            . "\n"
            . $content
            . "\n\\end{document}\n";
    }
}
