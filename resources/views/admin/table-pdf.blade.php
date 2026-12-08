{{-- Listado en PDF (productos, pedidos) para dompdf. Los decimales se muestran como dinero. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} · Novena Studio</title>
    <style>
        @page { margin: 1.5cm 1.5cm 1.8cm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 8.5pt; color: #2b2b2b; }
        h1 { font-size: 16pt; margin: 0; color: #7b2d33; }
        .muted { color: #6c757d; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th { background: #f1f1f1; text-align: left; padding: 5px; }
        td { border-bottom: 1px solid #e9ecef; padding: 5px; }
        .num { text-align: right; white-space: nowrap; }
        footer { position: fixed; bottom: -1.2cm; left: 0; font-size: 8pt; color: #6c757d; }
    </style>
</head>
<body>
    <footer>Novena Studio · {{ $title }}</footer>

    <div class="muted">Novena Studio</div>
    <h1>{{ $title }}</h1>
    <div class="muted">
        Generado el {{ $generatedAt->format('d/m/Y H:i') }} por {{ auth()->user()->name }}
        ({{ \App\Models\User::ROLES[auth()->user()->role] }})
    </div>

    <table>
        <tr>
            @foreach ($headers as $header)
                <th>{{ $header }}</th>
            @endforeach
        </tr>
        @forelse ($rows as $row)
            <tr>
                @foreach ($row as $value)
                    <td @class(['num' => is_int($value) || is_float($value)])>
                        {{ is_float($value) ? '$'.number_format($value, 2) : $value }}
                    </td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($headers) }}" class="muted">Sin registros con los filtros seleccionados.</td></tr>
        @endforelse
    </table>
</body>
</html>
