<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Enums\WorkLicensing;
use App\Http\Controllers\Controller;
use App\Models\AuthorApplication;
use App\Models\AuthorshipClaim;
use App\Models\Chapter;
use App\Models\User;
use App\Models\Work;
use App\Models\WorkRevision;
use App\Notifications\AuthorApplicationApproved;
use App\Notifications\AuthorshipClaimReviewed;
use App\Notifications\SubmissionRejected;
use App\Support\Curation;
use App\Support\Media\MediaUrl;
use App\Support\MinorPublication;
use App\Support\Rejection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fila de curadoria: obras, capítulos, edições propostas e pedidos de autor.
 * Só curador e admin. Classificação indicativa é definida aqui, na aprovação da obra.
 */
class CurationController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isReviewer(), 403);

        $pending = ReviewStatus::Pending;

        return Inertia::render('admin/curation/Index', [
            'works' => Work::where('review_status', $pending)->with('createdBy:id,name')->oldest('submitted_at')->get()
                ->map(fn (Work $w) => [
                    'id' => $w->id,
                    'title' => $w->title,
                    'cover' => $w->coverUrl(400),
                    'synopsis' => str($w->synopsis)->limit(280)->toString(),
                    'isAdult' => $w->is_adult,
                    'ageRating' => $w->age_rating,
                    'ageRatingReason' => $w->age_rating_reason,
                    'isKids' => $w->is_kids,
                    'licensing' => $w->licensing?->value,
                    'submittedBy' => $w->createdBy?->name,
                    'submittedAt' => $w->submitted_at?->toIso8601String(),
                    'previewUrl' => route('works.show', $w),
                    'editUrl' => route('admin.works.edit', $w),
                ]),
            'chapters' => Chapter::where('review_status', $pending)->with('work:id,slug,title')->withCount('pages')->oldest('submitted_at')->get()
                ->map(fn (Chapter $c) => [
                    'id' => $c->id,
                    'title' => $c->displayTitle(),
                    'work' => $c->work->title,
                    'pages' => $c->pages_count,
                    'warning' => $c->warning,
                    'submittedAt' => $c->submitted_at?->toIso8601String(),
                    'previewUrl' => route('chapters.show', [$c->work, $c]),
                ]),
            'revisions' => WorkRevision::where('status', $pending)->with(['work', 'submittedBy:id,name'])->oldest()->get()
                ->map(fn (WorkRevision $r) => [
                    'id' => $r->id,
                    'work' => $r->work->title,
                    'submittedBy' => $r->submittedBy?->name,
                    'submittedAt' => $r->created_at?->toIso8601String(),
                    'changes' => collect($r->proposedChanges())->map(fn ($new, $field) => [
                        'field' => $field,
                        'before' => $this->display($field, $r->work->{$field}),
                        'after' => $this->display($field, $new),
                    ])->values(),
                ]),
            'applications' => AuthorApplication::where('status', $pending)->with('user:id,name,email,username')->oldest()->get()
                ->map(fn (AuthorApplication $a) => [
                    'id' => $a->id,
                    'name' => $a->user->name,
                    'email' => $a->user->email,
                    'artisticName' => $a->artistic_name,
                    'workTitle' => $a->work_title,
                    'age' => $a->age_at_submission,
                    'isMinor' => $a->is_minor,
                    'incompleteStory' => $a->incomplete_story,
                    'answers' => $a->answers ?? [],
                    'message' => $a->message,
                    'portfolioUrl' => $a->portfolio_url,
                    'workUrl' => $a->work_url,
                    'fileUrl' => $a->work_file_path ? route('admin.curation.applications.file', $a) : null,
                    'createdAt' => $a->created_at?->toIso8601String(),
                ]),
            // Autores menores aprovados que ainda não mandaram a autorização dos pais.
            'guardianPending' => AuthorApplication::where('status', ReviewStatus::Approved)->where('is_minor', true)
                ->whereNull('guardian_authorized_at')->with('user:id,name,email')->latest('reviewed_at')->get()
                ->map(fn (AuthorApplication $a) => [
                    'id' => $a->id,
                    'name' => $a->artistic_name ?? $a->user->name,
                    'email' => $a->user->email,
                    'workTitle' => $a->work_title,
                    'approvedAt' => $a->reviewed_at?->toIso8601String(),
                ]),
            'rejectionReasons' => Rejection::options(),
            // Capítulos marcados para conferência (ex.: possível duplicata). Continuam no ar até a decisão.
            'flagged' => Chapter::whereNotNull('review_flag')->with('work:id,slug,title')->withCount('pages')->orderBy('work_id')->orderBy('position')->get()
                ->map(fn (Chapter $c) => [
                    'id' => $c->id,
                    'title' => $c->displayTitle(),
                    'work' => $c->work->title,
                    'pages' => $c->pages_count,
                    'publishedAt' => $c->published_at?->toIso8601String(),
                    'isPublished' => $c->isPublished(),
                    'flag' => $c->review_flag,
                    'previewUrl' => route('chapters.show', [$c->work, $c]),
                ]),
            'claims' => AuthorshipClaim::where('status', $pending)->with(['user:id,name,email', 'creator'])->oldest()->get()
                ->map(fn (AuthorshipClaim $c) => [
                    'id' => $c->id,
                    'name' => $c->user->name,
                    'email' => $c->user->email,
                    'creator' => $c->creator->name,
                    'creatorUrl' => route('creators.show', $c->creator),
                    'works' => $c->creator->works()->published()->pluck('title')->unique()->values(),
                    'pollenReserved' => $c->creator->pollen_reserved,
                    'message' => $c->message,
                    'evidence' => $c->evidence_urls,
                    'createdAt' => $c->created_at?->toIso8601String(),
                ]),
            'ageRatings' => collect(Curation::AGE_RATINGS)->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values(),
            'licensings' => WorkLicensing::options(),
        ]);
    }

    public function approveWork(Request $request, Work $work): RedirectResponse
    {
        Gate::authorize('review', $work);
        // Classificação indicativa, justificativa e vínculo: responsabilidade da curadoria, obrigatórios para publicar.
        $data = $request->validate(Curation::classificationRules(true, $request->input('age_rating')) + [
            'licensing' => ['required', Rule::enum(WorkLicensing::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], Curation::CLASSIFICATION_MESSAGES);

        $work->forceFill([
            'age_rating' => $data['age_rating'],
            'age_rating_reason' => $data['age_rating_reason'] ?? null,
            'is_kids' => (bool) ($data['is_kids'] ?? false),
            'licensing' => $data['licensing'],
        ]);
        // Autor menor sem autorização dos pais: a obra vai ao ar sozinha no aniversário de 18 anos.
        $release = MinorPublication::releaseDate($work);
        if ($release && $release->isFuture() && ($work->published_at === null || $work->published_at->lt($release))) {
            $work->forceFill(['published_at' => $release]);
        }
        $work->approve($request->user(), $data['notes'] ?? null);

        return $this->done($release && $release->isFuture()
            ? "\"{$work->title}\" aprovada. Será publicada automaticamente em {$release->format('d/m/Y')} (18 anos do autor), a menos que a autorização dos pais chegue antes."
            : "\"{$work->title}\" aprovada e publicada.");
    }

    public function rejectWork(Request $request, Work $work): RedirectResponse
    {
        Gate::authorize('review', $work);
        ['reasons' => $reasons, 'notes' => $notes] = Rejection::validate($request);
        $work->reject($request->user(), Rejection::summary($reasons, $notes));
        $this->notifyRejection($work->created_by, $work->title, $reasons, $notes);

        return $this->done("\"{$work->title}\" recusada. O autor recebe os motivos por e-mail.");
    }

    public function approveChapter(Request $request, Chapter $chapter): RedirectResponse
    {
        Gate::authorize('review', $chapter);
        $release = MinorPublication::releaseDate($chapter->work);
        if ($release && $release->isFuture() && ($chapter->published_at === null || $chapter->published_at->lt($release))) {
            $chapter->forceFill(['published_at' => $release]);
        }
        $chapter->approve($request->user(), $request->validate(['notes' => ['nullable', 'string', 'max:2000']])['notes'] ?? null);
        $chapter->work->forceFill(['last_chapter_at' => $chapter->published_at ?? now()])->save();

        return $this->done($release && $release->isFuture()
            ? "\"{$chapter->displayTitle()}\" aprovado. Será publicado em {$release->format('d/m/Y')} (18 anos do autor)."
            : "\"{$chapter->displayTitle()}\" aprovado e publicado.");
    }

    public function rejectChapter(Request $request, Chapter $chapter): RedirectResponse
    {
        Gate::authorize('review', $chapter);
        ['reasons' => $reasons, 'notes' => $notes] = Rejection::validate($request);
        $chapter->reject($request->user(), Rejection::summary($reasons, $notes));
        $this->notifyRejection($chapter->work->created_by, "{$chapter->work->title} — {$chapter->displayTitle()}", $reasons, $notes);

        return $this->done("\"{$chapter->displayTitle()}\" recusado. O autor recebe os motivos por e-mail.");
    }

    public function approveRevision(Request $request, WorkRevision $revision): RedirectResponse
    {
        Gate::authorize('review', $revision->work);
        abort_unless($revision->status === ReviewStatus::Pending, 422);
        $revision->approve($request->user(), $request->validate(['notes' => ['nullable', 'string', 'max:2000']])['notes'] ?? null);

        return $this->done("Alterações de \"{$revision->work->title}\" aplicadas.");
    }

    public function rejectRevision(Request $request, WorkRevision $revision): RedirectResponse
    {
        Gate::authorize('review', $revision->work);
        abort_unless($revision->status === ReviewStatus::Pending, 422);
        $revision->reject($request->user(), $this->notes($request));

        return $this->done('Alterações recusadas.');
    }

    public function approveApplication(Request $request, AuthorApplication $application): RedirectResponse
    {
        abort_unless($request->user()->isReviewer() && $application->status === ReviewStatus::Pending, 403);
        $application->approve($request->user(), $request->validate(['notes' => ['nullable', 'string', 'max:2000']])['notes'] ?? null);
        $application->user->notify(new AuthorApplicationApproved($application));

        return $this->done("{$application->user->name} agora é autor(a).");
    }

    /**
     * Conferência pedida pela equipe: manter o capítulo no site ou tirá-lo do ar.
     */
    public function resolveFlag(Request $request, Chapter $chapter): RedirectResponse
    {
        abort_unless($request->user()->isReviewer() && $chapter->review_flag !== null, 403);
        $keep = $request->validate(['decision' => ['required', Rule::in(['keep', 'remove'])]])['decision'] === 'keep';

        if ($keep) {
            $chapter->forceFill(['review_flag' => null])->save();

            return $this->done("\"{$chapter->displayTitle()}\" continua no site.");
        }

        $chapter->reject($request->user(), 'Retirado do site na conferência da curadoria: '.$chapter->review_flag);
        $chapter->forceFill(['review_flag' => null])->save();

        return $this->done("\"{$chapter->displayTitle()}\" saiu do site.");
    }

    public function approveClaim(Request $request, AuthorshipClaim $claim): RedirectResponse
    {
        abort_unless($request->user()->isReviewer() && $claim->status === ReviewStatus::Pending, 403);

        try {
            $claim->approve($request->user(), $request->validate(['notes' => ['nullable', 'string', 'max:2000']])['notes'] ?? null);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['claim' => $e->getMessage()]);
        }

        $claim->user->notify(new AuthorshipClaimReviewed($claim, $claim->creator->name));

        return $this->done("{$claim->user->name} agora é {$claim->creator->name} no site.".($claim->pollen_transferred ? " Recebeu {$claim->pollen_transferred} Pólen retroativos." : ''));
    }

    public function rejectClaim(Request $request, AuthorshipClaim $claim): RedirectResponse
    {
        abort_unless($request->user()->isReviewer() && $claim->status === ReviewStatus::Pending, 403);
        $claim->reject($request->user(), $this->notes($request));
        $claim->user->notify(new AuthorshipClaimReviewed($claim, $claim->creator->name));

        return $this->done('Pedido de autoria recusado. A pessoa recebe a sua observação por e-mail.');
    }

    public function rejectApplication(Request $request, AuthorApplication $application): RedirectResponse
    {
        abort_unless($request->user()->isReviewer() && $application->status === ReviewStatus::Pending, 403);
        ['reasons' => $reasons, 'notes' => $notes] = Rejection::validate($request);
        $application->reject($request->user(), $notes, $reasons);
        $application->user->notify(new SubmissionRejected($application->work_title ?? 'sua obra', $reasons, $notes));

        return $this->done('Pedido recusado. O autor recebe os motivos por e-mail.');
    }

    /**
     * Arquivo da obra enviada no pedido (disco privado; só curadoria).
     */
    public function applicationFile(Request $request, AuthorApplication $application): StreamedResponse
    {
        abort_unless($request->user()->isReviewer() && $application->work_file_path, 404);

        $name = Str::slug($application->work_title ?? 'obra').'.'.pathinfo($application->work_file_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($application->work_file_path, $name);
    }

    /**
     * Autorização dos pais recebida (autor menor aprovado): o que estava agendado para os
     * 18 anos é publicado agora.
     */
    public function guardianAuthorized(Request $request, AuthorApplication $application): RedirectResponse
    {
        abort_unless($request->user()->isReviewer() && $application->is_minor, 403);
        $application->forceFill(['guardian_authorized_at' => now()])->save();

        $userId = $application->user_id;
        $workIds = Work::query()
            ->where(fn ($q) => $q->where('created_by', $userId)
                ->orWhereIn('id', DB::table('creator_work')->whereIn('creator_id', DB::table('creators')->where('user_id', $userId)->select('id'))->select('work_id')))
            ->pluck('id');
        Work::whereIn('id', $workIds)->where('review_status', ReviewStatus::Approved)->where('published_at', '>', now())->update(['published_at' => now()]);
        Chapter::whereIn('work_id', $workIds)->where('review_status', ReviewStatus::Approved)->where('published_at', '>', now())->update(['published_at' => now()]);

        return $this->done('Autorização registrada. As obras aprovadas desse autor já estão no ar.');
    }

    // ------------------------------------------------------------------------

    /**
     * E-mail automático da curadoria para quem enviou (motivos marcados + observação).
     *
     * @param  list<string>  $reasons
     */
    private function notifyRejection(?int $userId, string $title, array $reasons, ?string $notes): void
    {
        $user = $userId ? User::find($userId) : null;
        if ($user instanceof User) {
            $user->notify(new SubmissionRejected($title, $reasons, $notes));
        }
    }

    private function notes(Request $request): string
    {
        return $request->validate(
            ['notes' => ['required', 'string', 'max:2000']],
            ['notes.required' => 'Explique o motivo: o autor vai ler esta observação para ajustar o conteúdo.'],
        )['notes'];
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    private function display(string $field, mixed $value): ?string
    {
        if ($value instanceof \BackedEnum) {
            $value = $value->value;
        }

        return match ($field) {
            'cover_path', 'banner_path' => MediaUrl::for($value),
            'is_adult' => $value ? 'Sim' : 'Não',
            default => $value === null ? null : (string) $value,
        };
    }
}
