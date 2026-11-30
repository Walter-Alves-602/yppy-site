<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WalletEntry;
use App\Support\Pollen;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Carteira de Pólen: saldo e histórico. Privada: só o dono vê.
 */
class WalletController extends Controller
{
    public function show(Request $request): Response
    {
        abort_unless(Pollen::enabled(), 404);
        $user = $request->user();

        $entries = WalletEntry::query()
            ->where('user_id', $user->id)
            ->with('work:id,slug,title')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('settings/Wallet', [
            // Lido do banco: o saldo muda por incremento direto (o objeto em memória pode estar desatualizado).
            'balance' => (int) User::whereKey($user->id)->value('pollen_balance'),
            'earnedToday' => Pollen::earnedToday($user),
            'rules' => [
                'like' => Pollen::REWARDS['like'][0],
                'comment' => Pollen::REWARDS['comment'][0],
                'share' => Pollen::REWARDS['share'][0],
                'dailyLimit' => Pollen::DAILY_LIMIT,
                'shareDailyLimit' => Pollen::SHARE_DAILY_LIMIT,
            ],
            'entries' => $entries->through(fn (WalletEntry $e) => [
                'id' => $e->id,
                'amount' => $e->amount,
                'reason' => WalletEntry::REASONS[$e->reason] ?? $e->reason,
                'asAuthor' => str_starts_with($e->reason, 'author_'),
                'reversed' => $e->reversed_at !== null,
                'work' => $e->work ? ['title' => $e->work->title, 'url' => route('works.show', $e->work)] : null,
                'createdAt' => $e->created_at?->toIso8601String(),
            ]),
        ]);
    }
}
