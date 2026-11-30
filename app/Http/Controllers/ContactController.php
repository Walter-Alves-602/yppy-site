<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Notifications\ContactMessageReceived;
use App\Support\IpHash;
use App\Support\Seo;
use App\Support\TeamMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    private const SENT = 'Mensagem enviada! A Yppy agradece o contato e responde assim que possível.';

    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('public/Contact', [
            'defaults' => ['name' => $user->name ?? '', 'email' => $user->email ?? ''],
        ])->withViewData(['seo' => new Seo(
            title: 'Contato',
            description: 'Fale com a Yppy Productions: dúvidas, parcerias, licenciamento e envio de obras.',
            url: route('contact'),
        )]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Campo-armadilha invisível: pessoas não preenchem, robôs sim. Finge sucesso.
        if (filled($request->input('website'))) {
            Inertia::flash('toast', ['type' => 'success', 'message' => self::SENT]);

            return back();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ], [], ['name' => 'nome', 'email' => 'e-mail', 'message' => 'mensagem']);

        $contact = new ContactMessage($data);
        $contact->forceFill([
            'user_id' => $request->user()?->id,
            'ip_hash' => IpHash::make($request->ip()),
        ])->save();

        // A mensagem já está salva (painel): o e-mail é só um aviso.
        TeamMail::send('contact', new ContactMessageReceived($contact));

        Inertia::flash('toast', ['type' => 'success', 'message' => self::SENT]);

        return back();
    }
}
