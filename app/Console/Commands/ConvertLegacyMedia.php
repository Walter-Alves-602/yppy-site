<?php

namespace App\Console\Commands;

use App\Support\Media\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Converte as imagens importadas do WordPress (caminhos "wp/...") para WebP no disco
 * público e atualiza o banco. Retomável: só processa o que ainda começa com "wp/".
 *
 * Estrutura gerada:
 *   works/{id}/cover-{hash}.webp (+ cover-400-{hash}.webp, cover-800-{hash}.webp)
 *   works/{id}/chapters/{id}/{posição}-{hash}.webp
 *   creators/{id}/photo-{hash}.webp
 */
class ConvertLegacyMedia extends Command
{
    protected $signature = 'legacy:convert-media
        {--source=.oldsite/uploads/wp-content/uploads : Pasta com a cópia de wp-content/uploads}
        {--only= : covers, pages ou creators}
        {--limit=0 : Processa no máximo N imagens (para testar)}
        {--force : Converte de novo mesmo se o WebP já existir no disco}';

    protected $description = 'Converte as imagens do WordPress para WebP e atualiza os caminhos no banco';

    public const COVER_WIDTH = 1200;

    public const COVER_VARIANTS = [400, 800];

    public const PAGE_WIDTH = 1600;

    public const PHOTO_WIDTH = 800;

    private int $processed = 0;

    private int $reused = 0;

    /** @var list<string> */
    private array $missing = [];

    /** @var array<string, string> */
    private array $failed = [];

    private int $bytesBefore = 0;

    private int $bytesAfter = 0;

    public function handle(): int
    {
        // Algumas páginas foram enviadas em resolução de impressão (até ~73 megapixels):
        // aberta pelo GD, uma imagem dessas ocupa ~300 MB. Roda só na máquina local.
        ini_set('memory_limit', '2048M');

        $source = rtrim(str_replace('\\', '/', base_path($this->option('source'))), '/');
        if (! is_dir($source)) {
            $source = rtrim(str_replace('\\', '/', (string) $this->option('source')), '/');
        }
        if (! is_dir($source)) {
            $this->error("Pasta de origem não encontrada: {$this->option('source')}");

            return self::FAILURE;
        }

        $optimizer = new ImageOptimizer(Storage::disk('public'));
        $only = $this->option('only');
        $limit = (int) $this->option('limit');

        if (! $only || $only === 'covers') {
            $this->convertCovers($optimizer, $source, $limit);
        }
        if (! $only || $only === 'creators') {
            $this->convertCreatorPhotos($optimizer, $source, $limit);
        }
        if (! $only || $only === 'pages') {
            $this->convertPages($optimizer, $source, $limit);
        }

        $this->newLine();
        $this->info(sprintf(
            'Convertidas: %d (reaproveitadas do disco: %d) | antes: %.1f MB | depois: %.1f MB | economia: %d%%',
            $this->processed,
            $this->reused,
            $this->bytesBefore / 1e6,
            $this->bytesAfter / 1e6,
            $this->bytesBefore ? round(100 - 100 * $this->bytesAfter / $this->bytesBefore) : 0,
        ));

        foreach ($this->missing as $path) {
            $this->warn("Arquivo de origem não encontrado (mantido como estava): {$path}");
        }

        foreach ($this->failed as $path => $error) {
            $this->error("Falha ao converter (mantido como estava): {$path}: {$error}");
        }

        return self::SUCCESS;
    }

    private function convertCovers(ImageOptimizer $optimizer, string $source, int $limit): void
    {
        $works = DB::table('works')->where('cover_path', 'like', 'wp/%')->get(['id', 'cover_path']);
        $this->line("Capas pendentes: {$works->count()}");

        foreach ($works as $work) {
            if ($this->limitReached($limit)) {
                return;
            }
            $file = $this->sourceFile($source, $work->cover_path);
            if (! $file) {
                continue;
            }
            $result = $this->store($optimizer, $file, "works/{$work->id}/cover", self::COVER_WIDTH, self::COVER_VARIANTS);
            DB::table('works')->where('id', $work->id)->update(['cover_path' => $result['path']]);
            $this->track($file, $result['size']);
        }
    }

