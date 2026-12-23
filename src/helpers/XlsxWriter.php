<?php
namespace verbb\formie\helpers;

use RuntimeException;
use ZipArchive;

/**
 * Writes an XLSX file a row at a time, without holding the rows in memory.
 *
 * Sheets and text go to temporary files in the workspace folder, since a ZIP archive can't be added
 * to in parts. The caller owns that folder and removes it, whether or not the file was saved.
 */
class XlsxWriter
{
    // Constants
    // =========================================================================

    // The rows a sheet can hold. Any more go on to another sheet.
    public const MAX_ROWS = 1048576;
    public const MAX_CELL_CHARACTERS = 32767;

    private const XML_HEADER = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";

    // Positions in the `cellXfs` list of styles.xml.
    private const STYLE_DEFAULT = 0;
    private const STYLE_HEADER = 1;
    private const STYLE_WRAPPED = 2;
    private const STYLE_HEADER_WRAPPED = 3;


    // Properties
    // =========================================================================

    private string $_path;
    private string $_workspace;
    private int $_maxRows;
    private mixed $_strings;
    private int $_stringCount = 0;
    private mixed $_sheet = null;
    private int $_sheetCount = 0;
    private int $_rowNumber = 0;
    private array $_columns = [];


    // Public Methods
    // =========================================================================

