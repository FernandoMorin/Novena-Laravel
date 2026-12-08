<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\ExcelExport;
use App\Services\PdfExport;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Inicio del panel: indicadores, gráficas y pendientes. La vista muestra a cada rol solo lo suyo. */
class DashboardController extends Controller
{
    /** Stock con el que un producto se considera "bajo". */
    public const LOW_STOCK = 5;

    public function __invoke(): View
    {
        return view('admin.dashboard', $this->stats());
    }

    /** Los mismos datos del dashboard como PDF (dompdf). Cada rol exporta solo lo que ve en pantalla. */
    public function pdf(): Response
    {
        return PdfExport::download('admin.dashboard-pdf', $this->stats(), 'reporte-novena-'.now()->format('Y-m-d').'.pdf');
    }

    /** Los mismos datos del dashboard en Excel, una hoja por sección. Cada rol exporta solo lo que ve en pantalla. */
    public function excel(): BinaryFileResponse
    {
        $stats = $this->stats();
        $orders = Gate::allows('manage-orders');
        $stock = Gate::allows('manage-stock');

        $indicators = array_filter([
            $orders ? ['Ventas del mes', (float) $stats['monthSales']] : null,
            $orders ? ['Pedidos pendientes', $stats['pendingOrders']] : null,
            $orders ? ['Por pagar', $stats['unpaidOrders']] : null,
            $stock ? ['Productos agotados', $stats['outOfStock']] : null,
            $stock ? ['Con stock bajo', $stats['lowStock']] : null,
            Gate::allows('admin') ? ['Clientes', $stats['customers']] : null,
        ]);

        $sheets = ['Indicadores' => [['Indicador', 'Valor'], array_values($indicators)]];
        if ($orders) {
            $sheets['Ventas 30 días'] = [['Día', 'Ventas'], $stats['salesChart']->map(fn (float $amount, string $day) => [$day, $amount])->values()];
        }
        $sheets['Más vendidos'] = [['Producto', 'Piezas'], $stats['topProducts']->map(fn ($units, string $name) => [$name, (int) $units])->values()];
        if ($orders) {
            $sheets['Últimos pedidos'] = [['Pedido', 'Cliente', 'Fecha', 'Estado', 'Pago', 'Total'], $stats['latestOrders']->map(fn (Order $order) => [
                $order->id, $order->user->name, $order->created_at->format('d/m/Y H:i'), $order->status, $order->payment_status, (float) $order->total,
            ])];
        }
        if ($stock) {
            $sheets['Por reabastecer'] = [['Producto', 'Stock'], $stats['lowStockProducts']->map(fn (Product $product) => [$product->name, $product->stock])];
        }

        return ExcelExport::downloadSheets('reporte-novena-'.now()->format('Y-m-d').'.xlsx', $sheets);
    }

    /** @return array<string, mixed> */
    private function stats(): array
    {
        $from = now()->subDays(29)->startOfDay();

        $salesByDay = Order::countedAsSale()->where('created_at', '>=', $from)
            ->selectRaw('date(created_at) as day, sum(total) as amount')
            ->groupBy('day')
            ->pluck('amount', 'day');

        return [
            'monthSales' => Order::countedAsSale()->where('created_at', '>=', now()->startOfMonth())->sum('total'),
            'pendingOrders' => Order::where('status', 'pendiente')->count(),
            'unpaidOrders' => Order::where('payment_status', '!=', 'aprobado')->where('status', '!=', 'cancelado')->count(),
            'outOfStock' => Product::active()->where('stock', 0)->count(),
            'lowStock' => Product::active()->whereBetween('stock', [1, self::LOW_STOCK])->count(),
            'customers' => User::where('role', 'user')->count(),
            // Los 30 días completos, con 0 en los días sin ventas, para que la gráfica no salte fechas.
            'salesChart' => collect(range(29, 0))->mapWithKeys(fn (int $daysAgo) => [
                now()->subDays($daysAgo)->format('d/m') => (float) ($salesByDay[now()->subDays($daysAgo)->toDateString()] ?? 0),
            ]),
            'topProducts' => OrderItem::whereHas('order', fn ($query) => $query->countedAsSale())
                ->selectRaw('product_name, sum(quantity) as units')
                ->groupBy('product_name')
                ->orderByDesc('units')
                ->take(5)
                ->pluck('units', 'product_name'),
            'latestOrders' => Order::with('user')->latest()->take(5)->get(),
            'lowStockProducts' => Product::active()->where('stock', '<=', self::LOW_STOCK)->orderBy('stock')->take(5)->get(),
        ];
    }
}