    private function convertCreatorPhotos(ImageOptimizer $optimizer, string $source, int $limit): void
    {
        $creators = DB::table('creators')->where('photo_path', 'like', 'wp/%')->get(['id', 'photo_path']);
        $this->line("Fotos de produtores pendentes: {$creators->count()}");

        foreach ($creators as $creator) {
            if ($this->limitReached($limit)) {
                return;
            }
            $file = $this->sourceFile($source, $creator->photo_path);
            if (! $file) {
                continue;
            }
            $result = $this->store($optimizer, $file, "creators/{$creator->id}/photo", self::PHOTO_WIDTH, [200]);
            DB::table('creators')->where('id', $creator->id)->update(['photo_path' => $result['path']]);
            $this->track($file, $result['size']);
        }
    }

    private function convertPages(ImageOptimizer $optimizer, string $source, int $limit): void
    {
        $query = DB::table('chapter_pages')
            ->join('chapters', 'chapters.id', '=', 'chapter_pages.chapter_id')
            ->where('chapter_pages.path', 'like', 'wp/%')
            ->orderBy('chapter_pages.id')
            ->select('chapter_pages.id', 'chapter_pages.path', 'chapter_pages.position', 'chapter_pages.chapter_id', 'chapters.work_id');

        $total = (clone $query)->count();
        $this->line("Páginas pendentes: {$total}");
        $bar = $this->output->createProgressBar($limit ? min($limit, $total) : $total);

        // Cada lote numa transação: no SQLite, gravar linha a linha é muito lento.
        $query->chunkById(100, fn ($pages) => DB::transaction(function () use ($pages, $optimizer, $source, $limit, $bar) {
            foreach ($pages as $page) {
                if ($this->limitReached($limit)) {
                    return false;
                }
                $file = $this->sourceFile($source, $page->path);
                if (! $file) {
                    $bar->advance();

                    continue;
                }
                $base = sprintf('works/%d/chapters/%d/%03d', $page->work_id, $page->chapter_id, $page->position);
                try {
                    $result = $this->store($optimizer, $file, $base, self::PAGE_WIDTH);
                } catch (\Throwable $e) {
                    $this->failed[$page->path] = $e->getMessage();
                    $bar->advance();

                    continue;
                }
                DB::table('chapter_pages')->where('id', $page->id)->update([
                    'path' => $result['path'],
                    'width' => $result['width'],
                    'height' => $result['height'],
                    'size_bytes' => $result['size'],
                    'updated_at' => now(),
                ]);
                $this->track($file, $result['size']);
                $bar->advance();
            }
        }), 'chapter_pages.id', 'id');

        $bar->finish();
    }

    /**
     * Converte, ou reaproveita o WebP que já existe para esse caminho (ex.: o banco
     * foi reimportado, ou a conversão anterior foi interrompida). --force reconverte.
     *
     * @param  list<int>  $variants
     * @return array{path: string, width: int, height: int, size: int}
     */
    private function store(ImageOptimizer $optimizer, string $file, string $base, int $maxWidth, array $variants = []): array
    {
        $disk = Storage::disk('public');

        if (! $this->option('force')) {
            $pattern = '/^'.preg_quote(basename($base), '/').'-[0-9a-f]{10}\.webp$/';
            $existing = collect($disk->files(dirname($base)))
                ->filter(fn (string $f) => preg_match($pattern, basename($f)) === 1)
                ->values();

            // Já convertida antes (e legível): reaproveita em vez de converter de novo.
            $size = $existing->count() === 1 ? @getimagesize($disk->path($existing[0])) : false;
            if ($size !== false) {
                [$width, $height] = $size;
                $this->reused++;

                return ['path' => $existing[0], 'width' => $width, 'height' => $height, 'size' => $disk->size($existing[0])];
            }
        }

        return $optimizer->store($file, $base, $maxWidth, $variants);
    }

    private function sourceFile(string $source, string $legacyPath): ?string
    {
        $file = $source.'/'.substr($legacyPath, 3);
        if (is_file($file)) {
            return $file;
        }
        $this->missing[] = $legacyPath;

        return null;
    }

    private function track(string $file, int $sizeAfter): void
    {
        $this->processed++;
        $this->bytesBefore += (int) filesize($file);
        $this->bytesAfter += $sizeAfter;
    }

    private function limitReached(int $limit): bool
    {
        return $limit > 0 && $this->processed >= $limit;
    }
}
