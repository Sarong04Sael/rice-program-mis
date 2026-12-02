<?php

namespace App\Support;

use App\Models\Farmer;
use Illuminate\Support\Collection;
use ZipArchive;

/**
 * Builds the official DA / Rice Program "Signed Masterlist of Beneficiaries"
 * as a formatted .xlsx workbook — the printable companion to the machine
 * readable CSV template.
 *
 * The workbook layout (titles, grouped "Farmer's name" heading, the five
 * beneficiary-classification columns, borders, print settings and the bottom
 * signature sections) mirrors the DA reference workbook. It is generated with
 * a tiny, dependency-free OOXML writer (ZipArchive + inline strings) so no new
 * composer package is required.
 *
 * Two entry points are exposed:
 *   - template(): a blank, numbered form ready for printing/manual entry.
 *   - export():   real beneficiary rows mapped from the database.
 *
 * The logical 18-column order is the single contract shared with the CSV
 * importer's field map for the columns it supports (see ImportFieldMap).
 */
final class MasterListExcel
{
    public const DEFAULT_TITLE = 'RICE PROGRAM BENEFICIARIES';

    public const DEFAULT_MUNICIPALITY = 'CARMEN';

    public const PROVINCE = 'BOHOL';

    public const FORM_CODE = 'F-OPN-04';

    public const REVISION_NO = '01';

    public const REVISION_DATE = 'March 30, 2023';

    /** Blank numbered rows written into the downloadable template. */
    public const TEMPLATE_BLANK_ROWS = 30;

    /** Column count of the official masterlist (A..R). */
    public const COLUMN_COUNT = 18;

    /**
     * Bottom signature sections, matching the app's official PDF masterlist.
     *
     * @var array<int, array{label: string, name: string, role: string}>
     */
    public const SIGNATORIES = [
        [
            'label' => 'Prepared by:',
            'name' => 'VENICE MERILYN J. ADLAON',
            'role' => 'Municipal/City Program Coordinator',
        ],
        [
            'label' => 'Noted by:',
            'name' => 'ARLENE D. CABUSAO',
            'role' => 'Municipal/City Agriculturist',
        ],
        [
            'label' => 'Certified Correct by:',
            'name' => '',
            'role' => 'DA 7 Program Representative',
        ],
    ];

    /**
     * Canonical logical column keys in the official order (A..R).
     *
     * @var array<int, string>
     */
    public const COLUMN_KEYS = [
        'no',
        'first_name',
        'middle_name',
        'last_name',
        'rsbsa_number',
        'barangay',
        'fca',
        'birthdate',
        'farm_area',
        'sex',
        'is_4ps',
        'is_ip',
        'is_arb',
        'is_pwd',
        'is_sc',
        'quantity',
        'date_received',
        'signature',
    ];

    // ── Style indexes (see stylesXml()) ─────────────────
    private const XF_TITLE = 1;

    private const XF_SUBTITLE = 2;

    private const XF_META = 3;

    private const XF_HEADER = 4;

    private const XF_TEXT = 5;

    private const XF_CENTER = 6;

    private const XF_DATE = 7;

    private const XF_DECIMAL = 8;

    private const XF_SIG_LABEL = 9;

    private const XF_SIG_NAME = 10;

    private const XF_SIG_ROLE = 11;

    private const XF_AREA = 12;

    /** Reference column widths taken from the DA workbook (A..R). */
    private const COLUMN_WIDTHS = [
        4.55, 18.89, 14.55, 14.44, 20.44, 17.33, 20.55, 12.44, 7.89,
        7.33, 4.5, 4.5, 4.5, 4.5, 4.5, 6.0, 8.11, 16.55,
    ];

    /**
     * A blank, numbered, printable form.
     */
    public function template(?string $municipality = null, ?string $title = null): string
    {
        return $this->build($this->blankRows(self::TEMPLATE_BLANK_ROWS), [
            'municipality' => $municipality,
            'title' => $title,
        ]);
    }

    /**
     * Real beneficiary rows mapped from the database.
     *
     * @param  Collection<int, Farmer>  $farmers
     */
    public function export(Collection $farmers, ?string $municipality = null, ?string $title = null): string
    {
        return $this->build($this->rowsFromFarmers($farmers), [
            'municipality' => $municipality,
            'title' => $title,
        ]);
    }

