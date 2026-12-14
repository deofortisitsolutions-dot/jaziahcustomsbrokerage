<?php

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;

require dirname(__DIR__).'/vendor/autoload.php';

[$script, $path, $sheetName, $range, $mode] = array_pad($argv, 5, null);

if (! $path || ! $sheetName || ! $range || ! is_file($path)) {
    fwrite(STDERR, "Usage: php tools/inspect_workbook_range.php <path> <sheet> <range>\n");
    exit(1);
}

$workbook = IOFactory::load($path);
$sheet = $workbook->getSheetByName($sheetName);

if (! $sheet) {
    fwrite(STDERR, "Worksheet not found: {$sheetName}\n");
    exit(1);
}

[$start, $end] = str_contains($range, ':') ? explode(':', strtoupper($range), 2) : [strtoupper($range), strtoupper($range)];
[$startColumn, $startRow] = Coordinate::coordinateFromString($start);
[$endColumn, $endRow] = Coordinate::coordinateFromString($end);
$startColumnIndex = Coordinate::columnIndexFromString($startColumn);
$endColumnIndex = Coordinate::columnIndexFromString($endColumn);
$rows = [];

for ($row = (int) $startRow; $row <= (int) $endRow; $row++) {
    $values = [];
    for ($column = $startColumnIndex; $column <= $endColumnIndex; $column++) {
        $address = Coordinate::stringFromColumnIndex($column).$row;
        $cell = $sheet->getCell($address);
        $raw = $cell->getValue();
        $calculated = null;
        $calculationError = null;

        if (is_string($raw) && str_starts_with($raw, '=')) {
            try {
                $calculated = $cell->getCalculatedValue();
            } catch (Throwable $exception) {
                $calculationError = $exception->getMessage();
            }
        }

        if ($raw !== null && $raw !== '') {
            if ($mode === '--values') {
                $values[$address] = is_string($raw) && str_starts_with($raw, '=')
                    ? $cell->getOldCalculatedValue()
                    : $raw;

                continue;
            }

            $values[$address] = array_filter([
                'raw' => $mode === '--compact' && is_string($raw) && str_starts_with($raw, '=') ? '(formula)' : $raw,
                'calculated' => $calculated,
                'cached' => is_string($raw) && str_starts_with($raw, '=') ? $cell->getOldCalculatedValue() : null,
                'calculation_error' => $calculationError,
                'formatted' => $cell->getFormattedValue(),
                'format' => $cell->getStyle()->getNumberFormat()->getFormatCode(),
            ], static fn ($value) => $value !== null);
        }
    }

    if ($values) {
        $rows[(string) $row] = $values;
    }
}

echo json_encode([
    'file' => $path,
    'sheet' => $sheetName,
    'range' => $range,
    'rows' => $rows,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL;
