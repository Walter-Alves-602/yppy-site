<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\ChapterPage;
use App\Models\Work;
use App\Notifications\SubmittedForReview;
use App\Support\Media\ImageOptimizer;
use App\Support\Media\PageImageRule;
use App\Support\TeamMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Capítulos no painel. Páginas são enviadas uma por requisição (o navegador
 * manda em sequência), o que evita estourar o limite de upload da hospedagem.
 */
class ChapterController extends Controller
{
    public const PAGE_WIDTH = 1600;

    /** Deslocamento provisório ao renumerar páginas (cabe em SMALLINT UNSIGNED com folga). */
    public const TEMP_POSITION_OFFSET = 30000;

    public function index(Request $request, Work $work): Response
    {
        Gate::authorize('update', $work);

        return Inertia::render('admin/chapters/Index', [
            'work' => ['id' => $work->id, 'title' => $work->title],
            'chapters' => $work->chapters()->withCount('pages')->get()->map(fn (Chapter $c) => [
                'id' => $c->id,
                'title' => $c->displayTitle(),
                'position' => $c->position,
                'pages' => $c->pages_count,
                'reviewStatus' => $c->review_status->value,
                'reviewStatusLabel' => $c->review_status->label(),
                'publishedAt' => $c->published_at?->toIso8601String(),
                'canEdit' => $request->user()->can('update', $c),
            ]),
            'canCreate' => $request->user()->can('create', [Chapter::class, $work]),
        ]);
    }

    public function create(Work $work): Response
    {
        Gate::authorize('create', [Chapter::class, $work]);

        $next = (int) $work->chapters()->max('position') + 1;

        return Inertia::render('admin/chapters/Form', [
            'work' => ['id' => $work->id, 'title' => $work->title],
            'chapter' => null,
            'suggestedTitle' => "Capítulo {$next}",
        ]);
    }

    public function store(Request $request, Work $work): RedirectResponse
    {
        Gate::authorize('create', [Chapter::class, $work]);
        $data = $this->validated($request, $work);

        $chapter = new Chapter([
            'title' => $data['title'],
            'number' => $data['number'] ?? $this->numberFrom($data['title']),
            'volume' => $data['volume'] ?? null,
            'warning' => $data['warning'] ?? null,
        ]);
        $chapter->slug = $this->uniqueSlug($work, ($request->user()->isStaff() ? ($data['slug'] ?? null) : null) ?: $data['title']);
        $chapter->position = (int) $work->chapters()->max('position') + 1;
        $chapter->work()->associate($work);
        $chapter->forceFill(['created_by' => $request->user()->id, 'review_status' => ReviewStatus::Draft])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Capítulo criado. Agora envie as páginas.']);

        return to_route('admin.chapters.edit', $chapter);
    }

    public function edit(Request $request, Chapter $chapter): Response
    {
        Gate::authorize('update', $chapter);
        $chapter->load('work', 'pages');

        return Inertia::render('admin/chapters/Form', [
            'work' => ['id' => $chapter->work->id, 'title' => $chapter->work->title],
            'chapter' => [
                'id' => $chapter->id,
                'title' => $chapter->title,
                'number' => $chapter->number,
                'slug' => $chapter->slug,
                'volume' => $chapter->volume,
                'warning' => $chapter->warning,
                'reviewStatus' => $chapter->review_status->value,
                'reviewStatusLabel' => $chapter->review_status->label(),
                'reviewNotes' => $chapter->review_notes,
                'previewUrl' => route('chapters.show', [$chapter->work, $chapter]),
                'canSubmit' => in_array($chapter->review_status, [ReviewStatus::Draft, ReviewStatus::Rejected], true),
                'canDelete' => $request->user()->can('delete', $chapter),
                'pages' => $chapter->pages->map(fn (ChapterPage $p) => [
                    'id' => $p->id,
                    'position' => $p->position,
                    'url' => $p->url(),
                    'width' => $p->width,
                    'height' => $p->height,
                ]),
            ],
            'staff' => $request->user()->isStaff(),
            'maxMegapixels' => PageImageRule::MAX_MEGAPIXELS,
        ]);
    }

    public function update(Request $request, Chapter $chapter): RedirectResponse
    {
        Gate::authorize('update', $chapter);
        $data = $this->validated($request, $chapter->work, $chapter);

        $chapter->fill([
            'title' => $data['title'],
            'number' => $data['number'] ?? $this->numberFrom($data['title']),
            'volume' => $data['volume'] ?? null,
            'warning' => $data['warning'] ?? null,
        ]);
        if ($request->user()->isStaff() && filled($data['slug'] ?? null)) {
            $chapter->slug = $data['slug'];
        }
        $chapter->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Capítulo salvo.']);

        return back();
    }

