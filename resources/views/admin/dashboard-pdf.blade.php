{{-- Reporte del dashboard para dompdf: sin JavaScript ni flexbox, así que todo es tablas y las gráficas son barras HTML. --}}
@php
    $brand = '#7b2d33';
    $maxSale = max(1, $salesChart->max());
    $maxUnits = max(1, $topProducts->max() ?? 1);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte del panel · Novena Studio</title>
    <style>
        @page { margin: 1.5cm 1.5cm 1.8cm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #2b2b2b; }
        h1 { font-size: 16pt; margin: 0; color: {{ $brand }}; }
        h2 { font-size: 11pt; margin: 0 0 8px; }
        .muted { color: #6c757d; }
        .section { margin-top: 16px; page-break-inside: avoid; }
        table { width: 100%; border-collapse: collapse; }
        .kpis td { border: 1px solid #dee2e6; padding: 8px; width: 16%; }
        .kpi-value { font-size: 14pt; font-weight: bold; }
        .grid th { background: #f1f1f1; text-align: left; padding: 5px; }
        .grid td { border-bottom: 1px solid #e9ecef; padding: 5px; }
        .right, .grid .right { text-align: right; }
        .sales td { vertical-align: bottom; text-align: center; padding: 0 1px; }
        .sales .bar { background: {{ $brand }}; }
        .sales .label { font-size: 6pt; color: #6c757d; padding-top: 3px; }
        .top td { padding: 3px 4px; }
        .top .bar { background: {{ $brand }}; height: 12px; }
        footer { position: fixed; bottom: -1.2cm; left: 0; right: 0; font-size: 8pt; color: #6c757d; }
    </style>
</head>
<body>
    <footer>
        Novena Studio · Reporte del panel
    </footer>

    <div class="muted">Novena Studio</div>
    <h1>Reporte del panel</h1>
    <div class="muted">
        Generado el {{ $generatedAt->format('d/m/Y H:i') }} por {{ auth()->user()->name }}
        ({{ \App\Models\User::ROLES[auth()->user()->role] }})
    </div>

    {{-- ========== INDICADORES ========== --}}
    <table class="kpis section">
        <tr>
            @can('manage-orders')
                <td><div class="muted">Ventas del mes</div><div class="kpi-value"><x-price :amount="$monthSales" /></div></td>
                <td><div class="muted">Pedidos pendientes</div><div class="kpi-value">{{ $pendingOrders }}</div></td>
                <td><div class="muted">Por pagar</div><div class="kpi-value">{{ $unpaidOrders }}</div></td>
            @endcan
            @can('manage-stock')
                <td><div class="muted">Productos agotados</div><div class="kpi-value">{{ $outOfStock }}</div></td>
                <td><div class="muted">Con stock bajo</div><div class="kpi-value">{{ $lowStock }}</div></td>
            @endcan
            @can('admin')
                <td><div class="muted">Clientes</div><div class="kpi-value">{{ $customers }}</div></td>
            @endcan
        </tr>
    </table>

    {{-- ========== VENTAS DE LOS ÚLTIMOS 30 DÍAS (barras verticales) ========== --}}
    @can('manage-orders')
        <div class="section">
            <h2>Ventas de los últimos 30 días</h2>
            <table class="sales">
                <tr>
                    @foreach ($salesChart as $day => $amount)
                        <td style="height: 120px">
                            <div class="bar" style="height: {{ $amount > 0 ? max(2, round($amount / $maxSale * 110)) : 0 }}px"></div>
                        </td>
                    @endforeach
                </tr>
                <tr>
                    @foreach ($salesChart as $day => $amount)
                        <td class="label">{{ substr($day, 0, 2) }}</td>
                    @endforeach
                </tr>
            </table>
            <div class="muted" style="font-size: 7pt">
                Del {{ $salesChart->keys()->first() }} al {{ $salesChart->keys()->last() }} · máximo diario: <x-price :amount="$maxSale" />
            </div>
        </div>
    @endcan

    {{-- ========== MÁS VENDIDOS (barras horizontales) ========== --}}
    <div class="section">
        <h2>Más vendidos</h2>
        @if ($topProducts->isEmpty())
            <p class="muted">Todavía no hay ventas.</p>
        @else
            <table class="top">
                @foreach ($topProducts as $name => $units)
                    <tr>
                        <td style="width: 30%">{{ $name }}</td>
                        <td style="width: 60%"><div class="bar" style="width: {{ round($units / $maxUnits * 100) }}%"></div></td>
                        <td class="right" style="width: 10%">{{ $units }} pzas</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    {{-- ========== TABLAS ========== --}}
    @can('manage-orders')
        <div class="section">
            <h2>Últimos pedidos</h2>
            <table class="grid">
                <tr><th>Pedido</th><th>Cliente</th><th>Fecha</th><th>Estado</th><th>Pago</th><th class="right">Total</th></tr>
                @forelse ($latestOrders as $order)
                    <tr>
                        <td>#{{ $order->id }}</td>
                        <td>{{ $order->user->name }}</td>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ ucfirst($order->status) }}</td>
                        <td>{{ ucfirst($order->payment_status) }}</td>
                        <td class="right"><x-price :amount="$order->total" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Todavía no hay pedidos.</td></tr>
                @endforelse
            </table>
        </div>
    @endcan

    @can('manage-stock')
        <div class="section">
            <h2>Por reabastecer</h2>
            <table class="grid">
                <tr><th>Producto</th><th class="right">Stock</th></tr>
                @forelse ($lowStockProducts as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td class="right">{{ $product->stock === 0 ? 'Agotado' : $product->stock.' pzas' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="muted">Todo el inventario está bien surtido.</td></tr>
                @endforelse
            </table>
        </div>
    @endcan
</body>
</html>
