<?php

namespace App\Support;

use App\Models\Farmer;
use Illuminate\Support\Collection;
use ZipArchive;

final class FarmerRecordsReportExcel
{
    public const DEFAULT_TITLE = 'FARMER RECORDS REPORT';

    public const DEFAULT_MUNICIPALITY = 'CARMEN';

    public const PROVINCE = 'BOHOL';

    public const HEADINGS = [
        'No.',
        'First Name',
        'Middle Name',
        'Last Name',
        'RSBSA No.',
        'Farmer Address',
        'Farm Address',
        'Birthdate',
        'Farm Area',
        'Geotag',
    ];

    private const COLUMN_WIDTHS = [
        5.5, 18, 14, 16, 22, 18, 22, 12, 12, 18,
    ];

    private const XF_TITLE = 1;

    private const XF_SUBTITLE = 2;

    private const XF_HEADER = 3;

    private const XF_TEXT = 4;

    private const XF_MONO = 5;

    private const XF_DATE = 6;

    private const XF_AREA = 7;

    private const XF_META = 8;

    public function export(Collection $farmers, ?string $municipality = null, ?string $title = null): string
    {
        $municipality = filled($municipality) ? (string) $municipality : self::DEFAULT_MUNICIPALITY;
        $title = filled($title) ? (string) $title : self::DEFAULT_TITLE;

        $rows = $this->rowsFromFarmers($farmers);
        $body = '';

        $body .= $this->row(1, [[1, self::XF_TITLE, $title]], 22);
        $body .= $this->row(2, [[1, self::XF_SUBTITLE, 'RICE PROGRAM — DEPARTMENT OF AGRICULTURE']], 16);
        $body .= $this->row(3, [[1, self::XF_SUBTITLE, 'PROVINCE: '.self::PROVINCE.' | MUNICIPALITY: '.strtoupper($municipality)]], 16);
        $body .= $this->row(4, [[1, self::XF_META, 'Generated: '.now()->format('F d, Y h:i A').' | Total Records: '.count($rows)]], 14);
        $body .= '<row r="5"/>';

        $headerCells = [];
        foreach (self::HEADINGS as $i => $heading) {
            $headerCells[] = [$i + 1, self::XF_HEADER, $heading];
        }
        $body .= $this->row(6, $headerCells, 20);

        $rowNum = 7;
        foreach ($rows as $row) {
            $cells = [];
            foreach ($row as $i => $cell) {
                [$style, $value, $numeric] = $cell;
                $cells[] = [$i + 1, $style, $value, $numeric];
            }
            $body .= $this->row($rowNum++, $cells, 16);
        }

        $lastRow = max(6, $rowNum - 1);
        $lastCol = $this->colLetter(count(self::HEADINGS));

        $merges = ['A1:'.$lastCol.'1', 'A2:'.$lastCol.'2', 'A3:'.$lastCol.'3', 'A4:'.$lastCol.'4'];

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<dimension ref="A1:'.$lastCol.$lastRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="6" topLeftCell="A7" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultColWidth="10" defaultRowHeight="15"/>'
            .$this->colsXml()
            .'<sheetData>'.$body.'</sheetData>'
            .'<autoFilter ref="A6:'.$lastCol.$lastRow.'"/>'
            .$this->mergeCellsXml($merges)
            .'<printOptions horizontalCentered="0"/>'
            .'<pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0" />'
            .'<headerFooter><oddFooter>&amp;CPage &amp;P of &amp;N</oddFooter></headerFooter>'
            .'</worksheet>';

        return $this->zip($sheet, $lastRow);
    }

    /**
     * @param  Collection<int, Farmer>  $farmers
     * @return array<int, array<int, array{0:int,1:mixed,2:bool}>>
     */
    private function rowsFromFarmers(Collection $farmers): array
    {
        $rows = [];
        $no = 1;

        foreach ($farmers as $farmer) {
            $birthdate = $farmer->birthdate ?? null;
            $birthdateValue = $this->excelDate($birthdate);
            $farmArea = $this->numericValue($farmer->farm_area ?? null);

            $rows[] = [
                [self::XF_TEXT, $no++, true],
                [self::XF_TEXT, (string) ($farmer->first_name ?? ''), false],
                [self::XF_TEXT, (string) ($farmer->middle_name ?? ''), false],
                [self::XF_TEXT, trim((string) ($farmer->last_name ?? '').(! empty($farmer->suffix) ? ' '.(string) $farmer->suffix : '')), false],
                [self::XF_MONO, (string) ($farmer->rsbsa_number ?? ''), false],
                [self::XF_TEXT, (string) ($farmer->barangay->name ?? ''), false],
                [self::XF_TEXT, (string) ($farmer->farm_location ?? ''), false],
                [self::XF_DATE, $birthdateValue, $birthdateValue !== null],
                [self::XF_AREA, $farmArea, $farmArea !== null],
                [self::XF_MONO, (string) ($farmer->geotag ?? ''), false],
            ];
        }

        return $rows;
    }

