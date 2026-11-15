<?php
/**
 * includes/calendar_pdf.php
 * A deliberately small, dependency-free PDF writer for the public school
 * calendar download. It uses the PDF core Helvetica fonts, so no font files
 * or Composer packages are required. Output is plain text laid out in a
 * single column with automatic pagination.
 *
 * This is not a general-purpose PDF library: it only knows how to draw text,
 * rules and shaded bands on A4 pages.
 */

class CalPdfDoc
{
    private const W = 595.28; // A4 points
    private const H = 841.89;
    private const MARGIN = 46.0;
    private const BOTTOM = 58.0;

    /** @var array<int, array{lines: array<int, array>, y: float}> */
    private array $pages = [];
    private int $pageIndex = -1;

    public function __construct(private string $title = 'School Calendar')
    {
        $this->addPage();
    }

    private function addPage(): void
    {
        $this->pages[] = ['lines' => [], 'y' => self::H - self::MARGIN];
        $this->pageIndex = count($this->pages) - 1;
    }

    private function y(): float
    {
        return $this->pages[$this->pageIndex]['y'];
    }

    private function setY(float $y): void
    {
        $this->pages[$this->pageIndex]['y'] = $y;
    }

    public function ensureSpace(float $needed = 18.0): void
    {
        if ($this->y() - $needed < self::BOTTOM) {
            $this->addPage();
        }
    }

    public function space(float $points = 8.0): void
    {
        $this->setY($this->y() - $points);
    }

    public function text(float $size, string $text, bool $bold = false): void
    {
        $this->ensureSpace($size + 4);
        $this->pages[$this->pageIndex]['lines'][] = ['t' => 'text', 'x' => self::MARGIN, 'y' => $this->y(), 'size' => $size, 'bold' => $bold, 'text' => $text];
        $this->setY($this->y() - ($size + 4.2));
    }

    public function band(float $height, string $hexColor, ?string $text = null): void
    {
        $this->ensureSpace($height + 8);
        $y = $this->y();
        $this->pages[$this->pageIndex]['lines'][] = ['t' => 'band', 'x' => self::MARGIN, 'y' => $y, 'w' => self::W - (self::MARGIN * 2), 'h' => $height, 'color' => $hexColor];
        if ($text !== null) {
            $this->pages[$this->pageIndex]['lines'][] = [
                't' => 'text', 'x' => self::MARGIN + 8, 'y' => $y - $height + 6.5,
                'size' => 11, 'bold' => true, 'text' => $text, 'color' => 'FFFFFF',
            ];
        }
        $this->setY($y - $height - 8);
    }

    public function rule(): void
    {
        $this->ensureSpace(8);
        $y = $this->y();
        $this->pages[$this->pageIndex]['lines'][] = ['t' => 'rule', 'x1' => self::MARGIN, 'y1' => $y, 'x2' => self::W - self::MARGIN, 'y2' => $y];
        $this->setY($y - 8);
    }

    /**
     * Write wrapped paragraphs.
     */
    public function paragraph(string $text, float $size = 9.5, bool $bold = false, int $maxChars = 96): void
    {
        foreach ($this->wrap($text, $maxChars) as $line) {
            $this->ensureSpace($size + 5);
            $this->text($size, $line, $bold);
        }
    }

