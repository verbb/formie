<?php

use craft\helpers\FileHelper;
use OpenSpout\Reader\XLSX\Reader;
use verbb\formie\helpers\ReportExportWriter;

it('writes a styled header and typed cells to xlsx on every supported OpenSpout version', function(): void {
    $folder = sys_get_temp_dir() . '/formie-report-writer-' . uniqid();
    FileHelper::createDirectory($folder);
    $path = $folder . '/report.xlsx';

    try {
        ReportExportWriter::write($path, 'xlsx', ['Name', 'Code', 'Formula', 'Total', 'Paid'], [
            ['Name' => 'Ann', 'Code' => '00123', 'Formula' => '=SUM(A1:A2)', 'Total' => 42, 'Paid' => true],
        ]);

        $reader = new Reader();
        $reader->open($path);
        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $row->toArray();
                }
            }
        } finally {
            $reader->close();
        }

        expect($rows)->toBe([
            ['Name', 'Code', 'Formula', 'Total', 'Paid'],
            ['Ann', '00123', '=SUM(A1:A2)', 42, true],
        ]);

        // The reader ignores styles, so follow each cell's style to its font and fill in the file itself.
        $zip = new ZipArchive();
        expect($zip->open($path))->toBeTrue();
        $sheet = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $styles = simplexml_load_string($zip->getFromName('xl/styles.xml'));
        $zip->close();

        $describe = static function(SimpleXMLElement $cell) use ($styles): array {
            $format = $styles->cellXfs->xf[(int)$cell['s']];
            $font = $styles->fonts->font[(int)$format['fontId']];

            return [
                'font' => (string)$font->name['val'],
                'size' => (int)$font->sz['val'],
                'bold' => isset($font->b),
                'color' => (string)$font->color['rgb'],
                'filled' => (string)$styles->fills->fill[(int)$format['fillId']]->patternFill['patternType'] === 'solid',
            ];
        };

        foreach ($sheet->sheetData->row[0]->c as $cell) {
            expect($describe($cell))->toBe(['font' => 'Calibri', 'size' => 12, 'bold' => true, 'color' => 'FFFFFFFF', 'filled' => true]);
        }

        foreach ($sheet->sheetData->row[1]->c as $cell) {
            expect($describe($cell))->toBe(['font' => 'Calibri', 'size' => 12, 'bold' => false, 'color' => 'FF000000', 'filled' => false]);
        }

        // Text that looks like a formula has to stay text.
        expect($sheet->xpath('//*[local-name()="f"]'))->toBe([])
            ->and(is_dir($path . '.parts'))->toBeFalse();
    } finally {
        FileHelper::removeDirectory($folder);
    }
});
