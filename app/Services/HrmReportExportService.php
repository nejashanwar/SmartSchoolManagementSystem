<?php

namespace App\Services;

use ZipArchive;

class HrmReportExportService
{
    public function downloadExcel(array $report)
    {
        $path = tempnam(sys_get_temp_dir(), 'hrm-xlsx-');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create the Excel report.');
        }
        $all = [[__($report['title'])], [__('Generated at').': '.$report['generated_at']], [], [__('Summary')]];
        foreach ($report['summary'] as $row) {
            $all[] = [__($row[0]), $row[1]];
        }
        $all[] = [];
        foreach (($report['sections'] ?? []) as $section) {
            $all[] = [$section['title']];
            $all[] = array_map(fn ($column) => __($column), $section['columns']);
            foreach ($section['rows'] as $row) {
                $all[] = $row;
            }$all[] = [];
        }
        $all[] = array_map(fn ($column) => __($column), $report['columns']);
        foreach ($report['rows'] as $row) {
            $all[] = $row;
        }
        $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ($all as $ri => $row) {
            $rowNum = $ri + 1;
            $sheet .= '<row r="'.$rowNum.'">';
            foreach (array_values($row) as $ci => $value) {
                $ref = $this->columnName($ci + 1).$rowNum;
                $value = (string) ($value ?? '');
                if ($value !== '' && is_numeric($value)) {
                    $sheet .= '<c r="'.$ref.'"><v>'.htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</v></c>';
                } else {
                    $sheet .= '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
                }
            } $sheet .= '</row>';
        }
        $sheet .= '</sheetData></worksheet>';
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="HR Report" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?>'.$sheet);
        $zip->close();

        return response()->download($path, $this->filename($report, 'xlsx'), ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }

    public function downloadPdf(array $report)
    {
        $lines = [__($report['title']), __('Generated at').': '.$report['generated_at'], '', __('Summary')];
        foreach ($report['summary'] as $row) {
            $lines[] = __($row[0]).': '.$row[1];
        }
        foreach (($report['sections'] ?? []) as $section) {
            $lines[] = '';
            $lines[] = $section['title'];
            $lines[] = implode(' | ', array_map(fn ($column) => __($column), $section['columns']));
            foreach ($section['rows'] as $row) {
                $lines[] = implode(' | ', array_map(fn ($v) => (string) ($v ?? ''), $row));
            }
        }
        $lines[] = '';
        $lines[] = implode(' | ', array_map(fn ($column) => __($column), $report['columns']));
        foreach ($report['rows'] as $row) {
            $lines[] = implode(' | ', array_map(fn ($v) => (string) ($v ?? ''), $row));
        }
        $wrapped = [];
        foreach ($lines as $line) {
            $parts = explode("\n", wordwrap($this->clean($line), 115, "\n", true));
            foreach ($parts as $part) {
                $wrapped[] = $part;
            }
        }
        $pageLines = array_chunk($wrapped, 46) ?: [[]];
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        foreach ($pageLines as $i => $chunk) {
            $pageId = 4 + $i * 2;
            $contentId = $pageId + 1;
            $kids[] = $pageId.' 0 R';
            $stream = "BT\n/F1 9 Tf\n40 555 Td\n12 TL\n";
            foreach ($chunk as $line) {
                $stream .= '('.$this->pdfEscape($line).") Tj\nT*\n";
            }$stream .= 'ET';
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $objects[$contentId] = '<< /Length '.strlen($stream).">>\nstream\n".$stream."\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$object."\nendobj\n";
        }$xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 ".($max + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$i] ?? 0)."\n";
        }$pdf .= "trailer\n<< /Size ".($max + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
        $path = tempnam(sys_get_temp_dir(), 'hrm-pdf-');
        file_put_contents($path, $pdf);

        return response()->download($path, $this->filename($report, 'pdf'), ['Content-Type' => 'application/pdf'])->deleteFileAfterSend(true);
    }

    private function clean(string $text): string
    {
        $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);

        return $converted === false ? $text : $converted;
    }

    private function pdfEscape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function filename(array $report, string $ext): string
    {
        return 'hrm-'.str($report['title'])->slug().'-'.now()->format('Ymd-His').'.'.$ext;
    }

    private function columnName(int $column): string
    {
        $name = '';
        while ($column > 0) {
            $rem = ($column - 1) % 26;
            $name = chr(65 + $rem).$name;
            $column = intdiv($column - 1,26);
        }

return $name;
    }
}
