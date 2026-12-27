<?php

use craft\helpers\FileHelper;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use verbb\formie\helpers\ReportExportWriter;
use verbb\formie\helpers\XlsxWriter;

function xlsxStyle(Worksheet $sheet, string $cell): array
{
    $style = $sheet->getStyle($cell);

    return [
        'font' => $style->getFont()->getName(),
        'size' => $style->getFont()->getSize(),
        'bold' => $style->getFont()->getBold(),
        'color' => $style->getFont()->getColor()->getARGB(),
        'fill' => $style->getFill()->getFillType() === Fill::FILL_SOLID ? $style->getFill()->getStartColor()->getARGB() : null,
        'wrap' => $style->getAlignment()->getWrapText(),
    ];
}

beforeEach(function(): void {
    $this->folder = sys_get_temp_dir() . '/formie-report-writer-' . uniqid();
    $this->path = $this->folder . '/report.xlsx';
    FileHelper::createDirectory($this->folder);
});

afterEach(function(): void {
    FileHelper::removeDirectory($this->folder);
});

it('writes a styled header and typed cells to xlsx', function(): void {
    ReportExportWriter::write($this->path, 'xlsx', ['Name', 'Code', 'Formula', 'Total', 'Rate', 'Paid', 'Refunded', 'Notes'], [
        ['Name' => 'Ann', 'Code' => '00123', 'Formula' => '=SUM(A1:A2)', 'Total' => 42, 'Rate' => -1.5, 'Paid' => true, 'Refunded' => false, 'Notes' => "One\nTwo"],
    ]);

    $sheet = IOFactory::createReader('Xlsx')->load($this->path)->getActiveSheet();

    expect($sheet->getTitle())->toBe('Sheet1')
        ->and($sheet->toArray(null, false, false))->toBe([
            ['Name', 'Code', 'Formula', 'Total', 'Rate', 'Paid', 'Refunded', 'Notes'],
            ['Ann', '00123', '=SUM(A1:A2)', 42, -1.5, true, false, "One\nTwo"],
        ])
        // Text that looks like a formula has to stay text.
        ->and($sheet->getCell('C2')->getDataType())->toBe(DataType::TYPE_STRING);

    $plain = ['font' => 'Calibri', 'size' => 12.0, 'bold' => false, 'color' => 'FF000000', 'fill' => null, 'wrap' => false];
    $header = [...$plain, 'bold' => true, 'color' => 'FFFFFFFF', 'fill' => 'FF000000'];

    foreach (range('A', 'H') as $column) {
        expect(xlsxStyle($sheet, $column . '1'))->toEqual($header)
            ->and(xlsxStyle($sheet, $column . '2'))->toEqual([...$plain, 'wrap' => $column === 'H']);
    }

    expect(is_dir($this->path . '.parts'))->toBeFalse();
});

it('keeps text exactly as it was in xlsx', function(string $text): void {
    ReportExportWriter::write($this->path, 'xlsx', ['Value'], [['Value' => $text]]);

    expect(IOFactory::createReader('Xlsx')->load($this->path)->getActiveSheet()->getCell('A2')->getValue())->toBe($text);
})->with([
    'markup' => ['A & <B> "quoted" \'single\''],
    'spaces' => ['  padded  '],
    'unicode' => ['日本語 😀'],
    'looks like a character code' => ['_x0041_x0042_ and _x000a_'],
    'longest cell' => [str_repeat('é', XlsxWriter::MAX_CELL_CHARACTERS)],
]);

it('shortens text that is too long for an xlsx cell', function(): void {
    ReportExportWriter::write($this->path, 'xlsx', ['Value'], [['Value' => str_repeat('é', XlsxWriter::MAX_CELL_CHARACTERS + 1)]]);

    expect(IOFactory::createReader('Xlsx')->load($this->path)->getActiveSheet()->getCell('A2')->getValue())
        ->toBe(str_repeat('é', XlsxWriter::MAX_CELL_CHARACTERS));
});

it('removes its working files when an xlsx export fails', function(): void {
    $rows = (function() {
        yield ['Value' => 'Ann'];

        throw new RuntimeException('Rows stopped.');
    })();

    expect(fn() => ReportExportWriter::write($this->path, 'xlsx', ['Value'], $rows))->toThrow(RuntimeException::class, 'Rows stopped.')
        ->and(is_dir($this->path . '.parts'))->toBeFalse();
});

it('names columns past Z', function(): void {
    $headers = array_map(static fn($number) => 'Column ' . $number, range(1, 703));
    ReportExportWriter::write($this->path, 'xlsx', $headers, []);
    $sheet = IOFactory::createReader('Xlsx')->load($this->path)->getActiveSheet();

    foreach (['Z' => 26, 'AA' => 27, 'AZ' => 52, 'BA' => 53, 'ZZ' => 702, 'AAA' => 703] as $column => $number) {
        expect($sheet->getCell($column . '1')->getValue())->toBe('Column ' . $number);
    }
});

it('continues on another sheet when one is full', function(): void {
    $writer = new XlsxWriter($this->path, $this->folder, 2);
    $writer->addRow(['Name'], true);

    foreach (['Ann', 'Bob', 'Cat', 'Dee'] as $name) {
        $writer->addRow([$name]);
    }

    $writer->save();
    $writer->cleanUp();
    $sheets = [];

    foreach (IOFactory::createReader('Xlsx')->load($this->path)->getAllSheets() as $sheet) {
        $sheets[$sheet->getTitle()] = array_merge(...$sheet->toArray(null, false, false));
    }

    expect($sheets)->toBe(['Sheet1' => ['Name', 'Ann'], 'Sheet2' => ['Bob', 'Cat'], 'Sheet3' => ['Dee']]);
});
