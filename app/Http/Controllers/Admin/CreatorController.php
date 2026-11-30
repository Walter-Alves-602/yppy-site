<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Creator;
use App\Models\User;
use App\Support\Media\ImageOptimizer;
use App\Support\Media\PageImageRule;
use App\Support\Pollen;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Produtores (autores, artistas...). Equipe; vincular a uma conta só admin.
 */
class CreatorController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';

        $creators = Creator::query()
            ->with('user:id,email')
            ->withCount('works')
            ->when($q, fn (Builder $b) => $b->where('name', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('admin/creators/Index', [
            'creators' => $creators->through(fn (Creator $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'photo' => $c->photoUrl(200),
                'works' => $c->works_count,
                'account' => $c->user?->email,
            ]),
            'q' => $q,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/creators/Form', ['creator' => null, 'canLinkAccount' => request()->user()->can('admin')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $creator = new Creator(['name' => $data['name'], 'bio' => $data['bio'] ?? null, 'affiliation' => $data['affiliation'] ?? null, 'links' => $this->links($data)]);
        $creator->slug = $this->uniqueSlug($data['name']);
        $creator->save();
        $this->afterSave($request, $creator, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Produtor cadastrado.']);

        return to_route('admin.creators.edit', $creator);
    }

    public function edit(Request $request, Creator $creator): Response
    {
        $creator->load('user:id,email');

        return Inertia::render('admin/creators/Form', [
            'creator' => [
                'id' => $creator->id,
                'name' => $creator->name,
                'bio' => $creator->bio,
                'affiliation' => $creator->affiliation,
                'publicUrl' => $creator->works()->published()->exists() ? route('creators.show', $creator) : null,
                'photo' => $creator->photoUrl(200),
                'instagram' => $creator->links['instagram'] ?? '',
                'site' => $creator->links['site'] ?? '',
                'accountEmail' => $creator->user->email ?? '',
            ],
            'canLinkAccount' => $request->user()->can('admin'),
        ]);
    }

    public function update(Request $request, Creator $creator): RedirectResponse
    {
        $data = $this->validated($request, $creator);
        $creator->update(['name' => $data['name'], 'bio' => $data['bio'] ?? null, 'affiliation' => $data['affiliation'] ?? null, 'links' => $this->links($data)]);
        $this->afterSave($request, $creator, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Produtor salvo.']);

        return back();
    }

    public function destroy(Creator $creator): RedirectResponse
    {
        if ($creator->works()->exists()) {
            return back()->withErrors(['delete' => 'Este produtor tem obras. Remova os créditos antes de apagar.']);
        }

        if ($creator->photo_path) {
            Storage::disk('public')->delete($creator->photo_path);
        }
        $creator->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Produtor apagado.']);

        return to_route('admin.creators.index');
    }

    // ------------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Creator $creator = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'affiliation' => ['nullable', 'string', 'max:100'],
            'instagram' => ['nullable', 'url:https', 'max:255'],
            'site' => ['nullable', 'url:http,https', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240', new PageImageRule],
        ];

        // Vincular a uma conta dá à pessoa o poder de editar as obras deste produtor: só admin.
        if ($request->user()->can('admin')) {
            $rules['account_email'] = ['nullable', 'email', 'exists:users,email'];
        }

        $data = $request->validate($rules, [
            'account_email.exists' => 'Nenhuma conta com este e-mail.',
        ], ['name' => 'nome', 'affiliation' => 'vínculo', 'photo' => 'foto', 'account_email' => 'e-mail da conta']);

        // Cada conta só pode estar ligada a um produtor.
        if (filled($data['account_email'] ?? null)) {
            $userId = User::where('email', $data['account_email'])->value('id');
            if (Creator::where('user_id', $userId)->when($creator, fn ($q) => $q->whereKeyNot($creator->id))->exists()) {
                throw ValidationException::withMessages(['account_email' => 'Esta conta já está ligada a outro produtor.']);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function afterSave(Request $request, Creator $creator, array $data): void
    {
        if ($file = $request->file('photo')) {
            @ini_set('memory_limit', '512M');
            $creator->photo_path = (new ImageOptimizer(Storage::disk('public')))
                ->store($file->getRealPath(), "creators/{$creator->id}/photo", 800, [200])['path'];
        }

        $linkedNow = false;
        if (array_key_exists('account_email', $data)) {
            $userId = filled($data['account_email']) ? User::where('email', $data['account_email'])->value('id') : null;
            $linkedNow = $userId !== null && $creator->user_id !== $userId;
            $creator->user_id = $userId;
        }

        $creator->save();

        // Ligado a uma conta pelo admin: o Pólen reservado vai para ela (retroativo).
        if ($linkedNow && ($owner = User::whereKey($creator->user_id)->first())) {
            Pollen::transferReserved($creator, $owner);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>|null
     */
    private function links(array $data): ?array
    {
        return array_filter(['instagram' => $data['instagram'] ?? null, 'site' => $data['site'] ?? null]) ?: null;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produtor';
        $slug = $base;
        for ($i = 2; Creator::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
