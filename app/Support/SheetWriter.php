<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class SheetWriter
{
    // Writes a row from column A, storing text as text so a value starting with = is never run as a formula.
    public static function row(Worksheet $sheet, int $row, array $values, bool $bold = false): void
    {
        foreach (array_values($values) as $index => $value) {
            $cell = $sheet->getCell([$index + 1, $row]);

            if (is_int($value) || is_float($value)) {
                $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);
            } else {
                $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
            }
        }

        if ($bold && $values !== []) {
            $last = Coordinate::stringFromColumnIndex(count($values));
            $sheet->getStyle("A{$row}:{$last}{$row}")->getFont()->setBold(true);
        }
    }

    // Writes a list of ['values' => [...], 'bold' => bool] rows from the top and widens the columns to fit.
    public static function fill(Worksheet $sheet, array $rows): void
    {
        foreach ($rows as $index => $row) {
            self::row($sheet, $index + 1, $row['values'], $row['bold'] ?? false);
        }

        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }
}
