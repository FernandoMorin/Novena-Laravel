{{-- Tarjeta de indicador del dashboard: <x-admin.stat icon="people" label="Clientes" :href="...">12</x-admin.stat> --}}
@props(['icon', 'label', 'href' => null])

<div class="col-6 col-lg">
    <div class="card border-0 shadow-sm rounded-4 h-100 position-relative">
        <div class="card-body p-3 p-lg-4 d-flex align-items-center gap-3">
            <i class="bi bi-{{ $icon }} fs-2 text-brand" aria-hidden="true"></i>
            <div>
                <div class="small text-body-secondary">{{ $label }}</div>
                <div class="fs-4 fw-bold">{{ $slot }}</div>
            </div>
        </div>
        @if ($href)
            <a href="{{ $href }}" class="stretched-link" aria-label="Ver {{ $label }}"></a>
        @endif
    </div>
</div>
