<x-admin.page title="Productos">
    {{-- ========== FILTROS ========== --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <form method="get" class="card-body p-4 row g-3 align-items-end" data-live-search>
            <div class="col-md">
                <label for="q" class="form-label fw-semibold">Buscar</label>
                <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nombre del producto…">
            </div>
            <div class="col-md-3">
                <label for="cat" class="form-label fw-semibold">Categoría</label>
                <select id="cat" name="cat" class="form-select" onchange="this.form.submit()">
                    <option value="">Todas las categorías</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('cat') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <span class="form-label fw-semibold d-block">Estado</span>
                <div class="btn-group" role="group" aria-label="Estado">
                    @foreach (['' => 'Todos', 'activos' => 'Activos', 'baja' => 'De baja'] as $value => $label)
                        <input type="radio" class="btn-check" name="estado" id="estado-{{ $value ?: 'todos' }}" value="{{ $value }}"
                               @checked((request('estado') ?? '') === $value) onchange="this.form.submit()">
                        <label class="btn btn-outline-brand" for="estado-{{ $value ?: 'todos' }}">{{ $label }}</label>
                    @endforeach
                </div>
            </div>
            <div class="col-auto">
                {{-- formaction: exporta con los filtros actuales del formulario (también los de la búsqueda en vivo). --}}
                <button type="submit" formaction="{{ route('admin.products.export', 'xlsx') }}" class="btn btn-outline-success">
                    <i class="bi bi-file-earmark-excel me-1"></i>Excel
                </button>
                <button type="submit" formaction="{{ route('admin.products.export', 'pdf') }}" class="btn btn-outline-danger">
                    <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                </button>
            </div>
            @can('admin')
            <div class="col-auto">
                <a href="{{ request()->fullUrlWithQuery(['nuevo' => 1, 'edit' => null]) }}" class="btn btn-brand">
                    <i class="bi bi-plus-lg me-1"></i>Nuevo producto
                </a>
            </div>
            @endcan
        </form>
    </div>

    @error('stock')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    {{-- ========== TABLA ========== --}}
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden" data-reveal="up" data-live-results aria-live="polite">
        @if ($products->isEmpty())
            <div class="text-center p-5">
                <i class="bi bi-box-seam display-4 text-body-tertiary"></i>
                <p class="lead mt-3 mb-0">No hay productos con esos filtros.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            @can('admin')
                            <th class="text-end">Acciones</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ asset($product->image_path) }}" alt="" class="rounded cart-thumb">
                                        <div>
                                            <div class="fw-semibold">{{ $product->name }}</div>
                                            <small class="text-body-secondary">ID #{{ $product->id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $product->category?->name ?? 'Sin categoría' }}</td>
                                <td class="fw-semibold text-brand"><x-price :amount="$product->price" /></td>
                                <td>
                                    <form method="post" action="{{ route('admin.products.stock', $product) }}" class="d-flex align-items-center gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="stock" value="{{ $product->stock }}" min="0" required
                                               @class(['form-control form-control-sm admin-stock-input', 'is-invalid' => $product->stock === 0])
                                               aria-label="Stock de {{ $product->name }}">
                                        <button type="submit" class="btn btn-sm btn-outline-dark" aria-label="Guardar stock de {{ $product->name }}"><i class="bi bi-check-lg"></i></button>
                                        @if ($product->stock === 0)
                                            <span class="badge text-bg-danger">Agotado</span>
                                        @elseif ($product->stock <= 5)
                                            <span class="badge text-bg-warning">Bajo</span>
                                        @endif
                                    </form>
                                </td>
                                <td>
                                    @if ($product->is_active)
                                        <span class="badge text-bg-success">Activo</span>
                                    @else
                                        <span class="badge text-bg-secondary">Dado de baja</span>
                                    @endif
                                    @if ($product->is_featured)
                                        <span class="badge text-bg-info">Destacado</span>
                                    @endif
                                </td>
                                @can('admin')
                                <td class="text-end text-nowrap">
                                    <a href="{{ request()->fullUrlWithQuery(['edit' => $product->id, 'nuevo' => null]) }}" class="btn btn-sm btn-outline-dark">Editar</a>
                                    @if ($product->is_active)
                                        <form method="post" action="{{ route('admin.products.destroy', $product) }}" class="d-inline"
                                              onsubmit="return confirm(@js('¿Dar de baja «'.$product->name.'»? Dejará de verse en la tienda.'))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Dar de baja</button>
                                        </form>
                                    @else
                                        <form method="post" action="{{ route('admin.products.restore', $product) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-success">Reactivar</button>
                                        </form>
                                    @endif
                                </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 pt-3 border-top">
                <small class="text-body-secondary mb-3">Mostrando {{ $products->firstItem() }}–{{ $products->lastItem() }} de {{ $products->total() }} productos</small>
                {{ $products->links() }}
            </div>
        @endif
    </div>

    {{-- ========== MODAL NUEVO / EDITAR ========== --}}
    @if ($showModal && auth()->user()->can('admin'))
        <div class="modal fade" id="product-modal" tabindex="-1" aria-labelledby="product-modal-title" aria-hidden="true" data-auto-show>
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form method="post" enctype="multipart/form-data" class="modal-content border-0 rounded-4"
                      action="{{ $editing ? route('admin.products.update', $editing) : route('admin.products.store') }}">
                    @csrf
                    @if ($editing)
                        @method('PUT')
                    @endif

                    <div class="modal-header px-4">
                        <h2 class="modal-title page-title h3 mb-0" id="product-modal-title">
                            {{ $editing ? 'Editar producto' : 'Nuevo producto' }}
                            @if ($editing)
                                <small class="fs-6 fw-normal fst-normal text-body-secondary">ID #{{ $editing->id }}</small>
                            @endif
                        </h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body p-4">
                        @if ($errors->any())
                            <div class="alert alert-danger">{{ $errors->first() }}</div>
                        @endif

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="name" class="form-label fw-semibold">Nombre</label>
                                <input id="name" name="name" value="{{ old('name', $editing?->name) }}" maxlength="100" required
                                       class="form-control @error('name') is-invalid @enderror">
                            </div>
                            <div class="col-md-4">
                                <label for="category_id" class="form-label fw-semibold">Categoría</label>
                                <select id="category_id" name="category_id" required class="form-select @error('category_id') is-invalid @enderror">
                                    <option value="">Selecciona…</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('category_id', $editing?->category_id) == $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="price" class="form-label fw-semibold">Precio</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" id="price" name="price" value="{{ old('price', $editing?->price) }}" step="0.01" min="0.01" required
                                           class="form-control @error('price') is-invalid @enderror">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="stock" class="form-label fw-semibold">Stock (piezas)</label>
                                <input type="number" id="stock" name="stock" value="{{ old('stock', $editing?->stock ?? 0) }}" min="0" required
                                       class="form-control @error('stock') is-invalid @enderror">
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label fw-semibold">Descripción</label>
                                <textarea id="description" name="description" rows="3" class="form-control">{{ old('description', $editing?->description) }}</textarea>
                            </div>
                            <div class="col-12 d-flex align-items-end gap-3">
                                @if ($editing)
                                    <img src="{{ asset($editing->image_path) }}" alt="Imagen actual" class="rounded admin-thumb-lg">
                                @endif
                                <div class="flex-grow-1">
                                    <label for="image" class="form-label fw-semibold">{{ $editing ? 'Nueva imagen (opcional)' : 'Imagen' }}</label>
                                    <input type="file" id="image" name="image" accept="image/*" @required(! $editing)
                                           class="form-control @error('image') is-invalid @enderror">
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1"
                                           @checked(old('is_featured', $editing?->is_featured))>
                                    <label class="form-check-label" for="is_featured">Producto destacado</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                           @checked(old('is_active', $editing?->is_active ?? true))>
                                    <label class="form-check-label" for="is_active">Activo (visible en la tienda)</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer px-4 bg-body-tertiary">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-brand">{{ $editing ? 'Guardar cambios' : 'Crear producto' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-admin.page>
