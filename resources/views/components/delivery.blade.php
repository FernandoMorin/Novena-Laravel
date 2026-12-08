{{-- Tarjeta "Entrega" del detalle de un pedido (cliente y panel): dirección, teléfono y mapa. --}}
@props(['order'])

<div {{ $attributes->class('card border-0 shadow-sm rounded-4') }}>
    <div class="card-body p-4">
        <h3 class="page-title h5 mb-3">Entrega</h3>
        @if ($order->latitude !== null)
            <p class="fw-semibold mb-1">{{ $order->address }}</p>
            @if ($order->phone)
                <p class="small text-body-secondary mb-0"><i class="bi bi-telephone me-1"></i>{{ $order->phone }}</p>
            @endif
            <x-map :lat="$order->latitude" :lng="$order->longitude" class="map-sm my-3" />
            <a href="https://www.openstreetmap.org/?mlat={{ $order->latitude }}&mlon={{ $order->longitude }}#map=17/{{ $order->latitude }}/{{ $order->longitude }}"
               target="_blank" rel="noopener" class="small text-brand">Abrir en OpenStreetMap <i class="bi bi-box-arrow-up-right"></i></a>
        @else
            <p class="text-body-secondary mb-0">Este pedido no tiene dirección registrada.</p>
        @endif
    </div>
</div>
