<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Genera un .xlsx (encabezados en negritas + filas) y lo descarga. Lo usan las exportaciones del panel. */
class ExcelExport
{
    /**
     * Una sola hoja.
     *
     * @param  list<string>  $headers
     * @param  iterable<list<string|int|float|null>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): BinaryFileResponse
    {
        return self::downloadSheets($filename, ['Datos' => [$headers, $rows]]);
    }

    /**
     * Varias hojas: [nombre de la hoja => [encabezados, filas]].
     *
     * @param  array<string, array{0: list<string>, 1: iterable<list<string|int|float|null>>}>  $sheets
     */
    public static function downloadSheets(string $filename, array $sheets): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');

        $writer = new Writer;
        $writer->openToFile($path);
        $first = true;
        foreach ($sheets as $name => [$headers, $rows]) {
            if (! $first) {
                $writer->addNewSheetAndMakeItCurrent();
            }
            $first = false;
            $rows = collect($rows)->values();
            $sheet = $writer->getCurrentSheet()->setName($name);
            // Ancho de cada columna según su texto más largo (los anchos van antes de las filas en el .xlsx).
            foreach ($headers as $column => $header) {
                $longest = $rows->max(fn (array $row) => mb_strlen((string) ($row[$column] ?? ''))) ?? 0;
                $sheet->setColumnWidth(min(60, max(mb_strlen($header), $longest) + 3), $column + 1);
            }
            $writer->addRow(Row::fromValuesWithStyle($headers, new Style(fontBold: true)));
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues($row));
            }
        }
        $writer->close();

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
