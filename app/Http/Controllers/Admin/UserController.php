<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Usuários e perfis (só admin). É aqui que se convida alguém para ser autor.
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'perfil' => ['nullable', Rule::enum(Role::class)],
        ]);

        $users = User::query()
            ->when($filters['q'] ?? null, fn (Builder $q, string $t) => $q->where(fn (Builder $w) => $w
                ->where('name', 'like', '%'.addcslashes($t, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes($t, '%_\\').'%')))
            ->when($filters['perfil'] ?? null, fn (Builder $q, string $role) => $q->whereIn('id', DB::table('role_user')->where('role', $role)->select('user_id')))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $roles = DB::table('role_user')->whereIn('user_id', $users->pluck('id'))->get()->groupBy('user_id');

        return Inertia::render('admin/users/Index', [
            'users' => $users->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'createdAt' => $u->created_at?->toIso8601String(),
                'roles' => ($roles[$u->id] ?? collect())->pluck('role')->values(),
            ]),
            'filters' => ['q' => $filters['q'] ?? '', 'perfil' => $filters['perfil'] ?? ''],
            'roles' => collect(Role::cases())->map(fn (Role $r) => ['value' => $r->value, 'label' => $r->label()]),
            'me' => $request->user()->id,
        ]);
    }

    public function updateRoles(Request $request, User $user): RedirectResponse
    {
        $wanted = collect($request->validate([
            'roles' => ['array'],
            'roles.*' => [Rule::enum(Role::class)],
        ])['roles'] ?? [])->map(fn ($r) => Role::from($r));

        // Evita o admin se trancar para fora do painel.
        if ($user->is($request->user()) && ! $wanted->contains(Role::Admin)) {
            return back()->withErrors(['roles' => 'Você não pode remover o seu próprio perfil de administrador.']);
        }

        foreach (Role::cases() as $role) {
            $wanted->contains($role) ? $user->grantRole($role, $request->user()) : $user->revokeRole($role);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Perfis de {$user->name} atualizados."]);

        return back();
    }
}