    /**
     * Map farmer models to the official masterlist cells.
     *
     * @param  Collection<int, Farmer>  $farmers
     * @return array<int, array<string, mixed>>
     */
    public function rowsFromFarmers(Collection $farmers): array
    {
        $rows = [];
        $no = 1;

        foreach ($farmers as $farmer) {
            $latest = $farmer->latestIntervention;

            $rows[] = [
                'no' => $no++,
                'first_name' => (string) $farmer->first_name,
                'middle_name' => (string) ($farmer->middle_name ?? ''),
                'last_name' => trim(
                    (string) $farmer->last_name
                    .($farmer->suffix ? ' '.$farmer->suffix : '')
                ),
                'rsbsa_number' => (string) ($farmer->rsbsa_number ?? ''),
                'barangay' => (string) ($farmer->barangay->name ?? ''),
                'fca' => (string) ($farmer->fca ?? ''),
                'birthdate' => $farmer->birthdate?->format('Y-m-d'),
                'farm_area' => $farmer->farm_area !== null
                    ? (float) $farmer->farm_area
                    : null,
                'sex' => $farmer->sex,
                'is_4ps' => (bool) $farmer->is_4ps,
                'is_ip' => (bool) $farmer->is_ip,
                'is_arb' => (bool) $farmer->is_arb,
                'is_pwd' => (bool) $farmer->is_pwd,
                'is_sc' => (bool) $farmer->is_sc,
                'quantity' => $latest?->quantity !== null
                    ? (float) $latest->quantity
                    : null,
                'date_received' => $latest?->distribution_date?->format('Y-m-d'),
                'signature' => null,
            ];
        }

        return $rows;
    }

    /**
     * Blank numbered rows for the printable template.
     *
     * @return array<int, array<string, mixed>>
     */
    public function blankRows(int $count): array
    {
        $rows = [];

        for ($i = 1; $i <= $count; $i++) {
            $row = array_fill_keys(self::COLUMN_KEYS, null);
            $row['no'] = $i;
            $rows[] = $row;
        }

        return $rows;
    }

    // ── Internal builders ────────────────────────────────

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array{title?: ?string, municipality?: ?string}  $meta
     */
    private function build(array $rows, array $meta): string
    {
        $municipality = filled($meta['municipality'] ?? null)
            ? (string) $meta['municipality']
            : self::DEFAULT_MUNICIPALITY;
        $title = filled($meta['title'] ?? null)
            ? (string) $meta['title']
            : self::DEFAULT_TITLE;

        $body = $this->titleBlock($title, $municipality);
        $body .= $this->headerRows();
        $body .= $this->dataRows($rows);

        $signatureRows = $this->signatureRows(count($rows));
        $body .= $this->signatureBlock($signatureRows);

        $merges = [];
        foreach (range(8, 11) as $r) {
            $merges[] = 'A'.$r.':R'.$r;
        }
        $merges[] = 'B12:D12';
        $merges[] = 'K13:O13';
        foreach (['label', 'name', 'role'] as $band) {
            $merges[] = 'A'.$signatureRows[$band].':F'.$signatureRows[$band];
            $merges[] = 'G'.$signatureRows[$band].':L'.$signatureRows[$band];
            $merges[] = 'M'.$signatureRows[$band].':R'.$signatureRows[$band];
        }

        $lastRow = $signatureRows['role'];

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<dimension ref="A1:R'.$lastRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultColWidth="8.43" defaultRowHeight="15"/>'
            .$this->colsXml()
            .'<sheetData>'.$body.'</sheetData>'
            .$this->mergeCellsXml($merges)
            .'<printOptions horizontalCentered="1"/>'
            .'<pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';

        return $this->zip($sheet, $lastRow);
    }