    private function numericValue(mixed $value): int|float|null
    {
        $number = $this->num($value);
        if ($number === null) {
            return null;
        }

        if (str_contains($number, '.')) {
            return (float) $number;
        }

        return (int) $number;
    }

    private function row(int $rowNum, array $cells, ?float $height = null): string
    {
        $attrs = 'r="'.$rowNum.'"';
        if ($height !== null) {
            $attrs .= ' ht="'.$height.'" customHeight="1"';
        }

        $xml = '<row '.$attrs.'>';
        foreach ($cells as $cell) {
            [$col, $style, $value] = [$cell[0], $cell[1], $cell[2] ?? null];
            $numeric = $cell[3] ?? false;
            $xml .= $this->cell($col, $rowNum, $style, $value, $numeric);
        }
        $xml .= '</row>';

        return $xml;
    }

    private function cell(int $col, int $rowNum, int $style, mixed $value, bool $numeric): string
    {
        $ref = $this->colLetter($col).$rowNum;
        $open = '<c r="'.$ref.'" s="'.$style.'"';

        if ($value === null || $value === '') {
            return $open.'/>';
        }

        if ($numeric) {
            $number = $this->num($value);
            if ($number === null) {
                return $open.'/>';
            }

            return $open.'><v>'.$number.'</v></c>';
        }

        $text = $this->esc((string) $value);
        if ($text === '') {
            return $open.'/>';
        }

        return $open.' t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
    }

    private function colsXml(): string
    {
        $xml = '<cols>';
        foreach (self::COLUMN_WIDTHS as $i => $width) {
            $n = $i + 1;
            $xml .= '<col min="'.$n.'" max="'.$n.'" width="'.$width.'" customWidth="1"/>';
        }

        return $xml.'</cols>';
    }

    private function mergeCellsXml(array $merges): string
    {
        $xml = '<mergeCells count="'.count($merges).'">';
        foreach ($merges as $range) {
            $xml .= '<mergeCell ref="'.$range.'"/>';
        }

        return $xml.'</mergeCells>';
    }

    private function excelDate(mixed $date): ?float
    {
        if ($date === null || $date === '') {
            return null;
        }

        try {
            if ($date instanceof \DateTimeInterface) {
                $value = new \DateTimeImmutable($date->format('Y-m-d'), new \DateTimeZone('UTC'));
            } else {
                $value = new \DateTimeImmutable((string) $date, new \DateTimeZone('UTC'));
            }

            $value = $value->setTime(0, 0, 0);
            $epoch = new \DateTimeImmutable('1899-12-30', new \DateTimeZone('UTC'));

            return (float) (($value->getTimestamp() - $epoch->getTimestamp()) / 86400);
        } catch (\Throwable) {
            return null;
        }
    }

    private function colLetter(int $n): string
    {
        $letters = '';
        while ($n > 0) {
            $n--;
            $letters = chr(65 + ($n % 26)).$letters;
            $n = intdiv($n, 26);
        }

        return $letters;
    }

    private function num(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $value = trim($value);
            if ($value === '') {
                return null;
            }
        }

        if (! is_numeric($value)) {
            return null;
        }

        $number = 0 + $value;
        if (is_float($number) && ! is_finite($number)) {
            return null;
        }

        if (is_int($number) || (is_float($number) && floor($number) === $number && abs($number) <= 9_007_199_254_740_992)) {
            return (string) (int) $number;
        }

        $formatted = rtrim(rtrim(sprintf('%.10F', (float) $number), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }

    private function esc(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (! mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
        }

        // Remove characters illegal in XML 1.0 (keep TAB, LF, CR).
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';

        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function zip(string $sheet, int $lastRow): string
    {
        $path = tempnam(sys_get_temp_dir(), 'farmer_records_xlsx_');
        if ($path === false) {
            throw new \RuntimeException('Unable to create a temporary Excel export file.');
        }

        $zip = new ZipArchive;
        $opened = $zip->open($path, ZipArchive::OVERWRITE);
        if ($opened !== true) {
            @unlink($path);
            throw new \RuntimeException('Unable to build the Excel workbook (ZipArchive error '.$opened.').');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);

        if (! $zip->close()) {
            @unlink($path);
            throw new \RuntimeException('Unable to finalize the Excel workbook.');
        }

        $binary = file_get_contents($path);
        @unlink($path);

        if ($binary === false || $binary === '') {
            throw new \RuntimeException('Unable to read the generated Excel workbook.');
        }

        return $binary;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Farmer Records" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        $fonts = '<fonts count="5">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><name val="Calibri"/></font>'
            .'</fonts>';

        $fills = '<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF166534"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF9FAFB"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>';

        $borders = '<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFD1D5DB"/></left>'
            .'<right style="thin"><color rgb="FFD1D5DB"/></right>'
            .'<top style="thin"><color rgb="FFD1D5DB"/></top>'
            .'<bottom style="thin"><color rgb="FFD1D5DB"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>';

        $xfs = '<cellXfs count="9">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="4" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'</cellXfs>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="mm/dd/yy"/><numFmt numFmtId="165" formatCode="0.0000&quot; ha&quot;"/></numFmts>'
            .$fonts.$fills.$borders
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .$xfs
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}
