<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mensagens do formulário de contato (equipe).
 */
class MessageController extends Controller
{
    public function index(): Response
    {
        $messages = ContactMessage::query()
            ->orderByRaw('read_at is not null')
            ->latest()
            ->paginate(30);

        return Inertia::render('admin/messages/Index', [
            'messages' => $messages->through(fn (ContactMessage $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'email' => $m->email,
                'message' => $m->message,
                'read' => $m->read_at !== null,
                'createdAt' => $m->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function toggleRead(ContactMessage $message): RedirectResponse
    {
        $message->forceFill(['read_at' => $message->read_at ? null : now()])->save();

        return back();
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mensagem apagada.']);

        return back();
    }
}
