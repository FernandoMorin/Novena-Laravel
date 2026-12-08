<x-admin.page title="Usuarios">
    <div class="row g-4 align-items-start">
        {{-- ========== NUEVO USUARIO ========== --}}
        <div class="col-lg-4" data-reveal="left">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h2 class="page-title h4 mb-3">Nuevo usuario</h2>

                    @if ($errors->hasAny(['name', 'email', 'password']))
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <form method="post" action="{{ route('admin.users.store') }}" class="vstack gap-3">
                        @csrf
                        <div>
                            <label for="name" class="form-label fw-semibold">Nombre</label>
                            <input id="name" name="name" value="{{ old('name') }}" maxlength="100" required
                                   class="form-control @error('name') is-invalid @enderror">
                        </div>
                        <div>
                            <label for="email" class="form-label fw-semibold">Correo</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="100" required
                                   class="form-control @error('email') is-invalid @enderror">
                        </div>
                        <div>
                            <label for="password" class="form-label fw-semibold">Contraseña</label>
                            <input type="password" id="password" name="password" minlength="4" required
                                   class="form-control @error('password') is-invalid @enderror">
                        </div>
                        <div>
                            <label for="role" class="form-label fw-semibold">Rol</label>
                            <select id="role" name="role" class="form-select">
                                @foreach (\App\Models\User::ROLES as $key => $label)
                                    <option value="{{ $key }}" @selected(old('role', 'ventas') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Ventas atiende pedidos; Almacén ajusta existencias.</div>
                        </div>
                        <button type="submit" class="btn btn-brand">Crear usuario</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- ========== LISTA ========== --}}
        <div class="col-lg-8" data-reveal="right">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="{{ route('admin.users.index') }}" @class(['btn shadow-sm', 'btn-brand' => ! $role, 'btn-light' => $role])>
                    Todos <span class="ms-1 opacity-75">{{ $counts->sum() }}</span>
                </a>
                @foreach (\App\Models\User::ROLES as $key => $label)
                    <a href="{{ route('admin.users.index', ['rol' => $key]) }}" @class(['btn shadow-sm', 'btn-brand' => $role === $key, 'btn-light' => $role !== $key])>
                        {{ $label }} <span class="ms-1 opacity-75">{{ $counts[$key] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>

            @error('role')
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                @if ($users->isEmpty())
                    <p class="text-center text-body-secondary p-5 mb-0">No hay usuarios con ese rol.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Usuario</th>
                                    <th style="width: 11rem">Rol</th>
                                    <th>Pedidos</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                    @php($isMe = $user->is(auth()->user()))
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $user->name }} @if ($isMe)<span class="badge text-bg-light">Tú</span>@endif</div>
                                            <small class="text-body-secondary">{{ $user->email }}</small>
                                        </td>
                                        <td>
                                            <form method="post" action="{{ route('admin.users.update', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <select name="role" class="form-select form-select-sm" onchange="this.form.submit()" @disabled($isMe)
                                                        aria-label="Rol de {{ $user->name }}">
                                                    @foreach (\App\Models\User::ROLES as $key => $label)
                                                        <option value="{{ $key }}" @selected($user->role === $key)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </td>
                                        <td>{{ $user->orders_count }}</td>
                                        <td class="text-end">
                                            @unless ($isMe || $user->orders_count > 0)
                                                <form method="post" action="{{ route('admin.users.destroy', $user) }}"
                                                      onsubmit="return confirm(@js('¿Eliminar a «'.$user->name.'»?'))">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Eliminar</button>
                                                </form>
                                            @endunless
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="mt-4 d-flex justify-content-center">{{ $users->links() }}</div>
        </div>
    </div>
</x-admin.page>
