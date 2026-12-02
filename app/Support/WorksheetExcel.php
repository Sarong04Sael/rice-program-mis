<?php

namespace App\Support;

use App\Models\Worksheet;
use ZipArchive;

/**
 * Dependency-free OOXML writer for the dynamic worksheet grid.
 *
 * The workbook mirrors the on-screen sheet: one header row containing the
 * worksheet's column names followed by one row per saved record. Headers are
 * styled with the Rice Program MIS green so the exported file matches the
 * printed masterlist identity without pulling in a spreadsheet package.
 */
final class WorksheetExcel
{
    public function export(Worksheet $worksheet): string
    {
        $columns = $worksheet->columns()->get();
        $records = $worksheet->records()->with('cells')->get();

        $rows = [[
            'cells' => $columns->pluck('name')->all(),
            'types' => $columns->pluck('type')->all(),
            'header' => true,
        ]];

        foreach ($records as $record) {
            $values = $record->cells->pluck('value', 'column_id');

            $rows[] = [
                'cells' => $columns->map(
                    fn ($column) => (string) ($values[$column->id] ?? '')
                )->all(),
                'types' => $columns->pluck('type')->all(),
                'header' => false,
            ];
        }

        return $this->zip($this->sheetXml($rows, $columns->count()), $columns->count());
    }

    private function sheetXml(array $rows, int $columnCount): string
    {
        $columnCount = max(1, $columnCount);
        $lastColumn = $this->colLetter($columnCount);
        $lastRow = max(1, count($rows));

        $cols = '<cols>';
        for ($i = 1; $i <= $columnCount; $i++) {
            $cols .= '<col min="'.$i.'" max="'.$i.'" width="24" customWidth="1"/>';
        }
        $cols .= '</cols>';

        $sheetData = '<sheetData>';

        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $sheetData .= '<row r="'.$rowNumber.'">';

            foreach ($row['cells'] as $cellIndex => $value) {
                $style = $row['header'] ? 1 : $this->bodyStyle($row['types'][$cellIndex] ?? 'text');
                $sheetData .= $this->cell(
                    $cellIndex + 1,
                    $rowNumber,
                    $style,
                    (string) $value,
                    ! $row['header'] && ($row['types'][$cellIndex] ?? 'text') === 'number'
                );
            }

            $sheetData .= '</row>';
        }

        $sheetData .= '</sheetData>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0">'
            .'<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .$cols
            .$sheetData
            .'<autoFilter ref="A1:'.$lastColumn.$lastRow.'"/>'
            .'</worksheet>';
    }

    private function bodyStyle(string $type): int
    {
        return match ($type) {
            'number' => 3,
            'date' => 4,
            default => 2,
        };
    }

    private function cell(int $column, int $row, int $style, string $value, bool $numeric): string
    {
        $reference = $this->colLetter($column).$row;

        if ($numeric) {
            $normalized = str_replace(',', '', trim($value));

            if ($normalized !== '' && is_numeric($normalized)) {
                return '<c r="'.$reference.'" s="'.$style.'"><v>'
                    .$this->esc($normalized).'</v></c>';
            }
        }

        return '<c r="'.$reference.'" t="inlineStr" s="'.$style.'">'
            .'<is><t xml:space="preserve">'.$this->esc($value).'</t></is></c>';
    }

    private function colLetter(int $number): string
    {
        $letters = '';

        while ($number > 0) {
            $mod = ($number - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $number = intdiv($number - 1, 26);
        }

        return $letters;
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function zip(string $sheet, int $columnCount): string
    {
        $path = tempnam(sys_get_temp_dir(), 'worksheet_xlsx_');

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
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

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Worksheet" sheetId="1" r:id="rId1"/></sheets>'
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
        $fonts = '<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>';

        $fills = '<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF166534"/><bgColor indexed="64"/></patternFill></fill>'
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

        $xfs = '<cellXfs count="5">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // Header
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // Text
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            // Number
            .'<xf numFmtId="2" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>'
            // Date
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'
            .'</cellXfs>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .$fonts.$fills.$borders
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .$xfs
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}
