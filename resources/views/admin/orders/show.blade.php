<x-admin.page :title="'Pedido #'.$order->id">
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4" data-reveal="left">
        <a href="{{ route('admin.orders.index') }}" class="text-brand text-decoration-none"><i class="bi bi-arrow-left"></i> Pedidos</a>
        <h2 class="h3 mb-0 product-detail-name fst-italic">Pedido #{{ $order->id }}</h2>
        <x-order-status :status="$order->status" />
        <x-payment-status :status="$order->payment_status" />
    </div>

    <div class="row g-4 align-items-start">
        {{-- ========== ARTÍCULOS ========== --}}
        <div class="col-lg-8" data-reveal="left">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Producto</th>
                                <th>Precio</th>
                                <th>Cantidad</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            @if ($item->product)
                                                <img src="{{ asset($item->product->image_path) }}" alt="" class="rounded cart-thumb">
                                            @endif
                                            <span class="fw-semibold">{{ $item->product_name }}</span>
                                        </div>
                                    </td>
                                    <td><x-price :amount="$item->price" /></td>
                                    <td>{{ $item->quantity }}</td>
                                    <td class="text-end fw-semibold"><x-price :amount="$item->price * $item->quantity" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="fs-5">Total</th>
                                <th class="text-end"><x-price :amount="$order->total" class="fs-4 text-brand" /></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4 vstack gap-4" data-reveal="right">
            {{-- ========== CLIENTE ========== --}}
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h3 class="page-title h5 mb-3">Cliente</h3>
                    <dl class="mb-0">
                        <dt class="small text-body-secondary fw-normal">Nombre</dt>
                        <dd class="fw-semibold">{{ $order->user->name }}</dd>
                        <dt class="small text-body-secondary fw-normal">Correo</dt>
                        <dd class="fw-semibold"><a href="mailto:{{ $order->user->email }}" class="link-dark">{{ $order->user->email }}</a></dd>
                        <dt class="small text-body-secondary fw-normal">Fecha</dt>
                        <dd class="fw-semibold mb-0">{{ $order->created_at->format('d/m/Y H:i') }}</dd>
                    </dl>
                </div>
            </div>

            <x-delivery :order="$order" />

            {{-- ========== ESTADO ========== --}}
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h3 class="page-title h5 mb-3">Estado del pedido</h3>

                    @error('status')
                        <div class="alert alert-danger">{{ $message }}</div>
                    @enderror

                    @if ($order->status === 'cancelado')
                        <p class="text-body-secondary mb-0">Este pedido está cancelado y ya no puede cambiar de estado.</p>
                    @else
                        <form method="post" action="{{ route('admin.orders.update', $order) }}" class="vstack gap-3">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="status" class="form-label fw-semibold">Cambiar a</label>
                                <select id="status" name="status" class="form-select text-capitalize">
                                    @foreach (array_keys(\App\Models\Order::STATUSES) as $key)
                                        <option value="{{ $key }}" @selected($order->status === $key)
                                                @disabled(! $order->isPaid() && in_array($key, ['enviado', 'entregado'], true))>{{ $key }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-brand"
                                    onclick="return document.getElementById('status').value !== 'cancelado' || confirm('¿Cancelar el pedido? El stock regresará al inventario y ya no podrás cambiar su estado.')">
                                Actualizar estado
                            </button>
                            <small class="text-body-secondary">
                                @if ($order->isPaid())
                                    Pagado el {{ $order->paid_at?->format('d/m/Y H:i') }} (Mercado Pago #{{ $order->mp_payment_id }}).
                                @else
                                    Se podrá enviar cuando el cliente pague.
                                @endif
                                Si lo cancelas, el stock regresa al inventario.
                            </small>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-admin.page>
