<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\ChapterPage;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Classificação antes do conteúdo: até 16 anos só informa; 18+ pede confirmação de idade.
 */
class AgeRatingNoticeTest extends TestCase
{
    use RefreshDatabase;

    private function chapterOf(string $rating, ?string $reason = null): Chapter
    {
        $work = Work::factory()->published()->create(['slug' => "obra-{$rating}", 'age_rating' => $rating, 'age_rating_reason' => $reason]);
        $chapter = Chapter::factory()->for($work)->published()->create(['slug' => 'cap-1']);
        $page = new ChapterPage(['position' => 1, 'path' => 'works/x/1.webp', 'width' => 800, 'height' => 1200]);
        $page->chapter()->associate($chapter)->save();

        return $chapter;
    }

    public function test_sixteen_shows_rating_and_reason_without_blocking(): void
    {
        $this->chapterOf('16', 'Ecchi.');

        $this->get('/leronline/obra-16/cap-1')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('rating.value', '16')
            ->where('rating.reason', 'Ecchi.')
            ->where('ageGate', false)
            ->has('pages', 1));
    }

    public function test_adult_work_hides_pages_until_age_is_confirmed(): void
    {
        $chapter = $this->chapterOf('18', 'Nudez.');

        $this->get('/leronline/obra-18/cap-1')->assertInertia(fn (Assert $p) => $p
            ->where('ageGate', true)
            ->has('pages', 0));
        $this->assertSame(0, $chapter->fresh()->views_count, 'sem confirmação não conta leitura');

        $this->from('/leronline/obra-18/cap-1')->post('/confirmar-idade')->assertRedirect('/leronline/obra-18/cap-1');

        $this->get('/leronline/obra-18/cap-1')->assertInertia(fn (Assert $p) => $p
            ->where('ageGate', false)
            ->has('pages', 1));
        $this->assertSame(1, $chapter->fresh()->views_count);
    }

    public function test_adult_gate_does_not_record_reading_progress(): void
    {
        $this->chapterOf('18');
        $reader = User::factory()->create();

        $this->actingAs($reader)->get('/leronline/obra-18/cap-1');

        $this->assertSame(0, $reader->readingProgress()->count());
    }

    public function test_adult_share_preview_uses_the_cover_not_a_page(): void
    {
        $chapter = $this->chapterOf('18');
        $chapter->work->forceFill(['cover_path' => 'works/x/cover.webp'])->save();

        $this->get('/leronline/obra-18/cap-1')
            ->assertSee('works/x/cover.webp', false)
            ->assertDontSee('works/x/1.webp', false);
    }
}
