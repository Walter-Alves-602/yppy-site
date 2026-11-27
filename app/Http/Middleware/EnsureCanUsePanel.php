<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Painel /admin: equipe (admin, curador, editor) e autores.
 * O que cada um vê e pode fazer lá dentro é decidido pelas policies.
 */
class EnsureCanUsePanel
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && ($user->isStaff() || $user->hasRole(Role::Author)), 403);

        return $next($request);
    }
}
