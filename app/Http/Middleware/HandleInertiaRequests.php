<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Support\Curation;
use App\Support\KidsMode;
use App\Support\Pollen;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                // O que a interface pode mostrar (a autorização de verdade é feita no servidor).
                'can' => [
                    'usePanel' => $user && ($user->isStaff() || $user->hasRole(Role::Author)),
                    'review' => (bool) $user?->isReviewer(),
                    'staff' => (bool) $user?->isStaff(),
                    'admin' => (bool) $user?->hasRole(Role::Admin),
                ],
            ],
            // Itens aguardando curadoria (badge no menu); só calcula para curador/admin.
            'pendingReviews' => fn () => $user?->isReviewer() ? Curation::pendingCount() : 0,
            // Mensagens de contato não lidas (badge no menu); só para a equipe.
            'unreadMessages' => fn () => $user?->isStaff() ? ContactMessage::whereNull('read_at')->count() : 0,
            // Comentários denunciados aguardando análise (badge no menu); só para a equipe.
            'reportedComments' => fn () => $user?->isStaff() ? Comment::has('reports')->count() : 0,
            'pollenEnabled' => Pollen::enabled(),
            // Modo Infantil ligado neste aparelho (a interface esconde o que não é da área infantil).
            'kidsMode' => KidsMode::active($request),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
