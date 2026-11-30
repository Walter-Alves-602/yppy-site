<?php

namespace App\Http\Controllers;

use App\Enums\ReviewStatus;
use App\Models\AuthorshipClaim;
use App\Models\Creator;
use App\Models\User;
use App\Notifications\AuthorshipClaimSubmitted;
use App\Support\Seo;
use App\Support\TeamMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Esta obra é minha": autor com conta pede para ser ligado a um produtor que já tem obras no site.
 * Nada muda até a curadoria aprovar.
 */
class AuthorshipClaimController extends Controller
{
    public function create(Request $request, Creator $creator): Response|RedirectResponse
    {
        $this->ensureClaimable($request->user(), $creator);

        $pending = AuthorshipClaim::where('user_id', $request->user()->id)->where('creator_id', $creator->id)
            ->where('status', ReviewStatus::Pending)->exists();

        return Inertia::render('public/claims/Create', [
            'creator' => [
                'name' => $creator->name,
                'url' => route('creators.show', $creator),
                'works' => $creator->works()->published()->orderBy('title')->get(['works.id', 'works.title'])->pluck('title')->unique()->values(),
            ],
            'pending' => $pending,
            'storeUrl' => route('claims.store', $creator),
        ])->withViewData(['seo' => new Seo(title: "Reivindicar autoria: {$creator->name}", index: false)]);
    }

    public function store(Request $request, Creator $creator): RedirectResponse
    {
        $user = $request->user();
        $this->ensureClaimable($user, $creator);

        $data = $request->validate([
            'message' => ['required', 'string', 'min:20', 'max:2000'],
            'evidence_urls' => ['required', 'array', 'min:1', 'max:5'],
            'evidence_urls.*' => ['required', 'url:http,https', 'max:500'],
        ], [
            'evidence_urls.required' => 'Envie pelo menos um link que comprove a autoria (rede social, portfólio, publicação original...).',
        ], [
            'message' => 'mensagem',
            'evidence_urls' => 'links de comprovação',
            'evidence_urls.*' => 'link',
        ]);

        $alreadyPending = AuthorshipClaim::where('user_id', $user->id)->where('creator_id', $creator->id)
            ->where('status', ReviewStatus::Pending)->exists();

        if (! $alreadyPending) {
            $claim = new AuthorshipClaim([
                'message' => trim($data['message']),
                'evidence_urls' => array_values(array_unique($data['evidence_urls'])),
            ]);
            $claim->forceFill(['user_id' => $user->id, 'creator_id' => $creator->id, 'status' => ReviewStatus::Pending])->save();
            TeamMail::send('author_applications', new AuthorshipClaimSubmitted($claim, $creator, $user));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pedido enviado! A curadoria vai analisar e você recebe a resposta por e-mail.']);

        return to_route('claims.create', $creator);
    }

    /**
     * Só produtores com obra publicada e ainda sem conta; e a conta não pode já ser de outro produtor.
     */
    private function ensureClaimable(User $user, Creator $creator): void
    {
        abort_unless($creator->works()->published()->exists(), 404);
        abort_if($creator->user_id !== null, 403, 'Este autor já está ligado a uma conta.');
        abort_if(Creator::where('user_id', $user->id)->exists(), 403, 'Sua conta já está ligada a um perfil de autor.');
    }
}
