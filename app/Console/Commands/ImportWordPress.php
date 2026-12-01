<?php

namespace App\Console\Commands;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Support\IpHash;
use App\Support\Legacy\SqlDumpReader;
use App\Support\Nickname;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Importa o conteúdo do WordPress/Madara antigo a partir do dump SQL do phpMyAdmin.
 *
 * Idempotente: pode rodar várias vezes; tudo é casado pelo ID antigo (legacy_wp_id).
 * Atenção: rodar de novo SOBRESCREVE o que veio do WordPress (inclusive caminhos de
 * imagem, notas e páginas dos capítulos). Use para testes e na virada do site.
 *
 * Imagens: os caminhos são gravados como "wp/<caminho dentro de wp-content/uploads>".
 * A conversão para WebP é feita depois, por outro comando.
 */
class ImportWordPress extends Command
{
    protected $signature = 'legacy:import-wordpress
        {dump : Caminho do dump .sql do banco do WordPress}
        {--dry-run : Mostra o que seria importado e desfaz tudo no final}';

    protected $description = 'Importa obras, capítulos, produtores, usuários, comentários e notas do WordPress antigo';

    /** Páginas institucionais que valem a pena trazer (as outras eram telas do tema/plugins). */
    private const PAGES = ['sobre', 'contato', 'participe-da-yppy-e', 'concurso-de-hqs-da-yppy-2', 'colabore-com-a-yppy'];

    private const STATUS = [
        'on-going' => 'ongoing',
        'end' => 'completed',
        'completed' => 'completed',
        'on-hold' => 'hiatus',
        'canceled' => 'cancelled',
        'upcoming' => 'ongoing',
    ];

    private SqlDumpReader $dump;

    private CarbonImmutable $now;

    /** @var array<string, string|null> */
    private array $attachments = [];

    /** @var array<string, array<string, string|null>> */
    private array $postMeta = [];

    /** @var array<int|string, int> ID do WordPress => ID novo (chaves numéricas viram int no PHP) */
    private array $userIds = [];

    /** @var array<string, int> */
    private array $workIds = [];

    /** @var array<string, int> */
    private array $chapterIds = [];

    /** @var array<string, int> */
    private array $stats = [];

    /** @var list<string> */
    private array $warnings = [];

