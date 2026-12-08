<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/** Genera PDFs con dompdf (carta horizontal, número de página "1 / 2") y los descarga. */
class PdfExport
{
    /** @param  array<string, mixed>  $data */
    public static function download(string $view, array $data, string $filename): Response
    {
        $pdf = Pdf::loadView($view, [...$data, 'generatedAt' => now()])->setPaper('letter', 'landscape');

        // El total de páginas solo se conoce después de renderizar.
        $pdf->render();
        $canvas = $pdf->getDomPDF()->getCanvas();
        $canvas->page_text($canvas->get_width() - 85, $canvas->get_height() - 32, '{PAGE_NUM} / {PAGE_COUNT}', null, 8, [0.42, 0.46, 0.49]);

        return $pdf->download($filename);
    }

    /**
     * Una tabla (encabezados + filas), con las mismas columnas que la exportación a Excel.
     *
     * @param  list<string>  $headers
     * @param  iterable<list<string|int|float|null>>  $rows
     */
    public static function table(string $filename, string $title, array $headers, iterable $rows): Response
    {
        return self::download('admin.table-pdf', ['title' => $title, 'headers' => $headers, 'rows' => $rows], $filename);
    }
}
