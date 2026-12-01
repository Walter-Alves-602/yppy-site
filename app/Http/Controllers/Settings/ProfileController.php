<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use App\Notifications\AccountDeletionScheduled;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'birthDate' => ($request->user()->getAttributes()['birth_date'] ?? null) ? $request->user()->birth_date?->toDateString() : null,
            'username' => $request->user()->getAttributes()['username'] ?? null,
            'recommendationsEnabled' => (bool) ($request->user()->getAttributes()['recommendations_enabled'] ?? true),
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'hasPassword' => $request->user()->hasPassword(),
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Não apaga na hora: suspende e dá User::DELETION_GRACE_DAYS dias para desistir
        // (entrar de novo cancela; o comando accounts:purge apaga depois do prazo).
        $user->forceFill(['deletion_requested_at' => now()])->save();
        $deletesOn = $user->deletionDate() ?? now()->addDays(User::DELETION_GRACE_DAYS);

        try {
            $user->notify(new AccountDeletionScheduled($deletesOn));
        } catch (Throwable $e) {
            report($e);
        }

        Auth::logout();

        // Desconecta também os outros aparelhos.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Sua conta será excluída em '.$deletesOn->format('d/m/Y').'. Mudou de ideia? É só entrar de novo até lá.',
        ]);

        return redirect('/');
    }
}
