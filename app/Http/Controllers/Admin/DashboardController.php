<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Work;
use App\Support\Curation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $myWorks = Work::query()
            ->unless($user->isStaff(), fn (Builder $q) => $q->ownedBy($user))
            ->selectRaw('review_status, count(*) as total')
            ->groupBy('review_status')
            ->pluck('total', 'review_status');

        return Inertia::render('admin/Dashboard', [
            'works' => collect(ReviewStatus::cases())->map(fn (ReviewStatus $s) => [
                'status' => $s->value,
                'label' => $s->label(),
                'total' => (int) ($myWorks[$s->value] ?? 0),
            ]),
            'pending' => $user->isReviewer() ? Curation::pending() : null,
            'unreadMessages' => $user->isStaff() ? ContactMessage::whereNull('read_at')->count() : null,
            'canCreate' => $user->can('create', Work::class),
        ]);
    }
}
