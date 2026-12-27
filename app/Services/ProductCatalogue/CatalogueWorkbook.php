<?php

namespace App\Services\ProductCatalogue;

use Generator;
use Illuminate\Validation\ValidationException;
use XMLReader;
use XMLWriter;
use ZipArchive;

final class CatalogueWorkbook
{
    public const VERSION = 'MUWRID-1';

    public const IDENTIFIERS = ['sku', 'vendor_sku', 'barcode'];

    public static function columns(string $kind, bool $vendor): array
    {
        if ($kind === 'new') {
            return [
                ...($vendor ? [] : ['sku']),
                'vendor_sku', 'barcode', 'name_en', 'name_ar', 'description_en', 'description_ar',
                'primary_category_id', 'subcategory_id', 'brand_id', 'unit_id', 'vendor_cost', 'price',
                ...($vendor ? [] : ['vat_basis_points']),
                'stock_quantity', 'minimum_order', 'units_per_carton', 'weight_kg',
                'length_cm', 'width_cm', 'height_cm', 'vendor_remarks',
            ];
        }
        return [
            'vendor_sku', 'sku', 'barcode', ...($vendor ? [] : ['vendor_id']),
            'vendor_cost', 'price', 'stock_quantity', 'available',
            ...($kind === 'extended' ? ['name_en', 'name_ar', 'description_en', 'description_ar', ...($vendor ? [] : ['operational_status'])] : []),
        ];
    }

    public static function download(string $kind, bool $vendor, array $references): string
    {
        $columns = self::columns($kind, $vendor);
        $sample = [
            'vendor_sku' => 'V-001', 'sku' => 'MW-0001', 'name_en' => 'Sample product', 'name_ar' => 'منتج تجريبي',
            'description_en' => 'Sample description', 'description_ar' => 'وصف تجريبي', 'vendor_cost' => '25.00',
            'price' => '40.00', 'stock_quantity' => '250', 'available' => '1', 'minimum_order' => '1', 'vat_basis_points' => '1500',
        ];
        $sheets = [
            'Products' => [['Template', self::VERSION.':'.$kind], $columns],
            'Instructions' => [
                [__('product-workflow.import_instruction')],
                [__('product-workflow.import_required')],
                [__('product-workflow.import_identity')],
                [__($kind === 'new' ? 'product-workflow.import_values_new' : 'product-workflow.import_values')],
                [__('product-workflow.import_clear')],
            ],
            'Example' => [$columns, array_map(fn ($column) => $sample[$column] ?? null, $columns)],
            ...$references,
        ];

        return self::write($sheets);
    }

