<?php

require dirname(__DIR__).'/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$paths = array_slice($argv, 1);
if (! $paths) {
    fwrite(STDERR, "Usage: php tools/inspect_source_workbooks.php <workbook> [workbook...]\n");
    exit(1);
}

$result = [];
foreach ($paths as $path) {
    if (! is_file($path)) {
        $result[] = ['path' => $path, 'error' => 'File not found.'];

        continue;
    }

    $book = IOFactory::load($path);
    $sheets = [];
    foreach ($book->getWorksheetIterator() as $sheet) {
        $nonEmptyRows = 0;
        $formulaCells = 0;
        foreach ($sheet->getRowIterator(1, $sheet->getHighestDataRow()) as $row) {
            $hasValue = false;
            foreach ($row->getCellIterator('A', $sheet->getHighestDataColumn()) as $cell) {
                $value = $cell->getValue();
                if ($value !== null && $value !== '') {
                    $hasValue = true;
                }
                if (is_string($value) && str_starts_with($value, '=')) {
                    $formulaCells++;
                }
            }
            if ($hasValue) {
                $nonEmptyRows++;
            }
        }

        $sheets[] = [
            'name' => $sheet->getTitle(),
            'highest_row' => $sheet->getHighestDataRow(),
            'highest_column' => $sheet->getHighestDataColumn(),
            'non_empty_rows' => $nonEmptyRows,
            'formula_cells' => $formulaCells,
        ];
    }
    $book->disconnectWorksheets();

    $result[] = [
        'path' => realpath($path),
        'size_bytes' => filesize($path),
        'sha256' => hash_file('sha256', $path),
        'sheets' => $sheets,
    ];
}

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
