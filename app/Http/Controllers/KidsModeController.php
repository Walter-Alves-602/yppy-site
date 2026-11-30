<?php

namespace App\Http\Controllers;

use App\Support\KidsMode;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ativar e desativar o Modo Infantil (código de 4 dígitos escolhido pelo responsável).
 */
class KidsModeController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        if (KidsMode::active($request)) {
            return to_route('catalog.kids');
        }

        return Inertia::render('public/kids/Activate')
            ->withViewData(['seo' => new Seo(title: 'Ativar o Modo Infantil', index: false)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'digits:4', 'confirmed'],
            'pin_confirmation' => ['required'],
        ], [
            'pin.digits' => 'O código precisa ter 4 números.',
            'pin.confirmed' => 'Os dois códigos não são iguais.',
        ], ['pin' => 'código']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modo Infantil ligado. Para sair, use o código.']);

        return to_route('catalog.kids')->withCookie(KidsMode::activate($data['pin']));
    }

    public function confirmExit(Request $request): Response|RedirectResponse
    {
        if (! KidsMode::active($request)) {
            return to_route('catalog.kids');
        }

        return Inertia::render('public/kids/Exit')
            ->withViewData(['seo' => new Seo(title: 'Sair do Modo Infantil', index: false)]);
    }

    public function exit(Request $request): RedirectResponse
    {
        $pin = (string) $request->validate(['pin' => ['required', 'digits:4']], [
            'pin.digits' => 'O código tem 4 números.',
        ], ['pin' => 'código'])['pin'];

        if (! KidsMode::pinMatches($request, $pin)) {
            throw ValidationException::withMessages(['pin' => 'Código incorreto.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modo Infantil desligado.']);

        return redirect('/')->withCookie(KidsMode::deactivate());
    }
}