    public function handle(): int
    {
        $this->dump = new SqlDumpReader($this->argument('dump'));
        $this->now = CarbonImmutable::now();

        $this->indexPostMeta();

        DB::beginTransaction();

        try {
            $this->importUsers();
            $this->importTaxonomies();
            $this->importWorks();
            $this->importChapters();
            $this->importComments();
            $this->importRatings();
            $this->importReadingProgress();
            $this->importPages();
            $this->importRedirects();
            $this->refreshWorkCounters();

            if ($this->option('dry-run')) {
                DB::rollBack();
                $this->warn('Dry-run: nada foi gravado.');
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->table(['Item', 'Quantidade'], collect($this->stats)->map(fn ($n, $k) => [$k, $n])->values());

        foreach ($this->warnings as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }

    // ---------------------------------------------------------------- usuários

    private function importUsers(): void
    {
        $meta = $this->groupMeta($this->dump->rows('wp_usermeta'), 'user_id');
        $rows = [];

        foreach ($this->dump->rows('wp_users') as $u) {
            $m = $meta[$u['ID']] ?? [];
            $registered = $this->date($u['user_registered']) ?? $this->now;
            $login = trim((string) $u['user_login']);
            $fullName = trim(($m['first_name'] ?? '').' '.($m['last_name'] ?? ''));

            $rows[] = [
                'legacy_wp_id' => (int) $u['ID'],
                'name' => Str::limit(trim((string) $u['display_name']) ?: ($fullName ?: $login), 255, ''),
                'username' => Nickname::fromLegacy($login),
                'email' => Str::lower(trim((string) $u['user_email'])),
                // Contas antigas já estavam em uso: não obrigamos a verificar o e-mail de novo.
                'email_verified_at' => $registered,
                // Hash do WordPress gravado como está; vira hash do Laravel no 1º login.
                'password' => $u['user_pass'],
                'phone' => $this->nullIfEmpty($m['user_phonenumber'] ?? null),
                'bio' => $this->nullIfEmpty($m['description'] ?? null),
                'created_at' => $registered,
                'updated_at' => $this->now,
            ];
        }

        // Dois logins antigos podem virar o mesmo apelido (ex.: "Ana" e "ana"): só o primeiro fica.
        $seen = [];
        foreach ($rows as $i => $row) {
            $key = $row['username'] === null ? null : Str::lower($row['username']);
            if ($key !== null && isset($seen[$key])) {
                $rows[$i]['username'] = null;
            } elseif ($key !== null) {
                $seen[$key] = true;
            }
        }

        $duplicates = collect($rows)->countBy('email')->filter(fn ($n) => $n > 1);
        if ($duplicates->isNotEmpty()) {
            throw new \RuntimeException('E-mails repetidos no dump: '.$duplicates->keys()->implode(', '));
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            // A senha NÃO entra no update: quem já entrou no site novo tem hash do Laravel
            // (ou trocou a senha) e não pode voltar para a senha antiga do WordPress.
            DB::table('users')->upsert(
                $chunk,
                ['legacy_wp_id'],
                ['name', 'username', 'email', 'email_verified_at', 'phone', 'bio', 'updated_at'],
            );
        }

        // Só atualiza a senha de quem ainda está com o hash do WordPress.
        foreach ($rows as $row) {
            DB::table('users')
                ->where('legacy_wp_id', $row['legacy_wp_id'])
                ->where('password', 'like', '$wp$%')
                ->update(['password' => $row['password']]);
        }

        $this->userIds = DB::table('users')->whereNotNull('legacy_wp_id')->pluck('id', 'legacy_wp_id')
            ->mapWithKeys(fn ($id, $legacy) => [(string) $legacy => $id])->all();

        // Perfis: só acrescenta (perfis concedidos no site novo são preservados).
        $roles = [];
        foreach ($this->dump->rows('wp_users') as $u) {
            $role = $this->role($meta[$u['ID']]['wp_capabilities'] ?? null);
            if ($role && isset($this->userIds[$u['ID']])) {
                $roles[] = ['user_id' => $this->userIds[$u['ID']], 'role' => $role->value, 'created_at' => $this->now];
            }
        }
        DB::table('role_user')->insertOrIgnore($roles);

        $this->stats['Usuários'] = count($rows);
        $this->stats['  administradores'] = collect($roles)->where('role', Role::Admin->value)->count();
        $this->stats['  editores'] = collect($roles)->where('role', Role::Editor->value)->count();
    }

    private function role(?string $capabilities): ?Role
    {
        $caps = $this->unserialize($capabilities);

        return match (true) {
            ! empty($caps['administrator']) => Role::Admin,
            ! empty($caps['editor']) => Role::Editor,
            default => null,
        };
    }

    // ------------------------------------------------- gêneros, tags, produtores

    /** @var array<string, list<array{taxonomy: string, term_id: string}>> */
    private array $termsByPost = [];

    /** @var array<string, int> term_id antigo -> id novo (gênero/tag/produtor) */
    private array $termMap = [];

    /** @var array<string, string> term_id -> ano */
    private array $releaseYears = [];

    private function importTaxonomies(): void
    {
        $terms = collect($this->dump->rows('wp_terms'))->keyBy('term_id');
        $termMeta = $this->groupMeta($this->dump->rows('wp_termmeta'), 'term_id');
        $taxonomies = collect($this->dump->rows('wp_term_taxonomy'))->keyBy('term_taxonomy_id');

        foreach ($this->dump->rows('wp_term_relationships') as $rel) {
            $tax = $taxonomies[$rel['term_taxonomy_id']] ?? null;
            if ($tax) {
                $this->termsByPost[$rel['object_id']][] = ['taxonomy' => $tax['taxonomy'], 'term_id' => $tax['term_id']];
            }
        }

        $byTaxonomy = $taxonomies->groupBy('taxonomy');

        // Gêneros e tags
        foreach (['wp-manga-genre' => 'genres', 'wp-manga-tag' => 'tags'] as $taxonomy => $table) {
            foreach ($byTaxonomy[$taxonomy] ?? [] as $tax) {
                $term = $terms[$tax['term_id']];
                $slug = Str::slug($term['slug'] ?: $term['name']);
                DB::table($table)->upsert(
                    [['slug' => $slug, 'name' => Str::ucfirst(trim($term['name'])), 'created_at' => $this->now, 'updated_at' => $this->now]],
                    ['slug'],
                    ['name', 'updated_at'],
                );
                $this->termMap[$tax['term_id']] = DB::table($table)->where('slug', $slug)->value('id');
            }
            $this->stats[$table === 'genres' ? 'Gêneros' : 'Tags'] = count($byTaxonomy[$taxonomy] ?? []);
        }

        // Produtores: autores e artistas do Madara viram um cadastro só (mesmo nome = mesma pessoa)
        $creators = 0;
        foreach (['wp-manga-author', 'wp-manga-artist'] as $taxonomy) {
            foreach ($byTaxonomy[$taxonomy] ?? [] as $tax) {
                $term = $terms[$tax['term_id']];
                $name = trim(html_entity_decode($term['name'], ENT_QUOTES | ENT_HTML5));
                $slug = Str::slug($name);

                $existing = DB::table('creators')->where('slug', $slug)->first();
                if (! $existing) {
                    DB::table('creators')->insert([
                        'slug' => $slug,
                        'name' => $name,
                        'bio' => $this->nullIfEmpty($tax['description']),
                        'photo_path' => $this->imagePath($termMeta[$tax['term_id']]['wp-manga_img'] ?? null),
                        'created_at' => $this->now,
                        'updated_at' => $this->now,
                    ]);
                    $creators++;
                } elseif (! $existing->photo_path && ($photo = $this->imagePath($termMeta[$tax['term_id']]['wp-manga_img'] ?? null))) {
                    DB::table('creators')->where('id', $existing->id)->update(['photo_path' => $photo]);
                }

                $this->termMap[$tax['term_id']] = DB::table('creators')->where('slug', $slug)->value('id');

                if (Str::contains(Str::lower($name), ['quero colaborar', 'colabore'])) {
                    $this->warnings[] = "Produtor \"{$name}\" parece um link/chamada e não uma pessoa: revisar no painel.";
                }
            }
        }
        $this->stats['Produtores'] = DB::table('creators')->count();

        foreach ($byTaxonomy['wp-manga-release'] ?? [] as $tax) {
            $year = (int) $terms[$tax['term_id']]['name'];
            if ($year > 1900) {
                $this->releaseYears[$tax['term_id']] = (string) $year;
            }
        }
    }

    // ------------------------------------------------------------------- obras

    private function importWorks(): void
    {
        $works = collect($this->dump->rows('wp_posts'))->where('post_type', 'wp-manga')->whereIn('post_status', ['publish', 'draft', 'future', 'private']);

        foreach ($works as $post) {
            $m = $this->postMeta[$post['ID']] ?? [];
            $terms = collect($this->termsByPost[$post['ID']] ?? []);
            $yearTerm = $terms->firstWhere('taxonomy', 'wp-manga-release');

            $data = [
                'slug' => $post['post_name'] ?: Str::slug($post['post_title']),
                'title' => trim(html_entity_decode($post['post_title'], ENT_QUOTES | ENT_HTML5)),
                'alternative_title' => $this->nullIfEmpty($m['_wp_manga_alternative'] ?? null),
                'synopsis' => $this->htmlToText($post['post_content']) ?: $this->htmlToText($post['post_excerpt']),
                'cover_path' => $this->imagePath($m['_thumbnail_id'] ?? null),
                'banner_path' => $this->backgroundImage($m['manga_profile_background'] ?? null),
                'status' => self::STATUS[$m['_wp_manga_status'] ?? ''] ?? 'ongoing',
                'is_adult' => ! in_array($m['manga_adult_content'] ?? '', ['', '0', 'no', 'a:0:{}'], true),
                'release_year' => $yearTerm ? ($this->releaseYears[$yearTerm['term_id']] ?? null) : null,
                'published_at' => $post['post_status'] === 'publish' || $post['post_status'] === 'future'
                    ? $this->date($post['post_date_gmt'], $post['post_date'])
                    : null,
                'views_count' => (int) ($m['_wp_manga_views'] ?? 0),
                'seo_title' => $this->seoText($m['_aioseo_title'] ?? null),
                'seo_description' => Str::limit((string) $this->seoText($m['_aioseo_description'] ?? null), 320, '') ?: null,
                'created_by' => $this->userIds[$post['post_author']] ?? null,
                // Já estava no ar no site antigo: entra aprovada pela curadoria.
                'review_status' => ReviewStatus::Approved->value,
                'reviewed_at' => $this->date($post['post_date_gmt'], $post['post_date']),
                'created_at' => $this->date($post['post_date_gmt'], $post['post_date']) ?? $this->now,
                'updated_at' => $this->date($post['post_modified_gmt'], $post['post_modified']) ?? $this->now,
            ];

            $id = $this->upsertByLegacy('works', (int) $post['ID'], $data);
            $this->workIds[$post['ID']] = $id;

            // Relações
            DB::table('genre_work')->where('work_id', $id)->delete();
            DB::table('tag_work')->where('work_id', $id)->delete();
            DB::table('creator_work')->where('work_id', $id)->delete();

            $position = 0;
            foreach ($terms as $t) {
                $newId = $this->termMap[$t['term_id']] ?? null;
                if (! $newId) {
                    continue;
                }
                match ($t['taxonomy']) {
                    'wp-manga-genre' => DB::table('genre_work')->insertOrIgnore(['genre_id' => $newId, 'work_id' => $id]),
                    'wp-manga-tag' => DB::table('tag_work')->insertOrIgnore(['tag_id' => $newId, 'work_id' => $id]),
                    'wp-manga-author' => DB::table('creator_work')->insertOrIgnore(['work_id' => $id, 'creator_id' => $newId, 'role' => 'author', 'position' => $position++]),
                    'wp-manga-artist' => DB::table('creator_work')->insertOrIgnore(['work_id' => $id, 'creator_id' => $newId, 'role' => 'artist', 'position' => $position++]),
                    default => null,
                };
            }

            if (! $data['cover_path']) {
                $this->warnings[] = "Obra \"{$data['title']}\" sem capa.";
            }
        }

        $this->stats['Obras'] = count($this->workIds);
    }

    // --------------------------------------------------------------- capítulos

    private function importChapters(): void
    {
        $pagesData = collect($this->dump->rows('wp_manga_chapters_data'))->keyBy('chapter_id');
        $chapters = collect($this->dump->rows('wp_manga_chapters'))
            ->filter(fn ($c) => isset($this->workIds[$c['post_id']]))
            ->groupBy('post_id');

        $pageCount = 0;

        foreach ($chapters as $legacyWorkId => $list) {
            // O Madara deixou chapter_index = 0 em todos: ordenamos pelo número do nome e depois pela data.
            $ordered = $list->sortBy([
                fn (array $a, array $b) => ($this->chapterNumber($a['chapter_name']) ?? PHP_INT_MAX) <=> ($this->chapterNumber($b['chapter_name']) ?? PHP_INT_MAX),
                fn (array $a, array $b) => strcmp($a['date_gmt'] ?? '', $b['date_gmt'] ?? ''),
            ])->values();

            foreach ($ordered as $index => $c) {
                $name = trim(html_entity_decode((string) $c['chapter_name'], ENT_QUOTES | ENT_HTML5));
                $extended = trim((string) $c['chapter_name_extend']);
                $number = $this->chapterNumber($name);

                $id = $this->upsertByLegacy('chapters', (int) $c['chapter_id'], [
                    'work_id' => $this->workIds[$legacyWorkId],
                    'slug' => $c['chapter_slug'] ?: Str::slug($name),
                    'number' => $number !== null ? rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.') : null,
                    'title' => $extended !== '' ? "{$name} – {$extended}" : $name,
                    'position' => $index + 1,
                    'warning' => $this->nullIfEmpty($c['chapter_warning']),
                    'published_at' => $this->date($c['date_gmt'], $c['date']),
                    'views_count' => (int) $c['views'],
                    'review_status' => ReviewStatus::Approved->value,
                    'reviewed_at' => $this->date($c['date_gmt'], $c['date']),
                    'created_at' => $this->date($c['date_gmt'], $c['date']) ?? $this->now,
                    'updated_at' => $this->now,
                ]);
                $this->chapterIds[$c['chapter_id']] = $id;

                // Páginas
                DB::table('chapter_pages')->where('chapter_id', $id)->delete();
                $images = json_decode((string) ($pagesData[$c['chapter_id']]['data'] ?? '[]'), true) ?: [];
                ksort($images, SORT_NUMERIC);

                $rows = [];
                foreach (array_values($images) as $i => $image) {
                    if (empty($image['src'])) {
                        continue;
                    }
                    $rows[] = [
                        'chapter_id' => $id,
                        'position' => $i + 1,
                        'path' => 'wp/WP-manga/data/'.ltrim($image['src'], '/'),
                        'created_at' => $this->now,
                        'updated_at' => $this->now,
                    ];
                }
                if ($rows === []) {
                    $this->warnings[] = "Capítulo \"{$name}\" (obra {$legacyWorkId}) sem páginas.";
                }
                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table('chapter_pages')->insert($chunk);
                }
                $pageCount += count($rows);
            }
        }

        $this->stats['Capítulos'] = count($this->chapterIds);
        $this->stats['Páginas de capítulo'] = $pageCount;
    }

    private function chapterNumber(?string $name): ?float
    {
        return preg_match('/(\d+(?:[.,]\d+)?)\s*$/u', trim((string) $name), $m)
            ? (float) str_replace(',', '.', $m[1])
            : null;
    }

    // ------------------------------------------------------------- comentários

    private function importComments(): void
    {
        $commentMeta = $this->groupMeta($this->dump->rows('wp_commentmeta'), 'comment_id');
        $comments = collect($this->dump->rows('wp_comments'))
            ->filter(fn ($c) => $c['comment_approved'] === '1' && isset($this->workIds[$c['comment_post_ID']]))
            ->sortBy('comment_ID', SORT_NUMERIC);

        $ids = [];
        foreach ($comments as $c) {
            $chapterLegacy = $commentMeta[$c['comment_ID']]['chapter_id'] ?? '0';
            $onChapter = $chapterLegacy !== '0' && isset($this->chapterIds[$chapterLegacy]);
            $userId = $this->userIds[$c['user_id']] ?? null;

            $ids[$c['comment_ID']] = $this->upsertByLegacy('comments', (int) $c['comment_ID'], [
                'commentable_type' => $onChapter ? 'chapter' : 'work',
                'commentable_id' => $onChapter ? $this->chapterIds[$chapterLegacy] : $this->workIds[$c['comment_post_ID']],
                'user_id' => $userId,
                'parent_id' => null,
                'author_name' => $userId ? null : Str::limit(trim((string) $c['comment_author']), 100, ''),
                'author_email' => $userId ? null : $this->nullIfEmpty(Str::lower((string) $c['comment_author_email'])),
                'body' => trim((string) $c['comment_content']),
                'status' => 'approved',
                'ip_hash' => IpHash::make($c['comment_author_IP']),
                'created_at' => $this->date($c['comment_date_gmt'], $c['comment_date']) ?? $this->now,
                'updated_at' => $this->now,
            ]);
        }

        // Respostas (segunda passada, quando todos os pais já existem)
        foreach ($comments as $c) {
            if ($c['comment_parent'] !== '0' && isset($ids[$c['comment_parent']])) {
                DB::table('comments')->where('id', $ids[$c['comment_ID']])->update(['parent_id' => $ids[$c['comment_parent']]]);
            }
        }

        $this->stats['Comentários (aprovados)'] = count($ids);
    }

    // ------------------------------------------------------------------- notas

    private function importRatings(): void
    {
        $count = 0;

        foreach ($this->workIds as $legacyId => $workId) {
            DB::table('ratings')->where('work_id', $workId)->delete();
            $votes = $this->unserialize($this->postMeta[$legacyId]['_manga_reviews'] ?? null);

            foreach ($votes as $voter => $score) {
                $score = (int) round((float) $score);
                if ($score < 1 || $score > 5) {
                    continue;
                }
                // Chave numérica = ID do usuário; texto = IP de visitante sem conta.
                $userId = is_int($voter) ? ($this->userIds[$voter] ?? null) : null;
                $ipHash = $userId ? null : IpHash::make((string) $voter);
                if (! $userId && ! $ipHash) {
                    continue;
                }

                DB::table('ratings')->insertOrIgnore([
                    'work_id' => $workId,
                    'user_id' => $userId,
                    'ip_hash' => $ipHash,
                    'score' => $score,
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]);
                $count++;
            }
        }

        $this->stats['Notas'] = $count;
    }

    // ----------------------------------------------------- histórico de leitura

    private function importReadingProgress(): void
    {
        $count = 0;

        foreach ($this->dump->rows('wp_usermeta') as $m) {
            if ($m['meta_key'] !== '_wp_manga_history' || ! isset($this->userIds[$m['user_id']])) {
                continue;
            }
            $userId = $this->userIds[$m['user_id']];

            $latest = collect($this->unserialize($m['meta_value']))
                ->filter(fn ($h) => is_array($h) && isset($h['id'], $this->workIds[(string) $h['id']]))
                ->sortByDesc(fn ($h) => (int) ($h['t'] ?? 0))
                ->unique(fn ($h) => (string) $h['id']);

            foreach ($latest as $h) {
                DB::table('reading_progress')->upsert([[
                    'user_id' => $userId,
                    'work_id' => $this->workIds[(string) $h['id']],
                    'chapter_id' => $this->chapterIds[(string) ($h['c'] ?? '')] ?? null,
                    'page' => isset($h['p']) ? max(1, (int) $h['p']) : null,
                    'read_at' => isset($h['t']) ? CarbonImmutable::createFromTimestamp((int) $h['t']) : $this->now,
                ]], ['user_id', 'work_id'], ['chapter_id', 'page', 'read_at']);
                $count++;
            }
        }

        $this->stats['Históricos de leitura'] = $count;
    }

    // ------------------------------------------------- páginas e redirecionamentos

    private function importPages(): void
    {
        $pages = collect($this->dump->rows('wp_posts'))
            ->where('post_type', 'page')
            ->where('post_status', 'publish')
            ->whereIn('post_name', self::PAGES);

        foreach ($pages as $p) {
            $this->upsertByLegacy('pages', (int) $p['ID'], [
                'slug' => $p['post_name'],
                'title' => trim(html_entity_decode($p['post_title'], ENT_QUOTES | ENT_HTML5)),
                // HTML gerado pelo Elementor: precisa de revisão no painel antes de publicar.
                'body' => $p['post_content'],
                'published_at' => null,
                'created_at' => $this->date($p['post_date_gmt'], $p['post_date']) ?? $this->now,
                'updated_at' => $this->now,
            ]);
        }

        $this->stats['Páginas institucionais (rascunho)'] = $pages->count();
    }

    private function importRedirects(): void
    {
        $count = 0;
        foreach ($this->dump->rows('wp_redirection_items') as $r) {
            if (($r['status'] ?? '') !== 'enabled' || empty($r['url']) || empty($r['action_data'])) {
                continue;
            }
            DB::table('redirects')->upsert([[
                'from_path' => $r['url'],
                'to_path' => $r['action_data'],
                'status_code' => (int) ($r['action_code'] ?: 301),
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]], ['from_path'], ['to_path', 'status_code', 'updated_at']);
            $count++;
        }
        $this->stats['Redirecionamentos'] = $count;
    }

    private function refreshWorkCounters(): void
    {
        foreach ($this->workIds as $workId) {
            $ratings = DB::table('ratings')->where('work_id', $workId);
            DB::table('works')->where('id', $workId)->update([
                'rating_count' => (clone $ratings)->count(),
                'rating_avg' => round((float) (clone $ratings)->avg('score'), 2),
                'last_chapter_at' => DB::table('chapters')->where('work_id', $workId)->max('published_at'),
            ]);
        }
    }

    // ---------------------------------------------------------------- utilitários

    private function indexPostMeta(): void
    {
        $this->postMeta = $this->groupMeta($this->dump->rows('wp_postmeta'), 'post_id');

        foreach ($this->postMeta as $postId => $meta) {
            if (isset($meta['_wp_attached_file'])) {
                $this->attachments[$postId] = $meta['_wp_attached_file'];
            }
        }
    }

    /**
     * @param  list<array<string, string|null>>  $rows
     * @return array<string, array<string, string|null>>
     */
    private function groupMeta(array $rows, string $key): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row[$key]][$row['meta_key']] = $row['meta_value'];
        }

