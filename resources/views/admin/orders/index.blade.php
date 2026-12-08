<x-admin.page title="Pedidos">
    {{-- ========== FILTRO POR ESTADO ========== --}}
    <div class="d-flex flex-wrap gap-2 mb-4" data-reveal="left">
        <a href="{{ route('admin.orders.index') }}" @class(['btn shadow-sm', 'btn-brand' => ! $status, 'btn-light' => $status])>
            Todos <span class="ms-1 opacity-75">{{ $counts->sum() }}</span>
        </a>
        @foreach (array_keys(\App\Models\Order::STATUSES) as $key)
            <a href="{{ route('admin.orders.index', ['estado' => $key]) }}" @class(['btn shadow-sm text-capitalize', 'btn-brand' => $status === $key, 'btn-light' => $status !== $key])>
                {{ $key }} <span class="ms-1 opacity-75">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
        <a href="{{ route('admin.orders.export', ['format' => 'xlsx', ...request()->query()]) }}" class="btn btn-outline-success shadow-sm ms-auto">
            <i class="bi bi-file-earmark-excel me-1"></i>Exportar Excel
        </a>
        <a href="{{ route('admin.orders.export', ['format' => 'pdf', ...request()->query()]) }}" class="btn btn-outline-danger shadow-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i>Exportar PDF
        </a>
    </div>

    {{-- ========== TABLA ========== --}}
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden" data-reveal="up">
        @if ($orders->isEmpty())
            <div class="text-center p-5">
                <i class="bi bi-receipt display-4 text-body-tertiary"></i>
                <p class="lead mt-3 mb-0">No hay pedidos {{ $status ? 'en estado «'.$status.'»' : 'todavía' }}.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Pedido</th>
                            <th>Cliente</th>
                            <th>Fecha</th>
                            <th>Artículos</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Pago</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td class="fw-semibold">#{{ $order->id }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $order->user->name }}</div>
                                    <small class="text-body-secondary">{{ $order->user->email }}</small>
                                </td>
                                <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $order->items_count }}</td>
                                <td class="fw-semibold text-brand"><x-price :amount="$order->total" /></td>
                                <td><x-order-status :status="$order->status" /></td>
                                <td><x-payment-status :status="$order->payment_status" /></td>
                                <td class="text-end"><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-dark">Ver</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-4 d-flex justify-content-center">{{ $orders->links() }}</div>
</x-admin.page>
