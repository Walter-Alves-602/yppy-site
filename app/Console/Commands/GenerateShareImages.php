<?php

namespace App\Console\Commands;

use App\Models\Work;
use App\Support\Media\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Gera a cópia JPEG das capas (prévia de link no WhatsApp/redes, que não mostram WebP).
 * Capas novas já ganham a cópia no upload; este comando cobre as existentes.
 */
class GenerateShareImages extends Command
{
    protected $signature = 'media:share-images {--force : Gera de novo mesmo se já existir}';

    protected $description = 'Gera as capas em JPEG usadas nas prévias de link (og:image)';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $optimizer = new ImageOptimizer($disk);
        $created = $skipped = $failed = 0;

        Work::withTrashed()->whereNotNull('cover_path')->where('cover_path', 'not like', 'wp/%')->orderBy('id')
            ->each(function (Work $work) use ($disk, $optimizer, &$created, &$skipped, &$failed) {
                $target = ImageOptimizer::jpegCopyPath($work->cover_path);

                if (! $disk->exists($work->cover_path) || (! $this->option('force') && $disk->exists($target))) {
                    $skipped++;

                    return;
                }

                try {
                    $optimizer->jpegCopy($work->cover_path);
                    $created++;
                } catch (Throwable $e) {
                    $failed++;
                    $this->warn("{$work->title}: {$e->getMessage()}");
                }
            });

        $this->info("Criadas: {$created} · já existiam/sem arquivo: {$skipped} · falhas: {$failed}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