        return $grouped;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function upsertByLegacy(string $table, int $legacyId, array $data): int
    {
        $existing = DB::table($table)->where('legacy_wp_id', $legacyId)->value('id');

        if ($existing) {
            unset($data['created_at']);
            DB::table($table)->where('id', $existing)->update($data);

            return (int) $existing;
        }

        return (int) DB::table($table)->insertGetId($data + ['legacy_wp_id' => $legacyId]);
    }

    /**
     * Aceita ID de anexo, caminho relativo ou URL completa de wp-content/uploads.
     */
    private function imagePath(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0') {
            return null;
        }
        if (ctype_digit($value)) {
            $value = (string) ($this->attachments[$value] ?? '');
            if ($value === '') {
                return null;
            }
        }
        if (str_contains($value, '/wp-content/uploads/')) {
            $value = Str::after($value, '/wp-content/uploads/');
        }

        return 'wp/'.ltrim(rawurldecode($value), '/');
    }

    private function backgroundImage(?string $serialized): ?string
    {
        $url = $this->unserialize($serialized)['background-image'] ?? null;

        return is_string($url) && $url !== '' ? $this->imagePath($url) : null;
    }

    private function htmlToText(?string $html): ?string
    {
        $html = (string) $html;
        $html = preg_replace('/<!--.*?-->/s', '', $html);
        $html = preg_replace('#<(br|/p|/div|/h\d|/li)\b[^>]*>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);
        $text = preg_replace("/[ \t]+/", ' ', $text);
        $text = preg_replace("/\n\s*\n\s*\n+/", "\n\n", $text);

        return $this->nullIfEmpty(trim($text));
    }

    /** O AIOSEO guarda modelos tipo "#post_title #separator_sa #site_title": esses não servem. */
    private function seoText(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || str_contains($value, '#') ? null : $value;
    }

    /**
     * @return array<mixed>
     */
    private function unserialize(?string $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        $data = @unserialize($value, ['allowed_classes' => false]);

        return is_array($data) ? $data : [];
    }

    private function date(?string $gmt, ?string $local = null): ?CarbonImmutable
    {
        foreach ([[$gmt, 'UTC'], [$local, 'America/Sao_Paulo']] as [$value, $tz]) {
            if ($value && ! str_starts_with($value, '0000')) {
                return CarbonImmutable::parse($value, $tz)->utc();
            }
        }

        return null;
    }

    private function nullIfEmpty(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
