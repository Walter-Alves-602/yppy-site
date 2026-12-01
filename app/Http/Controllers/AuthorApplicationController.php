<?php

namespace App\Http\Controllers;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Models\AuthorApplication;
use App\Models\Genre;
use App\Models\Style;
use App\Models\User;
use App\Notifications\AuthorApplicationSubmitted;
use App\Support\Nickname;
use App\Support\Seo;
use App\Support\TeamMail;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Quero publicar na Yppy": o leitor envia seus dados e a obra inteira para a curadoria.
 * Perguntas e regras definidas pela CEO (01/12/2026).
 */
class AuthorApplicationController extends Controller
{
    /** Participação na obra. */
    public const ROLES = [
        'roteiro' => 'Roteiro',
        'arte' => 'Arte',
        'cores' => 'Cores',
        'letreiramento' => 'Letreiramento',
        'obra_inteira' => 'Obra inteira',
    ];

    /** Público para o qual a obra foi pensada (a classificação oficial é da curadoria). */
    public const AUDIENCES = [
        'infantil' => 'Infantil',
        'juvenil' => 'Juvenil',
        'adulto' => 'Adulto',
    ];

    /** Tamanho máximo do arquivo da obra (KB). */
    public const MAX_FILE_KB = 102400;

    public function create(Request $request): Response
    {
        $user = $request->user();
        $pending = AuthorApplication::where('user_id', $user->id)->where('status', ReviewStatus::Pending)->latest()->first();
        $birth = $user->getAttributes()['birth_date'] ?? null;

        return Inertia::render('public/authors/Apply', [
            'state' => match (true) {
                $user->hasRole(Role::Author) => 'author',
                $pending !== null => 'pending',
                default => 'form',
            },
            'pendingTitle' => $pending?->work_title,
            'account' => [
                'name' => $user->name,
                'birthDate' => $birth ? CarbonImmutable::parse($birth)->toDateString() : null,
            ],
            'options' => [
                'roles' => collect(self::ROLES)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
                'audiences' => collect(self::AUDIENCES)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
                'styles' => Style::orderBy('name')->get(['id', 'name']),
                'genres' => Genre::orderBy('name')->get(['id', 'name']),
                'maxFileMb' => intdiv(self::MAX_FILE_KB, 1024),
            ],
            'criteriaUrl' => url('participe-da-yppy-e'),
            'termsUrl' => url('termos-de-uso'),
            'privacyUrl' => url('politica-de-privacidade'),
        ])->withViewData(['seo' => new Seo(title: 'Quero publicar na Yppy', index: false)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasRole(Role::Author), 403, 'Sua conta já é de autor.');
        abort_if(AuthorApplication::where('user_id', $user->id)->where('status', ReviewStatus::Pending)->exists(), 403, 'Você já tem um pedido em análise.');

        $hasBirthDate = ($user->getAttributes()['birth_date'] ?? null) !== null;

        $data = $request->validate([
            'artistic_name' => ['required', 'string', 'max:120'],
            'birth_date' => [$hasBirthDate ? 'nullable' : 'required', 'date', 'after:1900-01-01', 'before:today'],
            'city' => ['nullable', 'string', 'max:120'],
            'bio' => ['required', 'string', 'min:20', 'max:600'],
            'links' => ['required', 'array', 'min:1', 'max:5'],
            'links.*' => ['required', 'url:http,https', 'max:500'],
            'published_before' => ['required', 'boolean'],
            'published_where' => ['nullable', 'required_if:published_before,1', 'string', 'max:500'],

            'work_title' => ['required', 'string', 'max:200'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in(array_keys(self::ROLES))],
            'coauthors' => ['array', 'max:10'],
            'coauthors.*.account' => ['nullable', 'string', 'max:255'],
            'coauthors.*.name' => ['nullable', 'string', 'max:120'],
            'coauthors.*.role' => ['required', Rule::in(array_keys(self::ROLES))],
            'style_id' => ['required', 'integer', 'exists:styles,id'],
            'genres' => ['array'],
            'genres.*' => ['integer', 'exists:genres,id'],
            'synopsis' => ['required', 'string', 'min:20', 'max:1000'],
            'audience' => ['required', Rule::in(array_keys(self::AUDIENCES))],
            'sensitive_content' => ['nullable', 'string', 'max:1000'],
            'incomplete_story' => ['boolean'],
            'consistency_url' => ['nullable', 'required_if:incomplete_story,1', 'url:http,https', 'max:500'],
            'work_file' => ['nullable', 'file', 'max:'.self::MAX_FILE_KB, 'extensions:pdf,zip,cbz'],
            'work_url' => ['nullable', 'url:http,https', 'max:2048'],

            'elsewhere' => ['required', 'boolean'],
            'elsewhere_where' => ['nullable', 'required_if:elsewhere,1', 'string', 'max:500'],
            'consent_promote' => ['accepted'],
            'consent_publish' => ['accepted'],
            'consent_authorship' => ['accepted'],
            'consent_terms' => ['accepted'],
        ], [
            'consistency_url.required_if' => 'Envie um link que mostre a frequência das suas publicações.',
            'published_where.required_if' => 'Conte onde você publicou.',
            'elsewhere_where.required_if' => 'Conte onde a obra foi publicada.',
            '*.accepted' => 'É preciso marcar esta autorização para enviar.',
        ], [
            'artistic_name' => 'nome artístico', 'birth_date' => 'data de nascimento', 'bio' => 'apresentação',
            'links' => 'links do seu trabalho', 'links.*' => 'link', 'work_title' => 'título da obra',
            'roles' => 'sua participação', 'style_id' => 'estilo', 'synopsis' => 'sinopse', 'audience' => 'público',
            'work_file' => 'arquivo da obra', 'work_url' => 'link da obra', 'consistency_url' => 'link de comprovação',
        ]);

        if (! $request->hasFile('work_file') && blank($data['work_url'] ?? null)) {
            throw ValidationException::withMessages([
                'work_file' => 'Envie a obra inteira (arquivo ou link): a curadoria avalia tudo antes de aprovar.',
            ]);
        }

        $coauthors = $this->resolveCoauthors($data['coauthors'] ?? []);

        // Conta sem data de nascimento (cadastros antigos): passa a ter.
        if (! $hasBirthDate) {
            $user->forceFill(['birth_date' => $data['birth_date']])->save();
        }
        $birth = CarbonImmutable::parse($user->getAttributes()['birth_date'] ?? $data['birth_date']);
        $age = (int) $birth->diffInYears(now());

        $application = new AuthorApplication([
            'artistic_name' => $data['artistic_name'],
            'work_title' => $data['work_title'],
            'work_url' => $data['work_url'] ?? null,
            'answers' => [
                'nome_artistico' => $data['artistic_name'],
                'data_nascimento' => $birth->toDateString(),
                'idade' => $age,
                'cidade' => $data['city'] ?? null,
                'apresentacao' => $data['bio'],
                'links' => array_values($data['links']),
                'ja_publicou' => (bool) $data['published_before'],
                'onde_publicou' => $data['published_where'] ?? null,
                'titulo' => $data['work_title'],
                'participacao' => array_map(fn ($r) => self::ROLES[$r], $data['roles']),
                'equipe' => $coauthors,
                'estilo' => Style::whereKey($data['style_id'])->value('name'),
                'generos' => Genre::whereIn('id', $data['genres'] ?? [])->orderBy('name')->pluck('name')->all(),
                'sinopse' => $data['synopsis'],
                'publico' => self::AUDIENCES[$data['audience']],
                'temas_sensiveis' => $data['sensitive_content'] ?? null,
                'comprovacao_constancia' => $data['consistency_url'] ?? null,
                'publicada_em_outro_lugar' => (bool) $data['elsewhere'],
                'onde_foi_publicada' => $data['elsewhere_where'] ?? null,
                'autorizacoes' => ['divulgar' => true, 'publicar' => true, 'autoria_sem_exclusividade' => true, 'termos_e_privacidade' => true, 'em' => now()->toIso8601String()],
            ],
        ]);
        $application->forceFill([
            'user_id' => $user->id,
            'status' => ReviewStatus::Pending,
            'age_at_submission' => $age,
            'is_minor' => $age < 18,
            'incomplete_story' => (bool) ($data['incomplete_story'] ?? false),
        ])->save();

        if ($file = $request->file('work_file')) {
            // Disco privado: só a curadoria baixa pelo painel.
            $path = $file->storeAs("pedidos-de-autor/{$application->id}", 'obra.'.strtolower($file->getClientOriginalExtension()), 'local');
            $application->forceFill(['work_file_path' => $path])->save();
        }

        TeamMail::send('author_applications', new AuthorApplicationSubmitted($application, $user));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pedido enviado! A curadoria responde por e-mail em até 30 dias.']);

        return to_route('author-application.create');
    }

    /**
     * Coautores: conta existente (nick ou e-mail) e/ou nome, com a função.
     *
     * @param  array<int, array{account?: ?string, name?: ?string, role: string}>  $rows
     * @return list<array{nome: string, conta: ?string, funcao: string}>
     */
    private function resolveCoauthors(array $rows): array
    {
        $result = [];
        foreach (array_values($rows) as $i => $row) {
            $account = trim((string) ($row['account'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));
            if ($account === '' && $name === '') {
                continue;
            }

            $linked = null;
            if ($account !== '') {
                // Apelido ou e-mail, sem diferenciar maiúsculas ("@anadesenha" encontra "AnaDesenha").
                $linked = Nickname::find($account)
                    ?? User::whereRaw('lower(email) = ?', [mb_strtolower(ltrim($account, '@'))])->first();
                if (! $linked) {
                    throw ValidationException::withMessages([
                        "coauthors.{$i}.account" => "Não encontramos a conta \"{$account}\". Confira o nick (ou e-mail) ou deixe só o nome.",
                    ]);
                }
            }

            $result[] = [
                'nome' => $name !== '' ? $name : $linked->name,
                // Guarda o nick (nunca o e-mail de outra pessoa) para a curadoria identificar a conta.
                'conta' => $linked ? ($linked->username ? '@'.$linked->username : "conta #{$linked->id}") : null,
                'funcao' => self::ROLES[$row['role']],
            ];
        }

        return $result;
    }
}
