<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Notifications\ContactMessageReceived;
use App\Support\IpHash;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ContactController extends Controller
{
    private const SENT = 'Mensagem enviada! A Yppy agradece o contato e responde assim que possível.';

    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('public/Contact', [
            'defaults' => ['name' => $user?->name ?? '', 'email' => $user?->email ?? ''],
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

        if ($to = config('yppy.contact_email')) {
            try {
                Notification::route('mail', $to)->notify(new ContactMessageReceived($contact));
            } catch (Throwable $e) {
                // A mensagem já está salva: o e-mail é só um aviso.
                Log::warning('Falha ao enviar aviso de contato', ['id' => $contact->id, 'erro' => $e->getMessage()]);
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => self::SENT]);

        return back();
    }
}