    public static function write(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'catalogue-xlsx-');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            unlink($path);
            throw new \RuntimeException('Could not create workbook.');
        }
        $contentTypes = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $rels = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $office = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $book = '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="'.$office.'"><sheets>';
        $index = 0;
        foreach ($sheets as $name => $rows) {
            $index++;
            $file = "worksheets/sheet{$index}.xml";
            $book .= '<sheet name="'.htmlspecialchars($name, ENT_XML1).'" sheetId="'.$index.'" r:id="rId'.$index.'"/>';
            $rels .= '<Relationship Id="rId'.$index.'" Type="'.$office.'/worksheet" Target="'.$file.'"/>';
            $contentTypes .= '<Override PartName="/xl/'.$file.'" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $zip->addFromString('xl/'.$file, self::sheet($rows));
        }
        $zip->addFromString('[Content_Types].xml', $contentTypes.'</Types>');
        $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$office.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $book.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rels.'<Relationship Id="rIdStyles" Type="'.$office.'/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf fontId="0" fillId="0" borderId="0" numFmtId="0"/></cellStyleXfs><cellXfs count="2"><xf fontId="0" fillId="0" borderId="0" numFmtId="0" xfId="0"/><xf fontId="0" fillId="0" borderId="0" numFmtId="49" xfId="0" applyNumberFormat="1"/></cellXfs></styleSheet>');
        if (! $zip->close()) {
            unlink($path);
            throw new \RuntimeException('Could not save workbook.');
        }

        return $path;
    }

    private static function sheet(array $rows): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNS(null, 'worksheet', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xml->startElement('cols');
        $xml->startElement('col');
        foreach (['min' => '1', 'max' => '80', 'width' => '23', 'style' => '1', 'customWidth' => '1'] as $key => $value) {
            $xml->writeAttribute($key, $value);
        }
        $xml->endElement();
        $xml->endElement();
        $xml->startElement('sheetData');
        foreach ($rows as $number => $row) {
            $xml->startElement('row');
            $xml->writeAttribute('r', (string) ($number + 1));
            foreach ($row as $value) {
                $xml->startElement('c');
                $xml->writeAttribute('t', 'inlineStr');
                $xml->writeAttribute('s', '1');
                $xml->startElement('is');
                $xml->writeElement('t', (string) $value);
                $xml->endElement();
                $xml->endElement();
            }
            $xml->endElement();
        }
        $xml->endDocument();

        return $xml->outputMemory();
    }

    public static function rows(string $path, string $kind, bool $vendor): Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            self::invalid();
        }
        try {
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $size += $stat['size'];
                if ($size > 48 * 1024 * 1024 || $zip->numFiles > 160 || str_contains(strtolower($stat['name']), 'vbaproject')) {
                    self::invalid();
                }
            }
            if (! $zip->statName('xl/workbook.xml') || ! $zip->statName('xl/worksheets/sheet1.xml')) {
                self::invalid();
            }
            $shared = [];
            if ($zip->statName('xl/sharedStrings.xml')) {
                $reader = self::reader($path, 'xl/sharedStrings.xml');
                try {
                    while ($reader->read()) {
                        self::noDoctype($reader);
                        if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                            $shared[] = self::text($reader);
                            if (count($shared) > 120000) {
                                self::invalid();
                            }
                        }
                    }
                } finally {
                    $reader->close();
                }
            }
            $reader = self::reader($path, 'xl/worksheets/sheet1.xml');
            try {
                $header = null;
                $versionSeen = false;
                $seen = 0;
                $previous = 0;
                while ($reader->read()) {
                    self::noDoctype($reader);
                    if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
                        continue;
                    }
                    $number = (int) ($reader->getAttribute('r') ?: $previous + 1);
                    if ($number <= $previous || $number > 1048576) {
                        self::invalid();
                    }
                    $previous = $number;
                    $cells = self::row($reader, $shared);
                    if ($number === 1) {
                        if (($cells[1]['value'] ?? null) !== self::VERSION.':'.$kind || $cells[1]['formula']) {
                            self::invalid();
                        }
                        $versionSeen = true;
                        continue;
                    }
                    if ($number === 2) {
                        $header = array_column($cells, 'value');
                        $columns = self::columns($kind, $vendor);
                        // Older new-product templates also had available after stock_quantity and, for admins, vendor_id first.
                        $layout = $header;
                        if ($kind === 'new') {
                            if (! $vendor && ($layout[0] ?? null) === 'vendor_id') {
                                array_shift($layout);
                            }
                            $stock = array_search('stock_quantity', $layout, true);
                            if ($stock !== false && ($layout[$stock + 1] ?? null) === 'available') {
                                array_splice($layout, $stock + 1, 1);
                            }
                        }
                        if (! $versionSeen || $layout !== $columns || array_keys($cells) !== range(0, count($header) - 1)
                            || in_array(true, array_column($cells, 'formula'), true)) {
                            self::invalid();
                        }
                        continue;
                    }
                    if ($header === null) {
                        self::invalid();
                    }
                    $data = $errors = [];
                    foreach ($cells as $index => $cell) {
                        $key = $header[$index] ?? null;
                        if (! $key && $cell['value'] !== '') {
                            $errors['_row'][] = __('product-workflow.invalid_columns');
                            continue;
                        }
                        if ($cell['formula'] || ($cell['value'] !== '' && in_array($key, self::IDENTIFIERS, true) && ! $cell['text'])) {
                            $errors[$key ?? '_row'][] = __('product-workflow.invalid_cell');
                        }
                        if ($key && $cell['value'] !== '') {
                            $data[$key] = $cell['value'];
                        }
                    }
                    if ($data === [] && $errors === []) {
                        continue;
                    }
                    if (++$seen > config('product_catalogue.max_rows')) {
                        throw ValidationException::withMessages(['file' => __('product-workflow.import_too_many', ['max' => config('product_catalogue.max_rows')])]);
                    }

                    yield $number => [$data, $errors];
                }
                if (! $header || $seen === 0) {
                    self::invalid();
                }
            } finally {
                $reader->close();
            }
        } finally {
            $zip->close();
        }
    }

    public static function orderLines(string $path, int $maxRows, int $maxQuantity): array
    {
        $rows = [];
        foreach (self::sheetRows($path) as $number => $cells) {
            if ($number === 1) {
                if (array_keys($cells) !== [0, 1] || array_map('strtolower', array_column($cells, 'value')) !== ['sku', 'quantity']) {
                    self::invalid();
                }

                continue;
            }
            $values = array_filter(array_column($cells, 'value'), fn ($value) => $value !== '');
            if ($values === []) {
                continue;
            }
            $sku = $cells[0]['value'] ?? '';
            $quantity = $cells[1]['value'] ?? '';
            if (count($values) !== 2 || ! ($cells[0]['text'] ?? false) || $sku === '' || mb_strlen($sku) > 191
                || ! preg_match('/^[0-9]{1,7}$/D', $quantity) || (int) $quantity < 1 || (int) $quantity > $maxQuantity) {
                throw ValidationException::withMessages(['file' => __('buyer-order-create.file_row', ['row' => $number])]);
            }
            $rows[$number] = ['sku' => $sku, 'quantity' => (int) $quantity];
            if (count($rows) > $maxRows) {
                self::invalid();
            }
        }
        if ($rows === []) {
            self::invalid();
        }

        return $rows;
    }

    /**
     * Reads the first sheet as a header row plus data rows keyed by row number.
     * Each data row maps the header names (lower-cased) to ['value' => string, 'text' => bool]; blank rows are skipped.
     *
     * @return array{0: list<string>, 1: array<int, array<string, array{value: string, text: bool}>>}
     */
    public static function table(string $path, int $maxRows): array
    {
        $header = null;
        $rows = [];
        foreach (self::sheetRows($path) as $number => $cells) {
            if ($number === 1) {
                $header = [];
                foreach ($cells as $index => $cell) {
                    if ($cell['value'] !== '') {
                        $header[$index] = mb_strtolower($cell['value']);
                    }
                }
                if ($header === [] || count(array_unique($header)) !== count($header)) {
                    self::invalid();
                }

                continue;
            }
            $row = [];
            foreach ($cells as $index => $cell) {
                if ($cell['value'] === '') {
                    continue;
                }
                if (! isset($header[$index])) {
                    throw ValidationException::withMessages(['file' => __('order-import.unknown_column', ['row' => $number])]);
                }
                $row[$header[$index]] = ['value' => $cell['value'], 'text' => $cell['text']];
            }
            if ($row === []) {
                continue;
            }
            $rows[$number] = $row;
            if (count($rows) > $maxRows) {
                throw ValidationException::withMessages(['file' => __('order-import.too_many_rows', ['max' => $maxRows])]);
            }
        }
        if ($header === null || $rows === []) {
            self::invalid();
        }

        return [array_values($header), $rows];
    }

    /** Streams the first worksheet row by row, rejecting macros, formulas, oversized archives and out-of-order rows. */
    private static function sheetRows(string $path): Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            self::invalid();
        }

        try {
            $size = 0;
            if ($zip->numFiles > 100 || ! $zip->statName('xl/workbook.xml') || ! $zip->statName('xl/worksheets/sheet1.xml')) {
                self::invalid();
            }
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                $size += $entry['size'];
                if ($size > 8 * 1024 * 1024 || str_contains(strtolower($entry['name']), 'vbaproject')) {
                    self::invalid();
                }
            }

            $shared = [];
            if ($zip->statName('xl/sharedStrings.xml')) {
                $reader = self::reader($path, 'xl/sharedStrings.xml');
                try {
                    while ($reader->read()) {
                        self::noDoctype($reader);
                        if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                            $shared[] = self::text($reader);
                            if (count($shared) > 5000) {
                                self::invalid();
                            }
                        }
                    }
                } finally {
                    $reader->close();
                }
            }
            $reader = self::reader($path, 'xl/worksheets/sheet1.xml');
            try {
                $previous = 0;
                while ($reader->read()) {
                    self::noDoctype($reader);
                    if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
                        continue;
                    }
                    $number = (int) ($reader->getAttribute('r') ?: $previous + 1);
                    if ($number <= $previous || $number > 10000 || ($previous === 0 && $number !== 1)) {
                        self::invalid();
                    }
                    $previous = $number;
                    $cells = self::row($reader, $shared);
                    if (in_array(true, array_column($cells, 'formula'), true)) {
                        self::invalid();
                    }

                    yield $number => $cells;
                }
            } finally {
                $reader->close();
            }
        } finally {
            $zip->close();
        }
    }

    private static function reader(string $path, string $file): XMLReader
    {
        $reader = new XMLReader;
        if (! $reader->open('zip://'.$path.'#'.$file, null, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            self::invalid();
        }

        return $reader;
    }

    private static function text(XMLReader $reader): string
    {
        $content = $reader->readOuterXml();
        if (strlen($content) > 65536) {
            self::invalid();
        }
        $node = simplexml_load_string($content, options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($node === false) {
            self::invalid();
        }

        return implode('', array_map('strval', $node->xpath('.//*[local-name()="t"]') ?: []));
    }

    private static function row(XMLReader $reader, array $shared): array
    {
        $depth = $reader->depth;
        $cells = [];
        if ($reader->isEmptyElement) {
            return [];
        }
        while ($reader->read() && ! ($reader->nodeType === XMLReader::END_ELEMENT && $reader->depth === $depth)) {
            self::noDoctype($reader);
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'c') {
                continue;
            }
            $type = $reader->getAttribute('t');
            $reference = $reader->getAttribute('r');
            $index = count($cells);
            if ($reference && preg_match('/^([A-Z]{1,3})[0-9]+$/', $reference, $match)) {
                $index = 0;
                foreach (str_split($match[1]) as $letter) {
                    $index = $index * 26 + ord($letter) - 64;
                }
                $index--;
            }
            if ($index >= 80 || isset($cells[$index])) {
                self::invalid();
            }
            $raw = $reader->readOuterXml();
            if (strlen($raw) > 65536) {
                self::invalid();
            }
            $cell = simplexml_load_string($raw, options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            if ($cell === false) {
                self::invalid();
            }
            $content = (string) ($cell->xpath('./*[local-name()="v"]')[0] ?? '');
            $value = match ($type) {
                's' => $shared[(int) $content] ?? '',
                'inlineStr' => implode('', array_map('strval', $cell->xpath('.//*[local-name()="t"]') ?: [])),
                default => $content,
            };
            $text = in_array($type, ['s', 'inlineStr', 'str'], true);
            if (! $text && preg_match('/\A-?[0-9]+(?:\.[0-9]+)?(?:E[+-]?[0-9]{1,2})?\z/i', $value) && preg_match('/[.E]/i', $value)) {
                // Excel stores a calculated 69.60 as 69.599999999999994; read the number it shows.
                $value = rtrim(rtrim(sprintf('%.9F', (float) $value), '0'), '.');
            }
            $cells[$index] = ['value' => trim($value), 'text' => $text,
                'formula' => (bool) $cell->xpath('./*[local-name()="f"]')];
        }
        ksort($cells);

        return $cells;
    }

    private static function noDoctype(XMLReader $reader): void
    {
        if ($reader->nodeType === XMLReader::DOC_TYPE) {
            self::invalid();
        }
    }

    private static function invalid(): never
    {
        throw ValidationException::withMessages(['file' => __('product-workflow.invalid_workbook')]);
    }
}
