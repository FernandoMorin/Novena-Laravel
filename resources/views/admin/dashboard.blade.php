<x-admin.page title="Inicio">
    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    @endpush

    {{-- ========== EXPORTAR ========== --}}
    <div class="d-flex justify-content-end gap-2 mb-3" data-reveal="right">
        <a href="{{ route('admin.report.excel') }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Exportar Excel</a>
        <a href="{{ route('admin.report') }}" class="btn btn-brand"><i class="bi bi-file-earmark-pdf me-1"></i>Exportar PDF</a>
    </div>

    {{-- ========== INDICADORES ========== --}}
    <div class="row g-3 mb-4" data-reveal="up">
        @can('manage-orders')
            <x-admin.stat icon="cash-stack" label="Ventas del mes"><x-price :amount="$monthSales" /></x-admin.stat>
            <x-admin.stat icon="hourglass-split" label="Pedidos pendientes" :href="route('admin.orders.index', ['estado' => 'pendiente'])">{{ $pendingOrders }}</x-admin.stat>
            <x-admin.stat icon="credit-card" label="Por pagar">{{ $unpaidOrders }}</x-admin.stat>
        @endcan
        @can('manage-stock')
            <x-admin.stat icon="x-octagon" label="Productos agotados" :href="route('admin.products.index', ['estado' => 'activos'])">{{ $outOfStock }}</x-admin.stat>
            <x-admin.stat icon="exclamation-triangle" label="Con stock bajo">{{ $lowStock }}</x-admin.stat>
        @endcan
        @can('admin')
            <x-admin.stat icon="people" label="Clientes" :href="route('admin.users.index', ['rol' => 'user'])">{{ $customers }}</x-admin.stat>
        @endcan
    </div>

    <div class="row g-4">
        {{-- ========== GRÁFICAS ========== --}}
        @can('manage-orders')
            <div class="col-lg-8" data-reveal="left">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">Ventas de los últimos 30 días</h2>
                        <div class="admin-chart">
                            <canvas data-chart="{{ json_encode(['type' => 'line', 'label' => 'Ventas', 'labels' => $salesChart->keys(), 'values' => $salesChart->values()]) }}"
                                    role="img" aria-label="Gráfica de ventas por día"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        @endcan
        <div @class(['col-lg-4' => auth()->user()->can('manage-orders'), 'col-lg-6' => ! auth()->user()->can('manage-orders')]) data-reveal="right">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Más vendidos</h2>
                    @if ($topProducts->isEmpty())
                        <p class="text-body-secondary mb-0">Todavía no hay ventas.</p>
                    @else
                        <div class="admin-chart">
                            <canvas data-chart="{{ json_encode(['type' => 'bar', 'label' => 'Piezas', 'labels' => $topProducts->keys(), 'values' => $topProducts->values()]) }}"
                                    role="img" aria-label="Gráfica de productos más vendidos"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ========== PENDIENTES ========== --}}
        @can('manage-orders')
            <div class="col-lg-7" data-reveal="left">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                    <div class="d-flex justify-content-between align-items-center px-4 pt-4 pb-2">
                        <h2 class="h5 mb-0">Últimos pedidos</h2>
                        <a href="{{ route('admin.orders.index') }}" class="small text-brand">Ver todos</a>
                    </div>
                    <table class="table table-hover align-middle mb-0">
                        <tbody>
                            @forelse ($latestOrders as $order)
                                <tr>
                                    <td class="ps-4"><a href="{{ route('admin.orders.show', $order) }}" class="link-dark fw-semibold">#{{ $order->id }}</a></td>
                                    <td>{{ $order->user->name }}</td>
                                    <td><x-price :amount="$order->total" /></td>
                                    <td class="pe-4 text-end"><x-order-status :status="$order->status" /></td>
                                </tr>
                            @empty
                                <tr><td class="text-body-secondary px-4">Todavía no hay pedidos.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endcan
        @can('manage-stock')
            <div @class(['col-lg-5' => auth()->user()->can('manage-orders'), 'col-lg-6' => ! auth()->user()->can('manage-orders')]) data-reveal="right">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                    <div class="d-flex justify-content-between align-items-center px-4 pt-4 pb-2">
                        <h2 class="h5 mb-0">Por reabastecer</h2>
                        <a href="{{ route('admin.products.index') }}" class="small text-brand">Ver productos</a>
                    </div>
                    <table class="table align-middle mb-0">
                        <tbody>
                            @forelse ($lowStockProducts as $product)
                                <tr>
                                    <td class="ps-4">{{ $product->name }}</td>
                                    <td class="pe-4 text-end">
                                        <span @class(['badge', 'text-bg-danger' => $product->stock === 0, 'text-bg-warning' => $product->stock > 0])>
                                            {{ $product->stock === 0 ? 'Agotado' : $product->stock.' pzas' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-body-secondary px-4">Todo el inventario está bien surtido.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endcan
    </div>
</x-admin.page>
