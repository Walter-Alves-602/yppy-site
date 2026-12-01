<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Enums\WorkLicensing;
use App\Enums\WorkStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WorkRequest;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\Style;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Models\WorkRevision;
use App\Notifications\SubmittedForReview;
use App\Support\Curation;
use App\Support\Media\ImageOptimizer;
use App\Support\TeamMail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WorkController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'curadoria' => ['nullable', Rule::enum(ReviewStatus::class)],
        ]);

        $works = Work::query()
            // Autor vê só as próprias obras; a equipe vê todas.
            ->unless($user->isStaff(), fn (Builder $q) => $q->ownedBy($user))
            ->when($filters['q'] ?? null, fn (Builder $q, string $t) => $q->where('title', 'like', '%'.addcslashes($t, '%_\\').'%'))
            ->when($filters['curadoria'] ?? null, fn (Builder $q, string $s) => $q->where('review_status', $s))
            ->withCount('chapters')
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/works/Index', [
            'works' => $works->through(fn (Work $w) => [
                'id' => $w->id,
                'slug' => $w->slug,
                'title' => $w->title,
                'cover' => $w->coverUrl(400),
                'status' => $w->status->label(),
                'reviewStatus' => $w->review_status->value,
                'reviewStatusLabel' => $w->review_status->label(),
                'chapters' => $w->chapters_count,
                'updatedAt' => $w->updated_at?->toIso8601String(),
            ]),
            'filters' => ['q' => $filters['q'] ?? '', 'curadoria' => $filters['curadoria'] ?? ''],
            'reviewStatuses' => collect(ReviewStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
            'canCreate' => $user->can('create', Work::class),
            // Lixeira: obras removidas que um administrador pode restaurar.
            'removed' => $user->hasRole(Role::Admin)
                ? Work::onlyTrashed()->latest('deleted_at')->get(['id', 'title', 'deleted_at'])->map(fn (Work $w) => [
                    'id' => $w->id,
                    'title' => $w->title,
                    'deletedAt' => $w->deleted_at?->toIso8601String(),
                ])
                : [],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Work::class);

        return Inertia::render('admin/works/Form', $this->formData($request->user(), null));
    }

    public function store(WorkRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $work = DB::transaction(function () use ($user, $data, $request) {
            $work = new Work;
            $work->fill(collect($data)->only($work->getFillable())->all());
            $work->slug = $this->uniqueSlug($data['slug'] ?? null ?: $data['title']);
            $work->forceFill([
                'created_by' => $user->id,
                'review_status' => ReviewStatus::Draft,
                'is_featured' => $data['is_featured'] ?? false,
                'age_rating' => $data['age_rating'] ?? null,
                'age_rating_reason' => $data['age_rating_reason'] ?? null,
                'is_kids' => $data['is_kids'] ?? false,
                'licensing' => $data['licensing'] ?? null,
            ])->save();

            $this->syncRelations($work, $data, $request->credits(), $user);
            if ($file = $request->file('cover')) {
                $work->forceFill(['cover_path' => $this->storeCover($work, $file)])->save();
            }

            return $work;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Obra criada como rascunho. Quando estiver pronta, envie para a curadoria.']);

        return to_route('admin.works.edit', $work);
    }

    public function edit(Request $request, Work $work): Response
    {
        Gate::authorize('update', $work);

        return Inertia::render('admin/works/Form', $this->formData($request->user(), $work));
    }

    public function update(WorkRequest $request, Work $work): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        // Autor editando obra já aprovada: vira proposta (revisão) e a versão no ar não muda.
        if (! $user->isStaff() && $work->review_status === ReviewStatus::Approved) {
            return $this->proposeRevision($request, $work, $data);
        }

        DB::transaction(function () use ($work, $data, $user, $request) {
            $work->fill(collect($data)->only($work->getFillable())->except('age_rating')->all());
            if ($user->isStaff()) {
                if (filled($data['slug'] ?? null)) {
                    $work->slug = $data['slug'];
                }
                $work->forceFill(['licensing' => $data['licensing'] ?? null]);
            }
            if ($user->isReviewer()) {
                $work->forceFill([
                    'age_rating' => $data['age_rating'] ?? null,
                    'age_rating_reason' => $data['age_rating_reason'] ?? null,
                    'is_kids' => $data['is_kids'] ?? false,
                    'is_featured' => $data['is_featured'] ?? false,
                ]);
            }
            if ($file = $request->file('cover')) {
                $work->cover_path = $this->storeCover($work, $file);
            }
            // Recusada e editada pelo autor: volta a ser rascunho para reenviar.
            if ($work->review_status === ReviewStatus::Rejected && ! $user->isStaff()) {
                $work->review_status = ReviewStatus::Draft;
            }
            $work->save();
            $this->syncRelations($work, $data, $request->credits(), $user);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Obra salva.']);

        return to_route('admin.works.edit', $work);
    }

    /**
     * Autor envia a obra para a curadoria.
     */
    public function submit(Request $request, Work $work): RedirectResponse
    {
        Gate::authorize('update', $work);

        abort_unless(in_array($work->review_status, [ReviewStatus::Draft, ReviewStatus::Rejected], true), 422, 'Esta obra não está em rascunho.');

        $missing = array_keys(array_filter([
            'capa' => ! $work->cover_path,
            'sinopse' => blank($work->synopsis),
        ]));
        if ($missing) {
            return back()->withErrors(['submit' => 'Antes de enviar, preencha: '.implode(' e ', $missing).'.']);
        }

        $work->submitForReview();
        TeamMail::send('curation', new SubmittedForReview('Obra', $work->title, $request->user()->name));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Obra enviada para a curadoria.']);

        return to_route('admin.works.edit', $work);
    }

    /**
     * Remove a obra do site (soft delete). Exige digitar o título; fica em "Obras removidas"
     * e um administrador pode restaurá-la.
     */
    public function destroy(Request $request, Work $work): RedirectResponse
    {
        Gate::authorize('delete', $work);

        $typed = Str::lower(trim((string) $request->input('confirm_title')));
        if ($typed !== Str::lower(trim($work->title))) {
            return back()->withErrors(['confirm_title' => 'Digite o título da obra exatamente como aparece para confirmar.']);
        }

        $work->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "\"{$work->title}\" foi removida. Dá para restaurar em \"Obras removidas\"."]);

        return to_route('admin.works.index');
    }

    public function restore(int $id): RedirectResponse
    {
        $work = Work::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $work);

        $work->restore();
        Inertia::flash('toast', ['type' => 'success', 'message' => "\"{$work->title}\" foi restaurada."]);

        return to_route('admin.works.edit', $work->id);
    }

    // ------------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $data
     */
    private function proposeRevision(WorkRequest $request, Work $work, array $data): RedirectResponse
    {
        $changes = [];
        foreach (array_diff(WorkRevision::EDITABLE, ['age_rating', 'cover_path']) as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            $current = $work->{$field} instanceof \BackedEnum ? $work->{$field}->value : $work->{$field};
            if ((string) $current !== (string) ($data[$field] instanceof \BackedEnum ? $data[$field]->value : $data[$field])) {
                $changes[$field] = $data[$field];
            }
        }
        if ($file = $request->file('cover')) {
            $changes['cover_path'] = $this->storeCover($work, $file);
        }

        if ($changes === []) {
            Inertia::flash('toast', ['type' => 'info', 'message' => 'Nenhuma alteração para enviar.']);

            return to_route('admin.works.edit', $work);
        }

        $revision = $work->revisions()->make(['changes' => $changes]);
        $revision->forceFill(['submitted_by' => $request->user()->id, 'status' => ReviewStatus::Pending])->save();
        TeamMail::send('curation', new SubmittedForReview('Alteração de obra', $work->title, $request->user()->name));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Alterações enviadas para a curadoria. A versão no ar continua a mesma até a aprovação.']);

        return to_route('admin.works.edit', $work);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{id: int, role: string}>  $credits
     */
    private function syncRelations(Work $work, array $data, array $credits, User $user): void
    {
        $work->genres()->sync($data['genres'] ?? []);
        $work->tags()->sync($data['tags'] ?? []);

        $creators = collect($credits);

        // Autor sempre fica vinculado à própria obra (é assim que ele continua podendo editá-la).
        if (! $user->isStaff()) {
            $profile = $this->creatorProfile($user);
            if (! $creators->contains(fn (array $c) => $c['id'] === $profile->id)) {
                $creators->prepend(['id' => $profile->id, 'role' => 'author']);
            }
        }

        $work->creators()->detach();
        foreach ($creators->values() as $position => $c) {
            $work->creators()->attach($c['id'], ['role' => $c['role'], 'position' => $position]);
        }

        $work->links()->delete();
        foreach (array_values($data['links'] ?? []) as $position => $link) {
            $work->links()->create($link + ['position' => $position]);
        }
    }

    private function creatorProfile(User $user): Creator
    {
        // Consulta direta (não a relação em cache): o perfil pode ter sido criado há pouco.
        $creator = Creator::where('user_id', $user->id)->first();

        if (! $creator) {
            $creator = new Creator(['name' => $user->name, 'slug' => $this->uniqueSlug($user->name, 'creators')]);
            $creator->user_id = $user->id;
            $creator->save();
        }

        $user->setRelation('creator', $creator);

        return $creator;
    }

    private function storeCover(Work $work, UploadedFile $file): string
    {
        // Imagens grandes precisam de memória para o GD (o limite de megapixels já foi validado).
        @ini_set('memory_limit', '512M');

        $optimizer = new ImageOptimizer(Storage::disk('public'));
        $path = $optimizer->store($file->getRealPath(), "works/{$work->id}/cover", 1200, [400, 800])['path'];
        // Cópia JPEG para a prévia no WhatsApp/redes (não exibem WebP).
        $optimizer->jpegCopy($path);

        return $path;
    }

    private function uniqueSlug(string $source, string $table = 'works'): string
    {
        $base = Str::slug($source) ?: Str::lower(Str::random(8));
        $slug = $base;
        for ($i = 2; DB::table($table)->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(User $user, ?Work $work): array
    {
        $work?->load(['genres:id', 'tags:id', 'creators', 'links', 'revisions' => fn ($q) => $q->where('status', ReviewStatus::Pending)->latest()]);

        return [
            'work' => $work ? [
                'id' => $work->id,
                'slug' => $work->slug,
                'title' => $work->title,
                'alternative_title' => $work->alternative_title,
                'synopsis' => $work->synopsis,
                'status' => $work->status->value,
                'release_year' => $work->release_year,
                'is_adult' => $work->is_adult,
                'is_featured' => (bool) $work->is_featured,
                'age_rating' => $work->age_rating,
                'age_rating_reason' => $work->age_rating_reason,
                'is_kids' => $work->is_kids,
                'licensing' => $work->licensing?->value,
                'style_id' => $work->style_id,
                'seo_title' => $work->seo_title,
                'seo_description' => $work->seo_description,
                'cover' => $work->coverUrl(400),
                'genres' => $work->genres->pluck('id'),
                'tags' => $work->tags->pluck('id'),
                'creators' => $work->creators->map(fn (Creator $c) => ['id' => $c->id, 'role' => $c->pivot->role]),
                'links' => $work->links->map->only('label', 'url'),
                'reviewStatus' => $work->review_status->value,
                'reviewStatusLabel' => $work->review_status->label(),
                'reviewNotes' => $work->review_notes,
                'publicUrl' => route('works.show', $work),
                'pendingRevision' => $work->revisions->first() ? [
                    'createdAt' => $work->revisions->first()->created_at?->toIso8601String(),
                    'fields' => array_keys($work->revisions->first()->proposedChanges()),
                ] : null,
            ] : null,
            'options' => [
                'statuses' => collect(WorkStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
                'genres' => Genre::orderBy('name')->get(['id', 'name']),
                'styles' => Style::orderBy('name')->get(['id', 'name']),
                'licensings' => WorkLicensing::options(),
                'tags' => Tag::orderBy('name')->get(['id', 'name']),
                'creators' => Creator::orderBy('name')->get(['id', 'name']),
                'creatorRoles' => collect(Creator::ROLES)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
                'ageRatings' => collect(Curation::AGE_RATINGS)->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values(),
            ],
            'permissions' => [
                'staff' => $user->isStaff(),
                'review' => $user->isReviewer(),
                'delete' => $work && $user->can('delete', $work),
                // Autor em obra aprovada: alterações viram proposta e gêneros/produtores/links ficam com a equipe.
                'proposesRevision' => $work && ! $user->isStaff() && $work->review_status === ReviewStatus::Approved,
                'canSubmit' => $work && in_array($work->review_status, [ReviewStatus::Draft, ReviewStatus::Rejected], true),
            ],
            'maxMegapixels' => WorkRequest::MAX_MEGAPIXELS,
        ];
    }
}
