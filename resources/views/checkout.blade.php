<x-page title="Datos de entrega">
    {{-- Mercado Pago se abre en otra pestaña; esta muestra el aviso de abajo mientras el cliente paga. --}}
    <div class="card border-0 shadow-sm rounded-4 text-center p-5" data-pay-waiting hidden>
        <i class="bi bi-credit-card display-4 text-brand"></i>
        <p class="lead mt-3">Completa tu pago en la pestaña de Mercado Pago.</p>
        <p class="text-body-secondary">Cuando termines, abre tu pedido para ver que quedó pagado.</p>
        <div><a href="{{ route('orders.index') }}" class="btn btn-brand">Ir a mis pedidos</a></div>
    </div>

    <form method="post" action="{{ route('orders.store') }}" class="row g-4" target="_blank" data-pay-form>
        @csrf
        <div class="col-lg-8" data-reveal="left">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">¿A dónde te lo enviamos?</h2>

                    @if ($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <label for="address" class="form-label fw-semibold">Dirección</label>
                    <div class="input-group mb-2">
                        <input id="address" name="address" value="{{ old('address') }}" maxlength="255" required
                               placeholder="Calle, número, colonia, ciudad" autocomplete="street-address"
                               class="form-control @error('address') is-invalid @enderror">
                        <button type="button" class="btn btn-outline-dark" data-map-search><i class="bi bi-search me-1"></i>Buscar</button>
                    </div>
                    <p class="small text-body-secondary mb-3" data-map-status aria-live="polite">
                        Busca tu dirección o haz clic en el mapa; puedes arrastrar el marcador para ajustarla.
                    </p>

                    <x-map :lat="old('latitude', $studio['lat'])" :lng="old('longitude', $studio['lng'])" :zoom="old('latitude') ? 17 : 13" editable class="mb-3" />
                    <input type="hidden" name="latitude" value="{{ old('latitude') }}">
                    <input type="hidden" name="longitude" value="{{ old('longitude') }}">

                    <label for="phone" class="form-label fw-semibold">Teléfono (opcional)</label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" maxlength="20" autocomplete="tel"
                           class="form-control @error('phone') is-invalid @enderror" style="max-width: 16rem">
                </div>
            </div>
        </div>

        <div class="col-lg-4" data-reveal="right">
            <div class="card border-0 shadow-sm rounded-4 sticky-lg-top cart-summary">
                <div class="card-body p-4">
                    <h2 class="h5">Resumen</h2>
                    <ul class="list-unstyled my-3 small">
                        @foreach ($items as $item)
                            <li class="d-flex justify-content-between gap-2 mb-1">
                                <span>{{ $item->quantity }} × {{ $item->product->name }}</span>
                                <x-price :amount="$item->subtotal" />
                            </li>
                        @endforeach
                    </ul>
                    <div class="d-flex justify-content-between border-top pt-3 mb-3">
                        <span>Total</span>
                        <x-price :amount="$total" class="fs-4 fw-bold text-brand" />
                    </div>
                    <button type="submit" class="btn btn-brand w-100 btn-lg"><i class="bi bi-credit-card me-1"></i>Pagar</button>
                    <p class="small text-body-secondary text-center mt-2 mb-0">Se abrirá Mercado Pago en una pestaña nueva.</p>
                    <a href="{{ route('cart.index') }}" class="btn btn-link w-100 mt-2 text-dark">Volver al carrito</a>
                </div>
            </div>
        </div>
    </form>
</x-page>
