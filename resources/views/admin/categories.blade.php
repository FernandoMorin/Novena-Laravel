<x-admin.page title="Categorías">
    <div class="row g-4 align-items-start">
        {{-- ========== NUEVA CATEGORÍA ========== --}}
        <div class="col-lg-4" data-reveal="left">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h2 class="page-title h4 mb-3">Nueva categoría</h2>

                    @if ($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <form method="post" action="{{ route('admin.categories.store') }}" class="vstack gap-3">
                        @csrf
                        <div>
                            <label for="name" class="form-label fw-semibold">Nombre</label>
                            <input id="name" name="name" value="{{ old('name') }}" maxlength="100" required placeholder="Ej. Cerámica"
                                   class="form-control @error('name') is-invalid @enderror">
                        </div>
                        <div>
                            <label for="slug" class="form-label fw-semibold">Slug (opcional)</label>
                            <input id="slug" name="slug" value="{{ old('slug') }}" maxlength="100" placeholder="Se genera del nombre"
                                   class="form-control @error('slug') is-invalid @enderror">
                        </div>
                        <div>
                            <label for="description" class="form-label fw-semibold">Descripción</label>
                            <textarea id="description" name="description" rows="3" class="form-control">{{ old('description') }}</textarea>
                        </div>
                        <div>
                            <label for="display_order" class="form-label fw-semibold">Orden de aparición</label>
                            <input type="number" id="display_order" name="display_order" value="{{ old('display_order', 0) }}" class="form-control">
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', true))>
                            <label class="form-check-label" for="is_active">Activa</label>
                        </div>
                        <button type="submit" class="btn btn-brand">Guardar categoría</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- ========== LISTA ========== --}}
        <div class="col-lg-8" data-reveal="right">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                @if ($categories->isEmpty())
                    <p class="text-center text-body-secondary p-5 mb-0">Todavía no hay categorías.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Orden</th>
                                    <th>Categoría</th>
                                    <th>Productos</th>
                                    <th>Estado</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($categories as $category)
                                    <tr>
                                        <td>{{ $category->display_order }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $category->name }}</div>
                                            <small class="text-body-secondary">/{{ $category->slug }}</small>
                                        </td>
                                        <td>{{ $category->products_count }}</td>
                                        <td>
                                            @if ($category->is_active)
                                                <span class="badge text-bg-success">Activa</span>
                                            @else
                                                <span class="badge text-bg-secondary">Inactiva</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <form method="post" action="{{ route('admin.categories.destroy', $category) }}"
                                                  onsubmit="return confirm(@js('¿Eliminar la categoría «'.$category->name.'»? Sus '.$category->products_count.' productos quedarán sin categoría.'))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Eliminar</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-admin.page>
