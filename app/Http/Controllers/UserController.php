<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Users/Index', [
            'users' => User::with('roles:id,name')->latest()->paginate(15),
            'roles' => Role::orderBy('name')->pluck('name'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'exists:roles,name'],
        ]);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['role' => 'Вы не можете изменить свою собственную роль.']);
        }

        $losesAdmin = $user->hasRole('admin') && $data['role'] !== 'admin';
        if ($losesAdmin && ! User::role('admin')->whereKeyNot($user->id)->exists()) {
            return back()->withErrors(['role' => 'Нельзя понизить последнего администратора.']);
        }

        $user->syncRoles($data['role']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Роль пользователя обновлена.']);

        return back();
    }
}
