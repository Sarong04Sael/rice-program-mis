<?php

namespace App\Support;

use League\Csv\Reader;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Reads a user-supplied CSV or XLSX file for the shared worksheet importer.
 *
 * The reader is deliberately worksheet-agnostic: it returns every detected
 * workbook sheet and rows exactly as stored, including leading-zero text,
 * formula results, Excel date serials and blank cells. Header interpretation
 * belongs to the import service, not to this class.
 */
final class WorksheetSpreadsheetReader
{
    /**
     * @return array<int, array{name:string, rows:array<int, array<int, string>>}>
     */
    public function sheetsFromPath(string $path, string $extension): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('The uploaded file could not be found.');
        }

        return match (strtolower($extension)) {
            'xlsx' => $this->sheetsFromXlsx($path),
            default => [[
                'name' => 'CSV',
                'rows' => $this->rowsFromCsv($path),
            ]],
        };
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function rowsFromPath(string $path, string $extension, ?int $sheetIndex = null): array
    {
        $sheets = $this->sheetsFromPath($path, $extension);
        $index = $sheetIndex ?? 0;

        if (! isset($sheets[$index]) && $sheets !== []) {
            $index = 0;
        }

        return $sheets[$index]['rows'] ?? [];
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function rowsFromCsv(string $path): array
    {
        try {
            $csv = Reader::createFromPath($path, 'r');
            $csv->skipInputBOM();

            $rows = [];

            foreach ($csv->getRecords() as $record) {
                $rows[] = array_map(
                    static fn ($value) => (string) $value,
                    array_values((array) $record)
                );
            }

            return $this->dropEmptyRows($rows);
        } catch (\Throwable $e) {
            throw new RuntimeException('The file could not be read as CSV.', 0, $e);
        }
    }

    /**
     * @return array<int, array{name:string, rows:array<int, array<int, string>>}>
     */
    private function sheetsFromXlsx(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException('The file could not be opened as an Excel workbook.');
        }

        try {
            $sharedStrings = $this->sharedStrings($zip);
            $styleFormats = $this->styleFormats($zip);
            $entries = $this->sheetEntries($zip);

            if ($entries === []) {
                $entries = [['name' => 'Sheet1', 'path' => 'xl/worksheets/sheet1.xml']];
            }

            $sheets = [];

            foreach ($entries as $entry) {
                $sheetXml = $zip->getFromName($entry['path']);

                if ($sheetXml === false) {
                    continue;
                }

                $xml = simplexml_load_string($sheetXml);

                if (! $xml instanceof SimpleXMLElement) {
                    continue;
                }

                $sheets[] = [
                    'name' => $entry['name'],
                    'rows' => $this->rowsFromSheetXml($xml, $sharedStrings, $styleFormats),
                ];
            }

            if ($sheets === []) {
                throw new RuntimeException('The workbook does not contain a readable worksheet.');
            }

            return $sheets;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array<int, array{name:string, path:string}>
     */
    private function sheetEntries(ZipArchive $zip): array
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbook === false || $rels === false) {
            return [];
        }

        $workbookXml = simplexml_load_string($workbook);
        $relsXml = simplexml_load_string($rels);

        if (! $workbookXml instanceof SimpleXMLElement || ! $relsXml instanceof SimpleXMLElement) {
            return [];
        }

        $relationships = [];

        foreach ($relsXml->xpath('//*[local-name()="Relationship"]') ?: [] as $relationship) {
            $id = (string) ($relationship['Id'] ?? '');

            if ($id !== '') {
                $relationships[$id] = $this->normalizeSheetPath((string) ($relationship['Target'] ?? ''));
            }
        }

        $entries = [];

        foreach ($workbookXml->xpath('//*[local-name()="sheet"]') ?: [] as $sheet) {
            $relationshipId = (string) $sheet->attributes(
                'http://schemas.openxmlformats.org/officeDocument/2006/relationships'
            )['id'];

            if (! isset($relationships[$relationshipId])) {
                continue;
            }

            $entries[] = [
                'name' => (string) ($sheet['name'] ?? 'Sheet'.(count($entries) + 1)),
                'path' => $relationships[$relationshipId],
            ];
        }

        return $entries;
    }

    private function normalizeSheetPath(string $target): string
    {
        $target = ltrim($target, '/');

        if (str_starts_with($target, 'xl/')) {
            return $target;
        }

        return 'xl/'.$target;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function rowsFromSheetXml(SimpleXMLElement $xml, array $sharedStrings, array $styleFormats): array
    {
        $rows = [];

        foreach ($xml->xpath('//*[local-name()="row"]') ?: [] as $rowNode) {
            $cells = [];

            foreach ($rowNode->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                $reference = (string) ($cell['r'] ?? '');
                $index = $this->columnIndex($reference);
                $type = (string) ($cell['t'] ?? '');
                $styleIndex = (string) ($cell['s'] ?? '');

                $cells[$index] = $this->cellValue(
                    $cell,
                    $type,
                    $styleIndex,
                    $sharedStrings,
                    $styleFormats
                );
            }

            if ($cells === []) {
                continue;
            }

            $max = max(array_keys($cells));
            $row = [];

            for ($i = 0; $i <= $max; $i++) {
                $row[] = (string) ($cells[$i] ?? '');
            }

            $rows[] = $row;
        }

        return $this->dropEmptyRows($rows);
    }

    /**
     * @return array<int, string>
     */
    private function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $shared = simplexml_load_string($xml);

        if (! $shared instanceof SimpleXMLElement) {
            return [];
        }

        $strings = [];

        foreach ($shared->xpath('//*[local-name()="si"]') ?: [] as $item) {
            $text = '';

            foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $node) {
                $text .= (string) $node;
            }

            $strings[] = $text;
        }

        return $strings;
    }

    /**
     * Maps workbook cell-style indexes to number format codes so leading-zero
     * identifiers (for example a 10-digit RSBSA number) can be restored when
     * Excel stored the value as a number using a custom zero-padded format.
     *
     * @return array<int, string>
     */
    private function styleFormats(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/styles.xml');

        if ($xml === false) {
            return [];
        }

        $styles = simplexml_load_string($xml);

        if (! $styles instanceof SimpleXMLElement) {
            return [];
        }

        $custom = [];

        foreach ($styles->xpath('//*[local-name()="numFmt"]') ?: [] as $format) {
            $id = (string) ($format['numFmtId'] ?? '');
            $code = (string) ($format['formatCode'] ?? '');

            if ($id !== '' && $code !== '') {
                $custom[$id] = $code;
            }
        }

        $formats = [];

        $xfs = $styles->xpath('//*[local-name()="cellXfs"]/*[local-name()="xf"]') ?: [];

        foreach ($xfs as $index => $xf) {
            $formatId = (string) ($xf['numFmtId'] ?? '');
            $formats[(int) $index] = $custom[$formatId] ?? '';
        }

        return $formats;
    }

    private function cellValue(
        SimpleXMLElement $cell,
        string $type,
        string $styleIndex,
        array $sharedStrings,
        array $styleFormats
    ): string {
        if ($type === 'inlineStr') {
            $text = '';

            foreach ($cell->xpath('.//*[local-name()="t"]') ?: [] as $node) {
                $text .= (string) $node;
            }

            return $text;
        }

        $value = (string) ($cell->xpath('./*[local-name()="v"]')[0] ?? '');

        if ($type === 's') {
            return $sharedStrings[(int) $value] ?? '';
        }

        if ($type === 'b') {
            return $value === '1' ? 'TRUE' : 'FALSE';
        }

        $format = $styleFormats[(int) $styleIndex] ?? '';

        return $this->applyZeroPadding($value, $format);
    }

    private function applyZeroPadding(string $value, string $format): string
    {
        if ($value === '' || ! is_numeric($value) || $format === '') {
            return $value;
        }

        $simplified = preg_replace('/"[^"]*"|\[[^\]]*\]/', '', $format) ?? $format;

        if (! preg_match('/^0+$/', $simplified)) {
            return $value;
        }

        $width = strlen($simplified);
        $number = (string) abs((int) $value);

        if (strlen($number) >= $width) {
            return $value;
        }

        return ($value[0] ?? '') === '-' ? '-'.str_pad($number, $width, '0', STR_PAD_LEFT) : str_pad($number, $width, '0', STR_PAD_LEFT);
    }

    private function columnIndex(string $reference): int
    {
        $letters = strtoupper(preg_replace('/[^A-Za-z]/', '', $reference));
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return max(0, $index - 1);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array<int, array<int, string>>
     */
    private function dropEmptyRows(array $rows): array
    {
        return array_values(array_filter($rows, static function (array $row) {
            foreach ($row as $value) {
                if (trim((string) $value) !== '') {
                    return true;
                }
            }

            return false;
        }));
    }
}