    public function submit(Request $request, Chapter $chapter): RedirectResponse
    {
        Gate::authorize('update', $chapter);
        abort_unless(in_array($chapter->review_status, [ReviewStatus::Draft, ReviewStatus::Rejected], true), 422);

        if (! $chapter->pages()->exists()) {
            return back()->withErrors(['submit' => 'Envie ao menos uma página antes de mandar para a curadoria.']);
        }

        $chapter->submitForReview();
        TeamMail::send('curation', new SubmittedForReview('Capítulo', "{$chapter->work->title} — {$chapter->displayTitle()}", $request->user()->name));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Capítulo enviado para a curadoria.']);

        return back();
    }

    public function destroy(Chapter $chapter): RedirectResponse
    {
        Gate::authorize('delete', $chapter);
        $work = $chapter->work;

        $paths = $chapter->pages()->pluck('path')->all();
        $chapter->delete();
        Storage::disk('public')->delete($paths);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Capítulo removido.']);

        return to_route('admin.chapters.index', $work);
    }

    // ---------------------------------------------------------------- páginas

    /**
     * Recebe UMA página e a coloca no fim do capítulo.
     */
    public function storePage(Request $request, Chapter $chapter): RedirectResponse
    {
        Gate::authorize('update', $chapter);
        $request->validate(
            ['page' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:30720', new PageImageRule]],
            [],
            ['page' => 'página'],
        );

        @ini_set('memory_limit', '512M');
        $position = (int) $chapter->pages()->max('position') + 1;
        $result = (new ImageOptimizer(Storage::disk('public')))->store(
            $request->file('page')->getRealPath(),
            sprintf('works/%d/chapters/%d/%03d', $chapter->work_id, $chapter->id, $position),
            self::PAGE_WIDTH,
        );

        $chapter->pages()->create([
            'position' => $position,
            'path' => $result['path'],
            'width' => $result['width'],
            'height' => $result['height'],
            'size_bytes' => $result['size'],
        ]);

        return back();
    }

    /**
     * Nova ordem das páginas (lista de IDs na ordem desejada).
     */
    public function reorderPages(Request $request, Chapter $chapter): RedirectResponse
    {
        Gate::authorize('update', $chapter);
        $ids = $request->validate([
            'pages' => ['required', 'array'],
            'pages.*' => ['integer', Rule::exists('chapter_pages', 'id')->where('chapter_id', $chapter->id)],
        ])['pages'];

        abort_unless(count(array_unique($ids)) === $chapter->pages()->count(), 422, 'A lista precisa ter todas as páginas.');

        $this->renumber($chapter, $ids);

        return back();
    }

    public function destroyPage(ChapterPage $page): RedirectResponse
    {
        $chapter = $page->chapter;
        Gate::authorize('update', $chapter);

        Storage::disk('public')->delete($page->path);
        $page->delete();
        $this->renumber($chapter, $chapter->pages()->pluck('id')->map(fn ($id) => (int) $id)->all());

        return back();
    }

    // ------------------------------------------------------------------------

    /**
     * Reposiciona as páginas 1..n. Usa posições temporárias para não violar
     * a chave única (capítulo, posição) no meio da troca.
     *
     * @param  array<int, int|string>  $ids  IDs na nova ordem
     */
    private function renumber(Chapter $chapter, array $ids): void
    {
        DB::transaction(function () use ($chapter, $ids) {
            // A coluna é SMALLINT UNSIGNED (máx. 65535) no MySQL: o deslocamento provisório
            // precisa caber nela (antes era +100000 e o MySQL recusava a troca).
            $chapter->pages()->update(['position' => DB::raw('position + '.self::TEMP_POSITION_OFFSET)]);
            foreach (array_values($ids) as $i => $id) {
                $chapter->pages()->whereKey($id)->update(['position' => $i + 1]);
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Work $work, ?Chapter $chapter = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:20'],
            'volume' => ['nullable', 'string', 'max:20'],
            'warning' => ['nullable', 'string', 'max:1000'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('chapters', 'slug')->where('work_id', $work->id)->ignore($chapter?->id)],
        ], [], ['title' => 'título', 'number' => 'número', 'warning' => 'aviso de conteúdo', 'slug' => 'endereço']);
    }

    private function numberFrom(string $title): ?string
    {
        return preg_match('/(\d+(?:[.,]\d+)?)\s*$/u', $title, $m) ? str_replace(',', '.', $m[1]) : null;
    }

    private function uniqueSlug(Work $work, string $source): string
    {
        $base = Str::slug($source) ?: 'capitulo';
        $slug = $base;
        for ($i = 2; $work->chapters()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
