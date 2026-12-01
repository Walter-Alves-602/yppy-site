<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Models\AuthorApplication;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\Style;
use App\Models\User;
use App\Models\Work;
use App\Notifications\AuthorApplicationApproved;
use App\Notifications\AuthorApplicationSubmitted;
use App\Notifications\SubmissionRejected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthorApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        config(['yppy.notify.author_applications' => 'curadoria@example.com']);
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'artistic_name' => 'Ana Desenha',
            'bio' => 'Desenho quadrinhos desde 2015 e publico no Instagram.',
            'links' => ['https://instagram.com/ana'],
            'published_before' => '0',
            'work_title' => 'Lua Cheia',
            'roles' => ['obra_inteira'],
            'style_id' => Style::where('slug', 'hq')->value('id'),
            'genres' => [Genre::firstOrCreate(['slug' => 'aventura'], ['name' => 'Aventura'])->id],
            'synopsis' => 'Uma menina descobre que a lua guarda segredos antigos.',
            'audience' => 'juvenil',
            'elsewhere' => '0',
            'work_file' => UploadedFile::fake()->create('lua-cheia.pdf', 500, 'application/pdf'),
            'consent_promote' => '1',
            'consent_publish' => '1',
            'consent_authorship' => '1',
            'consent_terms' => '1',
        ];
    }

    private function curator(): User
    {
        $curator = User::factory()->create();
        $curator->grantRole(Role::Curator);

        return $curator;
    }

    public function test_reader_submits_the_whole_work_and_the_team_is_notified(): void
    {
        $reader = User::factory()->create(['birth_date' => '1995-03-10']);

        $this->actingAs($reader)->get('/quero-ser-autor')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('public/authors/Apply')->where('state', 'form'));

        $this->actingAs($reader)->post('/quero-ser-autor', $this->payload())->assertSessionHasNoErrors();

        $application = AuthorApplication::firstOrFail();
        $this->assertSame('Lua Cheia', $application->work_title);
        $this->assertFalse($application->is_minor);
        $this->assertSame(['Aventura'], $application->answers['generos']);
        Storage::disk('local')->assertExists($application->work_file_path);
        Notification::assertSentTo(new AnonymousNotifiable, AuthorApplicationSubmitted::class);

        $this->actingAs($reader)->get('/quero-ser-autor')->assertInertia(fn (Assert $p) => $p->where('state', 'pending'));
        $this->actingAs($reader)->post('/quero-ser-autor', $this->payload())->assertForbidden();
    }

    public function test_the_whole_work_and_the_authorizations_are_required(): void
    {
        $reader = User::factory()->create(['birth_date' => '1995-03-10']);

        $this->actingAs($reader)->post('/quero-ser-autor', ['work_file' => null] + $this->payload(['consent_terms' => null]))
            ->assertSessionHasErrors(['consent_terms']);
        $data = $this->payload();
        unset($data['work_file']);
        $this->actingAs($reader)->post('/quero-ser-autor', $data)->assertSessionHasErrors('work_file');

        $this->actingAs($reader)->post('/quero-ser-autor', $this->payload(['incomplete_story' => '1']))
            ->assertSessionHasErrors('consistency_url');
        $this->assertSame(0, AuthorApplication::count());
    }

    public function test_coauthors_by_nick_and_unknown_nicks_are_refused(): void
    {
        // Nick com maiúsculas é encontrado mesmo digitado em minúsculas.
        User::factory()->create(['username' => 'Beto_Cores', 'name' => 'Beto']);
        $reader = User::factory()->create(['birth_date' => '1995-03-10']);

        $this->actingAs($reader)->post('/quero-ser-autor', $this->payload(['coauthors' => [['account' => '@ninguem', 'role' => 'cores']]]))
            ->assertSessionHasErrors('coauthors.0.account');

        $this->actingAs($reader)->post('/quero-ser-autor', $this->payload(['coauthors' => [
            ['account' => '@beto_cores', 'role' => 'cores'],
            ['name' => 'Carla (sem conta)', 'role' => 'letreiramento'],
        ]]))->assertSessionHasNoErrors();

        $team = AuthorApplication::firstOrFail()->answers['equipe'];
        $this->assertSame(['nome' => 'Beto', 'conta' => '@Beto_Cores', 'funcao' => 'Cores'], $team[0]);
        $this->assertNull($team[1]['conta']);
    }

    public function test_minor_application_is_flagged_and_birth_date_is_saved(): void
    {
        $teen = User::factory()->create();
        $birth = now()->subYears(16)->toDateString();

        $this->actingAs($teen)->post('/quero-ser-autor', $this->payload(['birth_date' => $birth]))->assertSessionHasNoErrors();

        $application = AuthorApplication::firstOrFail();
        $this->assertTrue($application->is_minor);
        $this->assertSame(16, $application->age_at_submission);
        $this->assertSame($birth, $teen->fresh()->birth_date->toDateString());
    }

    public function test_rejection_emails_the_selected_reasons(): void
    {
        $reader = User::factory()->create(['birth_date' => '1995-03-10']);
        $this->actingAs($reader)->post('/quero-ser-autor', $this->payload());
        $application = AuthorApplication::firstOrFail();
        $curator = $this->curator();

        $this->actingAs($curator)->post("/admin/curadoria/autores/{$application->id}/recusar")->assertSessionHasErrors('notes');
        $this->actingAs($curator)->post("/admin/curadoria/autores/{$application->id}/recusar", ['reasons' => ['illegible', 'writing']])
            ->assertSessionHasNoErrors();

        $this->assertSame(ReviewStatus::Rejected, $application->fresh()->status);
        Notification::assertSentTo($reader, SubmissionRejected::class, function (SubmissionRejected $n) use ($reader) {
            $mail = $n->toMail($reader);
            $text = implode("\n", $mail->introLines).implode("\n", $mail->outroLines);

            return $n->reasons === ['illegible', 'writing']
                && str_contains($text, 'Sua obra **Lua Cheia** não foi aprovada. Motivos:')
                && str_contains($text, 'Está ilegível.')
                && str_contains($text, 'A equipe da Yppy está disponível para eventuais esclarecimentos pelo e-mail:');
        });
    }

    public function test_curator_downloads_the_work_and_approval_makes_an_author(): void
    {
        $reader = User::factory()->create(['birth_date' => '1995-03-10']);
        $this->actingAs($reader)->post('/quero-ser-autor', $this->payload());
        $application = AuthorApplication::firstOrFail();
        $curator = $this->curator();

        $this->actingAs($curator)->get("/admin/curadoria/autores/{$application->id}/obra")->assertOk()->assertDownload('lua-cheia.pdf');
        $this->actingAs($reader)->get("/admin/curadoria/autores/{$application->id}/obra")->assertForbidden();

        $this->actingAs($curator)->post("/admin/curadoria/autores/{$application->id}/aprovar")->assertSessionHasNoErrors();
        $this->assertTrue($reader->fresh()->hasRole(Role::Author));
        Notification::assertSentTo($reader, AuthorApplicationApproved::class);
    }

    public function test_minor_work_goes_live_on_the_18th_birthday_unless_parents_authorize(): void
    {
        $birth = now()->subYears(17)->subMonths(2)->startOfDay();
        $teen = User::factory()->create(['birth_date' => $birth->toDateString()]);
        $this->actingAs($teen)->post('/quero-ser-autor', $this->payload());
        $application = AuthorApplication::firstOrFail();
        $curator = $this->curator();
        $this->actingAs($curator)->post("/admin/curadoria/autores/{$application->id}/aprovar");

        $work = Work::factory()->pending()->create(['slug' => 'lua-cheia', 'created_by' => $teen->id]);
        $work->creators()->attach(Creator::factory()->create(['user_id' => $teen->id]), ['role' => 'author']);

        $this->actingAs($curator)->post("/admin/curadoria/obras/{$work->id}/aprovar", [
            'age_rating' => 'L', 'licensing' => 'independent',
        ])->assertSessionHasNoErrors();

        $work->refresh();
        $this->assertSame(ReviewStatus::Approved, $work->review_status);
        $this->assertSame($birth->addYears(18)->toDateString(), $work->published_at->toDateString());
        $this->assertFalse($work->isPublished());

        // A autorização dos pais chega: publica na hora.
        $this->actingAs($curator)->post("/admin/curadoria/autores/{$application->id}/autorizacao-dos-pais")->assertSessionHasNoErrors();
        $this->assertTrue($work->fresh()->isPublished());
    }

    public function test_work_rejection_uses_reasons_and_emails_the_author(): void
    {
        $author = User::factory()->create();
        $author->grantRole(Role::Author);
        $work = Work::factory()->pending()->create(['created_by' => $author->id, 'title' => 'Sol']);

        $this->actingAs($this->curator())->post("/admin/curadoria/obras/{$work->id}/recusar", ['reasons' => ['terms'], 'notes' => 'Veja a página 3.'])
            ->assertSessionHasNoErrors();

        $this->assertStringContainsString('Não é compatível com os nossos termos de uso.', $work->fresh()->review_notes);
        Notification::assertSentTo($author, SubmissionRejected::class, fn (SubmissionRejected $n) => $n->title === 'Sol' && $n->notes === 'Veja a página 3.');
    }

    public function test_readers_set_a_nick_in_the_profile(): void
    {
        $reader = User::factory()->create(['birth_date' => '1995-03-10']);

        $this->actingAs($reader)->patch('/settings/profile', ['name' => $reader->name, 'email' => $reader->email, 'birth_date' => '1995-03-10', 'username' => '@Ana_Desenha'])
            ->assertSessionHasNoErrors();
        // Mantém as maiúsculas; "ana_desenha" (abaixo) conta como repetido.
        $this->assertSame('Ana_Desenha', $reader->fresh()->username);

        $other = User::factory()->create();
        $this->actingAs($other)->patch('/settings/profile', ['name' => $other->name, 'email' => $other->email, 'username' => 'ana_desenha'])
            ->assertSessionHasErrors('username');
    }
}
