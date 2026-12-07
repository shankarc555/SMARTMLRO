<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use RuntimeException;
use ZipArchive;

final class CustomerImportSpreadsheetParser
{
    public const MAX_ROWS = 2000;
    public const MAX_COLUMNS = 40;
    public const MAX_EXPANDED_BYTES = 25_000_000;

    public function parse(string $contents, string $extension): array
    {
        return match (strtolower($extension)) {
            'csv' => $this->parseCsv($contents),
            'xlsx' => $this->parseXlsx($contents),
            default => throw new RuntimeException('Use a CSV or Excel workbook (.xlsx) file.'),
        };
    }

    private function parseCsv(string $contents): array
    {
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) throw new RuntimeException('The uploaded file could not be read.');
        fwrite($stream, $contents);
        rewind($stream);
        $firstLine = fgets($stream);
        if ($firstLine === false) throw new RuntimeException('The uploaded file is empty.');
        $delimiter = $this->detectDelimiter($firstLine);
        rewind($stream);

        $headers = fgetcsv($stream, null, $delimiter, '"', '\\');
        if (!is_array($headers)) throw new RuntimeException('The CSV header row could not be read.');
        $headers = $this->normalizeHeaders($headers);
        $rows = [];
        $line = 1;
        while (($values = fgetcsv($stream, null, $delimiter, '"', '\\')) !== false) {
            $line++;
            if ($this->rowIsBlank($values)) continue;
            if (count($rows) >= self::MAX_ROWS) throw new RuntimeException('The file exceeds the 2,000 data-row limit. Split it into smaller files.');
            if (count($values) > self::MAX_COLUMNS) throw new RuntimeException('The file exceeds the 40-column limit.');
            $rows[] = ['line' => $line, 'values' => $this->valuesByHeader($headers, $values)];
        }
        fclose($stream);
        if ($rows === []) throw new RuntimeException('The file contains a header but no customer rows.');

