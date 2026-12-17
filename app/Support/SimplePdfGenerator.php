<?php

namespace App\Support;

/**
 * Generador nativo de documentos PDF 1.4 sin dependencias externas.
 * Produce archivos PDF válidos con encabezados, subtítulos y líneas tabulares multipágina.
 */
class SimplePdfGenerator
{
    public static function generate(string $title, string $subtitle, array $headers, array $rows): string
    {
        $lines = [];
        $lines[] = ['text' => $title, 'size' => 14, 'bold' => true];
        $lines[] = ['text' => $subtitle, 'size' => 9, 'bold' => false];
        $lines[] = ['text' => str_repeat('-', 96), 'size' => 8, 'bold' => false];

        if (!empty($headers)) {
            $lines[] = ['text' => implode(' | ', array_map([self::class, 'cleanCell'], $headers)), 'size' => 8.5, 'bold' => true];
            $lines[] = ['text' => str_repeat('-', 96), 'size' => 8, 'bold' => false];
        }

        if (empty($rows)) {
            $lines[] = ['text' => 'No se encontraron registros para los criterios seleccionados.', 'size' => 9, 'bold' => false];
        } else {
            foreach ($rows as $row) {
                $rowText = implode(' | ', array_map([self::class, 'cleanCell'], $row));
                foreach (self::wrapText($rowText, 98) as $wrapped) {
                    $lines[] = ['text' => $wrapped, 'size' => 8, 'bold' => false];
                }
            }
        }

        $pages = array_chunk($lines, 46);
        if (empty($pages)) {
            $pages = [[['text' => $title, 'size' => 14, 'bold' => true]]];
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pageObjIds = [];
        $nextId = 5;

        foreach ($pages as $pageIndex => $pageLines) {
            $contentStream = "BT\n";
            $y = 755;
            foreach ($pageLines as $line) {
                $font = $line['bold'] ? '/F2' : '/F1';
                $size = $line['size'];
                $escaped = self::escapePdfText($line['text']);
                $contentStream .= sprintf("%s %.1f Tf 42 %.1f Td (%s) Tj T*\n", $font, $size, $y, $escaped);
                $y = 0; // T* advances relative; reset below with absolute Tm
                break;
            }

            // Construir posicionamiento absoluto por línea para máxima compatibilidad en cualquier visor PDF
            $contentStream = "BT\n";
            $yPos = 755.0;
            foreach ($pageLines as $line) {
                $font = $line['bold'] ? '/F2' : '/F1';
                $size = (float) $line['size'];
                $escaped = self::escapePdfText($line['text']);
                $contentStream .= sprintf("%s %.1f Tf 1 0 0 1 40 %.1f Tm (%s) Tj\n", $font, $size, $yPos, $escaped);
                $yPos -= ($size >= 13 ? 20.0 : 14.5);
            }
            $footerText = self::escapePdfText(sprintf('Pagina %d de %d · SGLTI', $pageIndex + 1, count($pages)));
            $contentStream .= sprintf("/F1 8.0 Tf 1 0 0 1 40 32 Tm (%s) Tj\n", $footerText);
            $contentStream .= "ET\n";

            $streamObjId = $nextId++;
            $pageObjId = $nextId++;
            $pageObjIds[] = $pageObjId;

            $objects[$streamObjId] = "<< /Length " . strlen($contentStream) . " >>\nstream\n" . $contentStream . "endstream";
            $objects[$pageObjId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$streamObjId} 0 R >>";
        }

        $kidsStr = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageObjIds));
        $objects[2] = "<< /Type /Pages /Kids [ {$kidsStr} ] /Count " . count($pageObjIds) . " >>";

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $totalObjs = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjs}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjs; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= "trailer\n<< /Size {$totalObjs} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }

    private static function cleanCell(mixed $val): string
    {
        $str = preg_replace('/\s+/u', ' ', trim((string) ($val ?? '')));
        return mb_strlen($str) > 36 ? mb_substr($str, 0, 35) . '...' : $str;
    }

    private static function wrapText(string $text, int $maxLen): array
    {
        if (mb_strlen($text) <= $maxLen) {
            return [$text];
        }
        $out = [];
        while (mb_strlen($text) > $maxLen) {
            $out[] = mb_substr($text, 0, $maxLen);
            $text = mb_substr($text, $maxLen);
        }
        if ($text !== '') {
            $out[] = $text;
        }
        return $out;
    }

    private static function escapePdfText(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? $text;
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }
}
