<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Work;
use App\Support\ReadingStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReadingStatsTest extends TestCase
{
    use RefreshDatabase;

    private function chapter(string $workSlug = 'obra'): Chapter
    {
        $work = Work::factory()->published()->create(['slug' => $workSlug]);

        return Chapter::factory()->for($work)->published()->create(['slug' => 'cap-1']);
    }

    private function dailyReads(Chapter $chapter): int
    {
        return (int) DB::table('chapter_daily_reads')->where('chapter_id', $chapter->id)->sum('read_count');
    }

    private function seedReads(Work $work, int $reads, int $daysAgo = 0): void
    {
        $chapter = $work->chapters()->first() ?? Chapter::factory()->for($work)->published()->create();
        DB::table('chapter_daily_reads')->insert([
            'chapter_id' => $chapter->id, 'work_id' => $work->id,
            'day' => now()->subDays($daysAgo)->toDateString(), 'read_count' => $reads,
        ]);
    }

    public function test_valid_read_is_recorded_per_day_once_per_session(): void
    {
        $chapter = $this->chapter();

        $this->get('/leronline/obra/cap-1');
        $this->get('/leronline/obra/cap-1'); // mesma sessão: não conta de novo

        $this->assertSame(1, $this->dailyReads($chapter));
        $this->assertSame(now()->toDateString(), DB::table('chapter_daily_reads')->value('day'));

        // Outra sessão no mesmo dia soma na mesma linha.
        $this->flushSession();
        $this->get('/leronline/obra/cap-1');
        $this->assertSame(2, $this->dailyReads($chapter));
        $this->assertSame(1, DB::table('chapter_daily_reads')->count());
    }

    public function test_bots_and_link_previews_do_not_count(): void
    {
        $chapter = $this->chapter();

        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/leronline/obra/cap-1');
        $this->flushSession();
        $this->withHeader('User-Agent', 'WhatsApp/2.23')->get('/leronline/obra/cap-1');

        $this->assertSame(0, $this->dailyReads($chapter));
        $this->assertSame(0, $chapter->fresh()->views_count);
    }

    public function test_top_works_ranks_the_last_thirty_days(): void
    {
        $a = Work::factory()->published()->create(['title' => 'A']);
        $b = Work::factory()->published()->create(['title' => 'B']);
        $old = Work::factory()->published()->create(['title' => 'Antiga']);
        $hidden = Work::factory()->pending()->create(['title' => 'Oculta']);

        $this->seedReads($a, 5);
        $this->seedReads($b, 3, daysAgo: 1);
        $this->seedReads($b, 4, daysAgo: 29);
        $this->seedReads($old, 100, daysAgo: 30); // fora da janela
        $this->seedReads($hidden, 50);

        $this->assertSame(['B', 'A'], ReadingStats::topWorks()->pluck('title')->all());
    }

    public function test_home_switches_to_monthly_ranking_once_there_is_history(): void
    {
        Work::factory()->published()->create(['title' => 'Clássica', 'views_count' => 9999]);
        $this->get('/')->assertInertia(fn (Assert $p) => $p
            ->where('popularPeriod', 'all')
            ->where('popular.0.title', 'Clássica'));

        foreach (['Um' => 3, 'Dois' => 9, 'Três' => 5] as $title => $reads) {
            $this->seedReads(Work::factory()->published()->create(['title' => $title]), $reads);
        }

        $this->get('/')->assertInertia(fn (Assert $p) => $p
            ->where('popularPeriod', 'month')
            ->has('popular', 3)
            ->where('popular.0.title', 'Dois'));
    }
}
