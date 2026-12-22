<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lista pública de capítulos em JSON (usada pelo SGA para avisar os jogadores).
 */
class ChapterFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_only_published_chapters_in_order(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'a-stranger-group-of-adventures', 'title' => 'A Stranger Group of Adventures']);
        Chapter::factory()->for($work)->published()->create(['slug' => 'capitulo-2', 'number' => '2', 'title' => 'A guilda', 'position' => 2]);
        Chapter::factory()->for($work)->published()->create(['slug' => 'capitulo-1', 'number' => '1', 'title' => null, 'position' => 1]);
        Chapter::factory()->for($work)->pending()->create(['slug' => 'capitulo-3', 'position' => 3]);
        // Aprovado, mas agendado para o futuro: ainda não aparece.
        Chapter::factory()->for($work)->published()->create(['slug' => 'capitulo-4', 'position' => 4, 'published_at' => now()->addDay()]);

        $this->getJson('/api/obras/a-stranger-group-of-adventures/capitulos')
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=300, public')
            ->assertJsonPath('work.title', 'A Stranger Group of Adventures')
            ->assertJsonCount(2, 'chapters')
            ->assertJsonPath('chapters.0.position', 1)
            ->assertJsonPath('chapters.0.title', null)
            ->assertJsonPath('chapters.0.url', url('/leronline/a-stranger-group-of-adventures/capitulo-1'))
            ->assertJsonPath('chapters.1.number', '2')
            ->assertJsonPath('chapters.1.title', 'A guilda');
    }

    public function test_unpublished_or_missing_work_is_not_found(): void
    {
        $draft = Work::factory()->create(['slug' => 'rascunho']);
        Chapter::factory()->for($draft)->published()->create();

        $this->getJson('/api/obras/rascunho/capitulos')->assertNotFound();
        $this->getJson('/api/obras/nao-existe/capitulos')->assertNotFound();
    }
}