    private function titleBlock(string $title, string $municipality): string
    {
        $xml = '';

        // Document meta (form code / revision) rows 1-3.
        $xml .= $this->row(1, [
            [1, self::XF_META, self::FORM_CODE],
        ], 16);
        $xml .= $this->row(2, [
            [1, self::XF_META, 'Rev. No.: '.self::REVISION_NO],
        ], 16);
        $xml .= $this->row(3, [
            [1, self::XF_META, self::REVISION_DATE],
        ], 16);

        // Blank spacer rows 4-7.
        $xml .= '<row r="4"/>';
        $xml .= '<row r="5"/>';
        $xml .= '<row r="6"/>';
        $xml .= '<row r="7"/>';

        // Centered, bold title block rows 8-11, merged across all columns.
        $xml .= $this->row(8, [[1, self::XF_TITLE, $title]], 20);
        $xml .= $this->row(9, [[1, self::XF_SUBTITLE, 'RICE PROGRAM']], 18);
        $xml .= $this->row(10, [[1, self::XF_SUBTITLE, 'PROVINCE: '.self::PROVINCE]], 18);
        $xml .= $this->row(11, [[1, self::XF_SUBTITLE, 'MUNICIPALITY: '.strtoupper($municipality)]], 18);

        return $xml;
    }