    public function __construct(string $path, string $workspace, int $maxRows = self::MAX_ROWS)
    {
        $this->_path = $path;
        $this->_workspace = $workspace;
        $this->_maxRows = $maxRows;
        $this->_strings = $this->_open('sharedStrings.xml');
        $this->_write($this->_strings, self::XML_HEADER . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">');
        $this->_startSheet();
    }

    public function addRow(array $values, bool $isHeader = false): void
    {
        if ($this->_rowNumber >= $this->_maxRows) {
            $this->_finishSheet();
            $this->_startSheet();
        }

        $this->_rowNumber++;
        $cells = '';

        foreach (array_values($values) as $index => $value) {
            if ($value !== null) {
                $cells .= $this->_cell($this->_column($index) . $this->_rowNumber, $value, $isHeader);
            }
        }

        $this->_write($this->_sheet, '<row r="' . $this->_rowNumber . '">' . $cells . '</row>');
    }

    public function save(): void
    {
        $this->_finishSheet();
        $this->_write($this->_strings, '</sst>');
        $this->_close($this->_strings);
        $this->_strings = null;

        $zip = new ZipArchive();

        if ($zip->open($this->_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create export file.');
        }

        $isAdded = $zip->addFromString('[Content_Types].xml', $this->_contentTypesXml())
            && $zip->addFromString('_rels/.rels', $this->_packageRelationshipsXml())
            && $zip->addFromString('xl/workbook.xml', $this->_workbookXml())
            && $zip->addFromString('xl/_rels/workbook.xml.rels', $this->_workbookRelationshipsXml())
            && $zip->addFromString('xl/styles.xml', $this->_stylesXml())
            && $zip->addFile($this->_workspace . '/sharedStrings.xml', 'xl/sharedStrings.xml');

        for ($number = 1; $number <= $this->_sheetCount; $number++) {
            $isAdded = $isAdded && $zip->addFile($this->_workspace . "/sheet$number.xml", "xl/worksheets/sheet$number.xml");
        }

        // The archive is only written, and the files above only read, when it's closed.
        if (!$zip->close() || !$isAdded) {
            throw new RuntimeException('Unable to write export file.');
        }
    }

    public function cleanUp(): void
    {
        foreach (array_filter([$this->_sheet, $this->_strings], 'is_resource') as $file) {
            fclose($file);
        }

        $this->_sheet = null;
        $this->_strings = null;
    }


    // Private Methods
    // =========================================================================

    private function _cell(string $reference, mixed $value, bool $isHeader): string
    {
        $style = $isHeader ? self::STYLE_HEADER : self::STYLE_DEFAULT;

        if (is_bool($value)) {
            return '<c r="' . $reference . '" s="' . $style . '" t="b"><v>' . (int)$value . '</v></c>';
        }

        if (is_int($value) || (is_float($value) && is_finite($value))) {
            return '<c r="' . $reference . '" s="' . $style . '"><v>' . $value . '</v></c>';
        }

        // Everything else is stored as text, so a value such as `=1+1` never becomes a formula.
        $text = (string)$value;

        if (mb_strlen($text) > self::MAX_CELL_CHARACTERS) {
            throw new RuntimeException('An export value is too long for a spreadsheet cell.');
        }

        // Excel only shows line breaks in cells that wrap.
        if (str_contains($text, "\n")) {
            $style = $isHeader ? self::STYLE_HEADER_WRAPPED : self::STYLE_WRAPPED;
        }

        $this->_write($this->_strings, '<si><t xml:space="preserve">' . $this->_escape($text) . '</t></si>');

        return '<c r="' . $reference . '" s="' . $style . '" t="s"><v>' . $this->_stringCount++ . '</v></c>';
    }

    private function _column(int $index): string
    {
        if (!isset($this->_columns[$index])) {
            $letters = '';

            for ($number = $index + 1; $number > 0; $number = intdiv($number - 1, 26)) {
                $letters = chr(65 + ($number - 1) % 26) . $letters;
            }

            $this->_columns[$index] = $letters;
        }

        return $this->_columns[$index];
    }

    private function _escape(string $text): string
    {
        // Excel reads `_x0009_` as a character code. Escape text that already looks like one, then use
        // the same form for control characters, which XML doesn't allow.
        $text = preg_replace('/_(?=x[\dA-Fa-f]{4}_)/', '_x005F_', $text);
        $text = preg_replace_callback('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', static fn($match) => sprintf('_x%04X_', ord($match[0])), $text);

        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
    }

    private function _startSheet(): void
    {
        $this->_sheetCount++;
        $this->_rowNumber = 0;
        $this->_sheet = $this->_open("sheet$this->_sheetCount.xml");
        $this->_write($this->_sheet, self::XML_HEADER . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>');
    }

    private function _finishSheet(): void
    {
        $this->_write($this->_sheet, '</sheetData></worksheet>');
        $this->_close($this->_sheet);
        $this->_sheet = null;
    }

    private function _open(string $name): mixed
    {
        $file = fopen($this->_workspace . '/' . $name, 'wb');

        if (!$file) {
            throw new RuntimeException('Unable to create export file.');
        }

        return $file;
    }

    private function _write(mixed $file, string $xml): void
    {
        if (fwrite($file, $xml) !== strlen($xml)) {
            throw new RuntimeException('Unable to write export file.');
        }
    }

    private function _close(mixed $file): void
    {
        if (!fclose($file)) {
            throw new RuntimeException('Unable to write export file.');
        }
    }

    private function _contentTypesXml(): string
    {
        $sheets = '';

        for ($number = 1; $number <= $this->_sheetCount; $number++) {
            $sheets .= '<Override PartName="/xl/worksheets/sheet' . $number . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return self::XML_HEADER . <<<XML
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
    <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
    {$sheets}
</Types>
XML;
    }

    private function _packageRelationshipsXml(): string
    {
        return self::XML_HEADER . <<<'XML'
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    private function _workbookXml(): string
    {
        $sheets = '';

        for ($number = 1; $number <= $this->_sheetCount; $number++) {
            $sheets .= '<sheet name="Sheet' . $number . '" sheetId="' . $number . '" r:id="sheet' . $number . '"/>';
        }

        return self::XML_HEADER . <<<XML
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>{$sheets}</sheets>
</workbook>
XML;
    }

    private function _workbookRelationshipsXml(): string
    {
        $sheets = '';

        for ($number = 1; $number <= $this->_sheetCount; $number++) {
            $sheets .= '<Relationship Id="sheet' . $number . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $number . '.xml"/>';
        }

        return self::XML_HEADER . <<<XML
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    {$sheets}
    <Relationship Id="styles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
    <Relationship Id="sharedStrings" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>
XML;
    }

    private function _stylesXml(): string
    {
        // The first two fills are reserved by Excel. The `cellXfs` order matches the style constants.
        return self::XML_HEADER . <<<'XML'
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="2">
        <font><sz val="12"/><color rgb="FF000000"/><name val="Calibri"/></font>
        <font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    </fonts>
    <fills count="3">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FF000000"/></patternFill></fill>
    </fills>
    <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
    <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
    <cellXfs count="4">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment wrapText="1"/></xf>
        <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment wrapText="1"/></xf>
    </cellXfs>
    <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>
XML;
    }
}
