<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ExcelExport;
use App\Services\PdfExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.orders.index', [
            'status' => $this->status($request),
            'counts' => Order::selectRaw('status, count(*) as orders_count')->groupBy('status')->pluck('orders_count', 'status'),
            'orders' => $this->filtered($request)->paginate(15)->withQueryString(),
        ]);
    }

    /** Los pedidos de la lista (con el mismo filtro de estado) en Excel o PDF. */
    public function export(Request $request, string $format): BinaryFileResponse|Response
    {
        $filename = 'pedidos-'.now()->format('Y-m-d').'.'.$format;
        $headers = ['Pedido', 'Fecha', 'Cliente', 'Correo', 'Artículos', 'Total', 'Estado', 'Pago', 'Dirección de entrega'];
        $rows = $this->filtered($request)->get()->map(fn (Order $order) => [
            $order->id,
            $order->created_at->format('d/m/Y H:i'),
            $order->user->name,
            $order->user->email,
            $order->items_count,
            (float) $order->total,
            $order->status,
            $order->payment_status,
            $order->address,
        ]);

        return $format === 'pdf'
            ? PdfExport::table($filename, 'Pedidos'.($this->status($request) ? ' · '.ucfirst($this->status($request)) : ''), $headers, $rows)
            : ExcelExport::download($filename, $headers, $rows);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', ['order' => $order->load('user', 'items.product')]);
    }

    /** Cancelar devuelve el stock; un pedido cancelado ya no cambia (si no, el stock se contaría dos veces). */
    public function update(Request $request, Order $order): RedirectResponse
    {
        if ($order->status === 'cancelado') {
            return back()->withErrors(['status' => 'Un pedido cancelado ya no puede cambiar de estado.']);
        }

        $status = $request->validate(['status' => ['required', Rule::in(array_keys(Order::STATUSES))]])['status'];

        if (in_array($status, ['enviado', 'entregado'], true) && ! $order->isPaid()) {
            return back()->withErrors(['status' => 'El pedido aún no está pagado; no se puede enviar ni entregar.']);
        }

        DB::transaction(function () use ($order, $status) {
            if ($status === 'cancelado') {
                foreach ($order->items as $item) {
                    $item->product?->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => $status]);
        });

        return back()->with('status', "Pedido #{$order->id}: {$status}.");
    }

    private function status(Request $request): ?string
    {
        return in_array($request->input('estado'), array_keys(Order::STATUSES), true) ? $request->input('estado') : null;
    }

    private function filtered(Request $request): Builder
    {
        return Order::with('user')->withCount('items')
            ->when($this->status($request), fn ($query, string $status) => $query->where('status', $status))
            ->latest();
    }
}