    private function headerRows(): string
    {
        $main = [
            1 => 'No.',
            2 => "Farmer's name",
            5 => 'RSBSA No.',
            6 => 'Barangay',
            7 => 'Name of FCA',
            8 => "Birthdate\n(mm/dd/yy)",
            9 => 'Farm Area (ha)',
            10 => 'Sex',
            11 => '4Ps',
            12 => 'IP',
            13 => 'ARB',
            14 => 'PWD',
            15 => 'SC',
            16 => 'Quantity',
            17 => 'Date Received',
            18 => 'Signature',
        ];

        $sub = [
            2 => 'First',
            3 => 'Middle',
            4 => 'Last',
            10 => '(M/F)',
            11 => '(Y/N)',
        ];

        $xml = '';

        foreach ([12 => $main, 13 => $sub] as $rowNum => $labels) {
            $cells = [];
            for ($c = 1; $c <= self::COLUMN_COUNT; $c++) {
                $cells[] = [$c, self::XF_HEADER, $labels[$c] ?? null];
            }
            $xml .= $this->row($rowNum, $cells, 28);
        }

        return $xml;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function dataRows(array $rows): string
    {
        $xml = '';
        $rowNum = 14;

        foreach ($rows as $row) {
            $cells = [];

            for ($c = 1; $c <= self::COLUMN_COUNT; $c++) {
                $key = self::COLUMN_KEYS[$c - 1];
                [$style, $value, $numeric] = $this->cellFor($key, $row[$key] ?? null);
                $cells[] = [$c, $style, $value, $numeric];
            }

            $xml .= $this->row($rowNum++, $cells, 16);
        }

        return $xml;
    }

    /**
     * Row numbers occupied by the bottom signature section.
     *
     * @return array{spacer: int, label: int, gap: int, name: int, role: int}
     */
    private function signatureRows(int $dataRowCount): array
    {
        $start = 14 + $dataRowCount;

        return [
            'spacer' => $start,
            'label' => $start + 1,
            'gap' => $start + 2,
            'name' => $start + 3,
            'role' => $start + 4,
        ];
    }

    /**
     * @param  array{spacer: int, label: int, gap: int, name: int, role: int}  $rows
     */
    private function signatureBlock(array $rows): string
    {
        $xml = '';
        $xml .= '<row r="'.$rows['spacer'].'" ht="12" customHeight="1"/>';
        $xml .= $this->row($rows['label'], [
            [1, self::XF_SIG_LABEL, self::SIGNATORIES[0]['label']],
            [7, self::XF_SIG_LABEL, self::SIGNATORIES[1]['label']],
            [13, self::XF_SIG_LABEL, self::SIGNATORIES[2]['label']],
        ], 18);
        $xml .= '<row r="'.$rows['gap'].'" ht="40" customHeight="1"/>';
        $xml .= $this->row($rows['name'], [
            [1, self::XF_SIG_NAME, self::SIGNATORIES[0]['name']],
            [7, self::XF_SIG_NAME, self::SIGNATORIES[1]['name']],
            [13, self::XF_SIG_NAME, self::SIGNATORIES[2]['name']],
        ], 18);
        $xml .= $this->row($rows['role'], [
            [1, self::XF_SIG_ROLE, self::SIGNATORIES[0]['role']],
            [7, self::XF_SIG_ROLE, self::SIGNATORIES[1]['role']],
            [13, self::XF_SIG_ROLE, self::SIGNATORIES[2]['role']],
        ], 16);

        return $xml;
    }

    /**
     * Resolve a logical column to [styleId, value, isNumeric].
     *
     * @return array{0: int, 1: mixed, 2: bool}
     */
    private function cellFor(string $key, mixed $value): array
    {
        switch ($key) {
            case 'no':
                return [self::XF_CENTER, $value, true];

            case 'birthdate':
            case 'date_received':
                return [self::XF_DATE, $this->excelDate($value), $value !== null];

            case 'farm_area':
                return [self::XF_AREA, $value, $value !== null];

            case 'quantity':
                return [self::XF_DECIMAL, $value, $value !== null];

            case 'sex':
                return [self::XF_CENTER, $this->sexLetter($value), false];

            case 'is_4ps':
            case 'is_ip':
            case 'is_arb':
            case 'is_pwd':
            case 'is_sc':
                return [self::XF_CENTER, $value === null ? null : ($value ? 'Y' : 'N'), false];

            default:
                return [self::XF_TEXT, $value, false];
        }
    }

    /**
     * Build a single worksheet <row>.
     *
     * Each cell is [columnIndex, styleId, value, isNumeric].
     *
     * @param  array<int, array{0: int, 1: int, 2: mixed, 3?: bool}>  $cells
     */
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

        if ($numeric && is_numeric($value)) {
            return $open.'><v>'.$this->num($value).'</v></c>';
        }

        return $open.' t="inlineStr"><is><t xml:space="preserve">'
            .$this->esc((string) $value).'</t></is></c>';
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

    /**
     * @param  array<int, string>  $merges
     */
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
            $value = new \DateTimeImmutable((string) $date, new \DateTimeZone('UTC'));
            $epoch = new \DateTimeImmutable('1899-12-30', new \DateTimeZone('UTC'));

            return (float) (($value->getTimestamp() - $epoch->getTimestamp()) / 86400);
        } catch (\Throwable) {
            return null;
        }
    }

    private function sexLetter(mixed $sex): ?string
    {
        return match ($sex) {
            'Male' => 'M',
            'Female' => 'F',
            default => null,
        };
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

    private function num(mixed $value): string
    {
        // Preserve integers without a trailing .0, decimals as-is.
        if (is_int($value) || (is_float($value) && floor($value) === $value)) {
            return (string) (int) $value;
        }

        return (string) $value;
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function zip(string $sheet, int $lastRow): string
    {
        $path = tempnam(sys_get_temp_dir(), 'masterlist_xlsx_');

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($lastRow));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);

        $zip->close();

        $binary = (string) file_get_contents($path);
        @unlink($path);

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

    private function workbookXml(int $lastRow): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Masterlist" sheetId="1" r:id="rId1"/></sheets>'
            .'<definedNames><definedName name="_xlnm.Print_Area" localSheetId="0">'
            .'Masterlist!$A$1:$R$'.$lastRow
            .'</definedName></definedNames>'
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
        $fonts = '<fonts count="7">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="12"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><name val="Calibri"/></font>'
            .'<font><b/><u/><sz val="10"/><name val="Calibri"/></font>'
            .'<font><sz val="9"/><name val="Calibri"/></font>'
            .'</fonts>';

        $fills = '<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFD9D9D9"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>';

        $borders = '<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FF000000"/></left>'
            .'<right style="thin"><color rgb="FF000000"/></right>'
            .'<top style="thin"><color rgb="FF000000"/></top>'
            .'<bottom style="thin"><color rgb="FF000000"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>';

        $xfs = '<cellXfs count="13">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1 title
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 2 subtitle
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 3 meta
            .'<xf numFmtId="0" fontId="6" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 4 header
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 5 text
            .'<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 6 center
            .'<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 7 date
            .'<xf numFmtId="164" fontId="4" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 8 decimal
            .'<xf numFmtId="2" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 9 signature label
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 10 signature name
            .'<xf numFmtId="0" fontId="5" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 11 signature role
            .'<xf numFmtId="0" fontId="6" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 12 farm area (4 decimal places)
            .'<xf numFmtId="165" fontId="4" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'</cellXfs>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="mm/dd/yy"/><numFmt numFmtId="165" formatCode="0.0000"/></numFmts>'
            .$fonts.$fills.$borders
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .$xfs
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}
