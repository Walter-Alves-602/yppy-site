<?php

namespace Tests\Feature\Admin;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Models\Chapter;
use App\Models\Creator;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChaptersPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    private Work $work;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->author = User::factory()->create();
        $this->author->grantRole(Role::Author);
        $this->work = Work::factory()->published()->create();
        $this->work->creators()->attach(Creator::factory()->create(['user_id' => $this->author->id]), ['role' => 'author']);
    }

    private function image(string $name = 'pagina.png', int $w = 400, int $h = 600): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        $path = tempnam(sys_get_temp_dir(), 'pg').'.png';
        imagepng($img, $path);
        imagedestroy($img);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    private function newChapter(): Chapter
    {
        $this->actingAs($this->author)->post("/admin/obras/{$this->work->id}/capitulos", ['title' => 'Capítulo 3']);

        return Chapter::latest('id')->firstOrFail();
    }

    public function test_author_creates_a_draft_chapter_at_the_end(): void
    {
        Chapter::factory()->for($this->work)->published()->create(['position' => 2]);

        $chapter = $this->newChapter();

        $this->assertSame(ReviewStatus::Draft, $chapter->review_status);
        $this->assertSame(3, $chapter->position);
        $this->assertSame('3', $chapter->number);
        $this->assertSame('capitulo-3', $chapter->slug);
        $this->assertSame($this->author->id, $chapter->created_by);
    }

    public function test_pages_are_uploaded_one_by_one_converted_and_appended(): void
    {
        $chapter = $this->newChapter();

        foreach (['01.png', '02.png', '03.png'] as $name) {
            $this->actingAs($this->author)->post("/admin/capitulos/{$chapter->id}/paginas", ['page' => $this->image($name)])->assertSessionHasNoErrors();
        }

        $pages = $chapter->pages()->get();
        $this->assertSame([1, 2, 3], $pages->pluck('position')->all());
        $this->assertSame(400, $pages[0]->width);
        foreach ($pages as $page) {
            $this->assertStringEndsWith('.webp', $page->path);
            Storage::disk('public')->assertExists($page->path);
        }
    }

    public function test_pages_can_be_reordered_and_deleted(): void
    {
        $chapter = $this->newChapter();
        foreach (range(1, 3) as $i) {
            $this->actingAs($this->author)->post("/admin/capitulos/{$chapter->id}/paginas", ['page' => $this->image("{$i}.png", 400 + $i, 600)]);
        }
        [$a, $b, $c] = $chapter->pages()->pluck('id')->all();

        $this->actingAs($this->author)->put("/admin/capitulos/{$chapter->id}/paginas/ordem", ['pages' => [$c, $a, $b]])->assertSessionHasNoErrors();
        $this->assertSame([$c, $a, $b], $chapter->pages()->pluck('id')->all());

        $path = $chapter->pages()->whereKey($a)->value('path');
        $this->actingAs($this->author)->delete("/admin/paginas-de-capitulo/{$a}");

        $this->assertSame([[$c, 1], [$b, 2]], $chapter->pages()->get()->map(fn ($p) => [$p->id, $p->position])->all());
        Storage::disk('public')->assertMissing($path);
    }

    public function test_reorder_respects_the_mysql_limit_of_the_position_column(): void
    {
        // No MySQL a coluna é SMALLINT UNSIGNED (máx. 65535); o SQLite dos testes não confere.
        // O gatilho imita o MySQL: sem ele, este bug passou despercebido.
        DB::unprepared("CREATE TRIGGER position_limit BEFORE UPDATE ON chapter_pages
            WHEN NEW.position > 65535 BEGIN SELECT RAISE(ABORT, 'Out of range value for column position'); END");

        $chapter = $this->newChapter();
        foreach (range(1, 3) as $i) {
            $this->actingAs($this->author)->post("/admin/capitulos/{$chapter->id}/paginas", ['page' => $this->image("{$i}.png")]);
        }
        [$a, $b, $c] = $chapter->pages()->pluck('id')->all();

        $this->actingAs($this->author)->put("/admin/capitulos/{$chapter->id}/paginas/ordem", ['pages' => [$b, $c, $a]])
            ->assertSessionHasNoErrors();
        $this->assertSame([$b, $c, $a], $chapter->pages()->pluck('id')->all());

        $this->actingAs($this->author)->delete("/admin/paginas-de-capitulo/{$c}")->assertRedirect();
        $this->assertSame([[$b, 1], [$a, 2]], $chapter->pages()->get()->map(fn ($p) => [$p->id, $p->position])->all());
    }

    public function test_reorder_must_include_every_page_of_the_chapter(): void
    {
        $chapter = $this->newChapter();
        $other = Chapter::factory()->for($this->work)->create();
        $foreign = $other->pages()->create(['position' => 1, 'path' => 'x.webp']);
        $this->actingAs($this->author)->post("/admin/capitulos/{$chapter->id}/paginas", ['page' => $this->image()]);
        $mine = $chapter->pages()->value('id');

        $this->actingAs($this->author)->put("/admin/capitulos/{$chapter->id}/paginas/ordem", ['pages' => [$mine, $foreign->id]])
            ->assertSessionHasErrors('pages.1');
    }

    public function test_chapter_needs_pages_to_be_submitted(): void
    {
        $chapter = $this->newChapter();

        $this->actingAs($this->author)->post("/admin/capitulos/{$chapter->id}/enviar")->assertSessionHasErrors('submit');

        $this->actingAs($this->author)->post("/admin/capitulos/{$chapter->id}/paginas", ['page' => $this->image()]);
        $this->actingAs($this->author)->post("/admin/capitulos/{$chapter->id}/enviar")->assertSessionHasNoErrors();

        $this->assertSame(ReviewStatus::Pending, $chapter->fresh()->review_status);
    }

    public function test_author_cannot_touch_an_approved_chapter_nor_other_works(): void
    {
        $approved = Chapter::factory()->for($this->work)->published()->create();
        $this->actingAs($this->author)->get("/admin/capitulos/{$approved->id}/editar")->assertForbidden();
        $this->actingAs($this->author)->post("/admin/capitulos/{$approved->id}/paginas", ['page' => $this->image()])->assertForbidden();

        $other = Work::factory()->published()->create();
        $this->actingAs($this->author)->post("/admin/obras/{$other->id}/capitulos", ['title' => 'Intruso'])->assertForbidden();
    }

    public function test_oversized_page_is_rejected_with_its_file_name(): void
    {
        $chapter = $this->newChapter();

        $this->actingAs($this->author)->post("/admin/capitulos/{$chapter->id}/paginas", ['page' => $this->image('gigante.png', 8000, 6000)])
            ->assertSessionHasErrors(['page' => 'gigante.png tem 8.000 × 6.000 pixels. Envie uma versão com até 40 megapixels (ex.: 4000 × 6000).']);

        $this->assertSame(0, $chapter->pages()->count());
    }

    public function test_approving_a_chapter_publishes_it(): void
    {
        $chapter = $this->newChapter();
        $this->actingAs($this->author)->post("/admin/capitulos/{$chapter->id}/paginas", ['page' => $this->image()]);
        $this->actingAs($this->author)->post("/admin/capitulos/{$chapter->id}/enviar");

        $curator = User::factory()->create();
        $curator->grantRole(Role::Curator);
        $this->actingAs($curator)->post("/admin/curadoria/capitulos/{$chapter->id}/aprovar")->assertSessionHasNoErrors();

        $this->assertTrue(Chapter::visible()->whereKey($chapter->id)->exists());
        $this->get("/leronline/{$this->work->slug}/{$chapter->slug}")->assertOk();
    }

    public function test_only_admin_deletes_chapters_and_files_go_too(): void
    {
        $chapter = $this->newChapter();
        $this->actingAs($this->author)->post("/admin/capitulos/{$chapter->id}/paginas", ['page' => $this->image()]);
        $path = $chapter->pages()->value('path');

        $this->actingAs($this->author)->delete("/admin/capitulos/{$chapter->id}")->assertForbidden();

        $admin = User::factory()->create();
        $admin->grantRole(Role::Admin);
        $this->actingAs($admin)->delete("/admin/capitulos/{$chapter->id}")->assertRedirect();

        $this->assertModelMissing($chapter);
        Storage::disk('public')->assertMissing($path);
    }
}