    /** @return array<int, string> */
    private function wrap(string $text, int $maxChars): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        if ($text === '') {
            return [''];
        }
        $out = [];
        foreach (explode("\n", $text) as $para) {
            $words = preg_split('/\s+/', $para) ?: [];
            $line = '';
            foreach ($words as $word) {
                $candidate = $line === '' ? $word : $line . ' ' . $word;
                if (mb_strlen($candidate) > $maxChars && $line !== '') {
                    $out[] = $line;
                    $line = $word;
                } else {
                    $line = $candidate;
                }
            }
            $out[] = $line;
        }
        return $out;
    }

    private function encode(string $text): string
    {
        $text = str_replace(
            ["\u{2014}", "\u{2013}", "\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}", "\u{00B7}", "\u{00A0}", "\u{2022}"],
            ['-', '-', "'", "'", '"', '"', '-', ' ', '*'],
            $text
        );
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
            if ($converted !== false) {
                $text = $converted;
            }
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return [0, 0, 0];
        }
        return [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];
    }

    private function footer(int $page, int $total): string
    {
        $left = 'Generated ' . date('d M Y H:i');
        $right = $this->title . '  |  Page ' . $page . ' of ' . $total;
        $y = 34.0;
        $out = 'BT /F1 8 Tf 0.4 0.4 0.4 rg 1 0 0 1 ' . self::MARGIN . ' ' . $y . ' Tm (' . $this->encode($left) . ') Tj ET' . "\n";
        $approx = self::W - self::MARGIN - (strlen($right) * 3.9);
        $out .= 'BT /F1 8 Tf 0.4 0.4 0.4 rg 1 0 0 1 ' . max(self::MARGIN, $approx) . ' ' . $y . ' Tm (' . $this->encode($right) . ') Tj ET' . "\n";
        return $out;
    }

    private function pageStream(int $index, int $total): string
    {
        $out = '';
        foreach ($this->pages[$index]['lines'] as $item) {
            if ($item['t'] === 'text') {
                $color = isset($item['color']) ? self::rgb($item['color']) : [0.08, 0.13, 0.11];
                $out .= sprintf(
                    "BT /%s %.1f Tf %.3f %.3f %.3f rg 1 0 0 1 %.2f %.2f Tm (%s) Tj ET\n",
                    $item['bold'] ? 'F2' : 'F1',
                    $item['size'],
                    $color[0], $color[1], $color[2],
                    $item['x'], $item['y'],
                    $this->encode($item['text'])
                );
            } elseif ($item['t'] === 'band') {
                $color = self::rgb($item['color']);
                $out .= sprintf(
                    "%.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f\n",
                    $color[0], $color[1], $color[2],
                    $item['x'], $item['y'] - $item['h'], $item['w'], $item['h']
                );
                // Keep subsequent text readable: reset to dark grey.
                $out .= "0.08 0.13 0.11 rg\n";
            } elseif ($item['t'] === 'rule') {
                $out .= "0.78 0.80 0.79 RG 0.7 w " . $item['x1'] . ' ' . $item['y1'] . ' m ' . $item['x2'] . ' ' . $item['y2'] . " l S\n";
            }
        }
        $out .= $this->footer($index + 1, $total);
        return $out;
    }

    public function output(): string
    {
        $total = count($this->pages);
        $objects = [];
        // Object 1: Catalog, 2: Pages tree, 3..: pages and streams, last two: fonts.
        $pageObjectStart = 3;
        $fontRegular = $pageObjectStart + ($total * 2);
        $fontBold = $fontRegular + 1;

        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $kids = [];
        for ($i = 0; $i < $total; $i++) {
            $kids[] = (string) ($pageObjectStart + ($i * 2)) . ' 0 R';
        }
        $objects[2] = '<< /Type /Pages /Count ' . $total . ' /Kids [' . implode(' ', $kids) . '] >>';

        foreach ($this->pages as $i => $page) {
            $pageObj = $pageObjectStart + ($i * 2);
            $streamObj = $pageObj + 1;
            $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::W . ' ' . self::H . '] '
                . '/Resources << /Font << /F1 ' . $fontRegular . ' 0 R /F2 ' . $fontBold . ' 0 R >> >> '
                . '/Contents ' . $streamObj . ' 0 R >>';
            $stream = $this->pageStream($i, $total);
            $objects[$streamObj] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
        }
        $objects[$fontRegular] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[$fontBold] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = $fontBold;
        $pdf .= 'xref' . "\n0 " . ($max + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
        return $pdf;
    }
}
