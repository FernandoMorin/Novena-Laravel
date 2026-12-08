{{-- Contenedor de las páginas del panel: título + pestañas (nav-pills); cada rol solo ve las suyas. --}}
@props(['title'])

<x-page :title="$title.' · Admin'" heading="">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4" data-reveal="left">
        <h1 class="page-title mb-0">Panel de administración</h1>
        <nav class="nav nav-pills admin-tabs bg-white rounded-pill p-1 shadow-sm">
            @foreach ([
                ['admin.index', 'admin.index', 'Inicio', 'staff'],
                ['admin.products.index', 'admin.products.*', 'Productos', 'manage-stock'],
                ['admin.categories.index', 'admin.categories.*', 'Categorías', 'admin'],
                ['admin.orders.index', 'admin.orders.*', 'Pedidos', 'manage-orders'],
                ['admin.users.index', 'admin.users.*', 'Usuarios', 'admin'],
            ] as [$route, $pattern, $label, $ability])
                @can($ability)
                    <a href="{{ route($route) }}" @class(['nav-link rounded-pill fw-semibold px-3', 'active' => request()->routeIs($pattern)])
                       @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                @endcan
            @endforeach
        </nav>
    </div>

    {{ $slot }}
</x-page>