        return ['headers' => $headers, 'rows' => $rows];
    }

    private function parseXlsx(string $contents): array
    {
        if (!class_exists(ZipArchive::class)) throw new RuntimeException('Excel workbook support is unavailable on this server.');
        $temp = tempnam(sys_get_temp_dir(), 'smartmlro-import-');
        if ($temp === false) throw new RuntimeException('The uploaded workbook could not be processed.');
        try {
            file_put_contents($temp, $contents, LOCK_EX);
            $zip = new ZipArchive();
            if ($zip->open($temp) !== true) throw new RuntimeException('The Excel workbook is invalid or damaged.');
            try {
                if ($zip->numFiles > 1500) throw new RuntimeException('The workbook contains too many internal files.');
                $expanded = 0;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $stat = $zip->statIndex($i);
                    $expanded += (int) ($stat['size'] ?? 0);
                    if ($expanded > self::MAX_EXPANDED_BYTES) throw new RuntimeException('The expanded workbook exceeds the 25 MB processing limit.');
                }
                $workbookXml = $zip->getFromName('xl/workbook.xml');
                $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
                if ($workbookXml === false || $relsXml === false) throw new RuntimeException('The Excel workbook is missing its workbook index.');
                $workbook = $this->xml($workbookXml);
                $rels = $this->xml($relsXml);
                $w = new DOMXPath($workbook); $w->registerNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $r = new DOMXPath($workbook); $r->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $sheet = $w->query('//x:sheets/x:sheet')->item(0);
                if (!$sheet) throw new RuntimeException('The workbook has no worksheet.');
                $relationshipId = $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
                $relDoc = new DOMXPath($rels); $relDoc->registerNamespace('p', 'http://schemas.openxmlformats.org/package/2006/relationships');
                $target = null;
                foreach ($relDoc->query('//p:Relationship') as $rel) {
                    if ($rel->getAttribute('Id') === $relationshipId) { $target = $rel->getAttribute('Target'); break; }
                }
                if (!$target) throw new RuntimeException('The first worksheet could not be found.');
                $sheetPath = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . ltrim($target, '/');
                if (!preg_match('#^xl/worksheets/[^./][^/]*\.xml$#', $sheetPath)) throw new RuntimeException('The workbook worksheet path is invalid.');
                $sheetXml = $zip->getFromName($sheetPath);
                if ($sheetXml === false) throw new RuntimeException('The first worksheet could not be read.');
                $sheetDoc = $this->xml($sheetXml);
                $xp = new DOMXPath($sheetDoc); $xp->registerNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $shared = $this->sharedStrings($zip);
                $dateStyles = $this->dateStyleIndexes($zip);
                $grid = [];
                foreach ($xp->query('//x:sheetData/x:row') as $rowNode) {
                    $row = [];
                    foreach ($xp->query('./x:c', $rowNode) as $cell) {
                        $index = $this->columnIndex($cell->getAttribute('r'));
                        if ($index >= self::MAX_COLUMNS) throw new RuntimeException('The file exceeds the 40-column limit.');
                        $type = $cell->getAttribute('t');
                        $valueNode = $xp->query('./x:v', $cell)->item(0);
                        $value = $valueNode?->textContent ?? '';
                        if ($type === 's') $value = $shared[(int) $value] ?? '';
                        elseif ($type === 'inlineStr') {
                            $value = '';
                            foreach ($xp->query('.//x:is//x:t', $cell) as $part) $value .= $part->textContent;
                        }
                        elseif ($type === 'b') $value = $value === '1' ? 'TRUE' : 'FALSE';
                        elseif ($type === 'd') $value = $value !== '' ? substr($value, 0, 10) : '';
                        elseif (isset($dateStyles[(int) $cell->getAttribute('s')]) && is_numeric($value)) $value = $this->excelDate((float) $value);
                        $row[$index] = $value;
                    }
                    if (!$this->rowIsBlank($row)) {
                        $sourceRow = (int) $rowNode->getAttribute('r');
                        $grid[] = ['line' => $sourceRow > 0 ? $sourceRow : count($grid) + 1, 'values' => $row];
                    }
                    if (count($grid) > self::MAX_ROWS + 1) throw new RuntimeException('The workbook exceeds the 2,000 data-row limit. Split it into smaller files.');
                }
                if (count($grid) < 2) throw new RuntimeException('The worksheet contains a header but no customer rows.');
                $headers = $this->normalizeHeaders($grid[0]['values']);
                $rows = [];
                foreach (array_slice($grid, 1) as $row) {
                    $rows[] = ['line' => $row['line'], 'values' => $this->valuesByHeader($headers, $row['values'])];
                }
                return ['headers' => $headers, 'rows' => $rows];
            } finally {
                $zip->close();
            }
        } finally {
            @unlink($temp);
        }
    }

    private function xml(string $contents): DOMDocument
    {
        if (stripos($contents, '<!DOCTYPE') !== false || stripos($contents, '<!ENTITY') !== false) throw new RuntimeException('The workbook contains a prohibited XML declaration.');
        $doc = new DOMDocument();
        $doc->resolveExternals = false;
        $doc->substituteEntities = false;
        if (!$doc->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS)) throw new RuntimeException('The Excel workbook contains invalid XML.');
        return $doc;
    }

    private function sharedStrings(ZipArchive $zip): array
    {
        $contents = $zip->getFromName('xl/sharedStrings.xml');
        if ($contents === false) return [];
        $doc = $this->xml($contents);
        $xp = new DOMXPath($doc); $xp->registerNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $values = [];
        foreach ($xp->query('//x:si') as $item) {
            $text = '';
            foreach ($xp->query('.//x:t', $item) as $part) $text .= $part->textContent;
            $values[] = $text;
        }
        return $values;
    }

    private function dateStyleIndexes(ZipArchive $zip): array
    {
        $contents = $zip->getFromName('xl/styles.xml');
        if ($contents === false) return [];
        $doc = $this->xml($contents); $xp = new DOMXPath($doc); $xp->registerNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $formats = [];
        foreach ($xp->query('//x:numFmts/x:numFmt') as $format) $formats[(int) $format->getAttribute('numFmtId')] = $format->getAttribute('formatCode');
        $dateIds = array_fill_keys([14,15,16,17,18,19,20,21,22,45,46,47], true);
        $styles = [];
        foreach ($xp->query('//x:cellXfs/x:xf') as $index => $xf) {
            $id = (int) $xf->getAttribute('numFmtId');
            $code = strtolower(preg_replace('/"[^"]*"|\\[[^\\]]*\\]/', '', $formats[$id] ?? ''));
            if (isset($dateIds[$id]) || preg_match('/[ymd]/', $code)) $styles[$index] = true;
        }
        return $styles;
    }

    private function excelDate(float $serial): string
    {
        $days = (int) floor($serial);
        return (new \DateTimeImmutable('1899-12-30 00:00:00', new \DateTimeZone('UTC')))->modify('+' . $days . ' days')->format('Y-m-d');
    }

    private function detectDelimiter(string $line): string
    {
        $counts = [];
        foreach ([',', ';', "\t"] as $delimiter) $counts[$delimiter] = count(str_getcsv($line, $delimiter, '"', '\\'));
        arsort($counts);
        return array_key_first($counts) ?? ',';
    }

    private function normalizeHeaders(array $headers): array
    {
        if (count($headers) > self::MAX_COLUMNS) throw new RuntimeException('The file exceeds the 40-column limit.');
        $used = []; $normalized = [];
        foreach (array_values($headers) as $index => $header) {
            $name = trim((string) $header);
            if ($index === 0) $name = preg_replace('/^\xEF\xBB\xBF/', '', $name);
            if ($name === '') $name = 'Column ' . ($index + 1);
            $base = $name; $suffix = 2;
            while (isset($used[mb_strtolower($name)])) $name = $base . ' (' . $suffix++ . ')';
            $used[mb_strtolower($name)] = true; $normalized[] = $name;
        }
        return $normalized;
    }

    private function valuesByHeader(array $headers, array $values): array
    {
        $row = [];
        foreach ($headers as $index => $header) $row[$header] = trim((string) ($values[$index] ?? ''));
        return $row;
    }

    private function rowIsBlank(array $row): bool
    {
        foreach ($row as $value) if (trim((string) $value) !== '') return false;
        return true;
    }

    private function columnIndex(string $reference): int
    {
        if (!preg_match('/^([A-Z]+)/i', $reference, $match)) throw new RuntimeException('The workbook contains an invalid cell reference.');
        $index = 0;
        foreach (str_split(strtoupper($match[1])) as $char) $index = $index * 26 + ord($char) - 64;
        return $index - 1;
    }
}
