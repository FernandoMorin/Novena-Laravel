<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $role = in_array($request->input('rol'), array_keys(User::ROLES), true) ? $request->input('rol') : null;

        return view('admin.users', [
            'role' => $role,
            'counts' => User::selectRaw('role, count(*) as users_count')->groupBy('role')->pluck('users_count', 'role'),
            'users' => User::withCount('orders')
                ->when($role, fn ($query) => $query->where('role', $role))
                ->orderBy('name')->paginate(15)->withQueryString(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        return redirect()->route('admin.users.index')->with('status', "Usuario «{$user->name}» creado como ".User::ROLES[$user->role].'.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['role' => 'No puedes cambiar tu propio rol.']);
        }

        $user->update($request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]]));

        return back()->with('status', "«{$user->name}» ahora es ".User::ROLES[$user->role].'.');
    }

    /** Borrar un usuario borra sus pedidos (cascade), así que solo se permite si no tiene ninguno. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['role' => 'No puedes eliminar tu propia cuenta.']);
        }

        if ($user->orders()->exists()) {
            return back()->withErrors(['role' => "«{$user->name}» tiene pedidos y no se puede eliminar."]);
        }

        $user->delete();

        return back()->with('status', "Usuario «{$user->name}» eliminado.");
    }
}
