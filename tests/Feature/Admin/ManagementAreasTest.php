<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\Page;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ManagementAreasTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(Role ...$roles): User
    {
        $user = User::factory()->create();
        foreach ($roles as $role) {
            $user->grantRole($role);
        }

        return $user;
    }

    public function test_every_panel_screen_opens_for_an_admin(): void
    {
        $admin = $this->userWith(Role::Admin, Role::Curator);
        $work = Work::factory()->published()->create();
        $chapter = Chapter::factory()->for($work)->create();
        $creator = Creator::factory()->create();
        $page = Page::create(['slug' => 'sobre', 'title' => 'Sobre', 'body' => '<p>Oi</p>']);
        $comment = new Comment(['body' => 'Legal']);
        $comment->forceFill(['commentable_type' => 'chapter', 'commentable_id' => $chapter->id, 'status' => 'approved', 'author_name' => 'Ana'])->save();
        (new ContactMessage(['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Olá!']))->save();

        $screens = [
            '/admin' => 'admin/Dashboard',
            '/admin/obras' => 'admin/works/Index',
            '/admin/obras/nova' => 'admin/works/Form',
            "/admin/obras/{$work->id}/editar" => 'admin/works/Form',
            "/admin/obras/{$work->id}/capitulos" => 'admin/chapters/Index',
            "/admin/obras/{$work->id}/capitulos/novo" => 'admin/chapters/Form',
            "/admin/capitulos/{$chapter->id}/editar" => 'admin/chapters/Form',
            '/admin/curadoria' => 'admin/curation/Index',
            '/admin/comentarios' => 'admin/comments/Index',
            '/admin/mensagens' => 'admin/messages/Index',
            '/admin/generos-e-tags' => 'admin/taxonomies/Index',
            '/admin/produtores' => 'admin/creators/Index',
            '/admin/produtores/novo' => 'admin/creators/Form',
            "/admin/produtores/{$creator->id}/editar" => 'admin/creators/Form',
            '/admin/paginas' => 'admin/pages/Index',
            '/admin/paginas/nova' => 'admin/pages/Form',
            "/admin/paginas/{$page->id}/editar" => 'admin/pages/Form',
            '/admin/usuarios' => 'admin/users/Index',
        ];

        foreach ($screens as $url => $component) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $p) => $p->component($component));
        }
    }

    public function test_staff_areas_are_closed_to_authors(): void
    {
        $author = $this->userWith(Role::Author);

        foreach (['/admin/comentarios', '/admin/mensagens', '/admin/generos-e-tags', '/admin/produtores', '/admin/paginas', '/admin/usuarios'] as $url) {
            $this->actingAs($author)->get($url)->assertForbidden();
        }
    }

    public function test_only_admin_manages_users(): void
    {
        $this->actingAs($this->userWith(Role::Curator))->get('/admin/usuarios')->assertForbidden();
        $reader = $this->userWith();

        $admin = $this->userWith(Role::Admin);
        $this->actingAs($admin)->put("/admin/usuarios/{$reader->id}/perfis", ['roles' => ['author']])->assertSessionHasNoErrors();

        $this->assertTrue($reader->fresh()->hasRole(Role::Author));
        $this->assertSame([$admin->id], \DB::table('role_user')->where('user_id', $reader->id)->pluck('granted_by')->all());

        $this->actingAs($admin)->put("/admin/usuarios/{$reader->id}/perfis", ['roles' => []]);
        $this->assertSame([], $reader->fresh()->roles());
    }

    public function test_admin_cannot_remove_their_own_admin_role(): void
    {
        $admin = $this->userWith(Role::Admin);

        $this->actingAs($admin)->put("/admin/usuarios/{$admin->id}/perfis", ['roles' => ['curator']])->assertSessionHasErrors('roles');
        $this->assertTrue($admin->fresh()->hasRole(Role::Admin));
    }

    public function test_comments_can_be_hidden_as_spam_and_deleted(): void
    {
        $work = Work::factory()->published()->create(['slug' => 'obra']);
        $comment = new Comment(['body' => 'Compre seguidores!']);
        $comment->forceFill(['commentable_type' => 'work', 'commentable_id' => $work->id, 'status' => 'approved', 'author_name' => 'Spammer'])->save();
        $editor = $this->userWith(Role::Editor);

        $this->actingAs($editor)->put("/admin/comentarios/{$comment->id}", ['status' => 'spam']);
        $this->get('/leronline/obra')->assertDontSee('Compre seguidores!');

        $this->actingAs($editor)->delete("/admin/comentarios/{$comment->id}");
        $this->assertSoftDeleted($comment);
    }

    public function test_messages_can_be_marked_read_and_deleted(): void
    {
        $message = new ContactMessage(['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Olá, equipe!']);
        $message->save();
        $editor = $this->userWith(Role::Editor);

        $this->actingAs($editor)->put("/admin/mensagens/{$message->id}/lida");
        $this->assertNotNull($message->fresh()->read_at);

        $this->actingAs($editor)->delete("/admin/mensagens/{$message->id}");
        $this->assertModelMissing($message);
    }

    public function test_genres_are_created_renamed_and_deleted(): void
    {
        $editor = $this->userWith(Role::Editor);

        $this->actingAs($editor)->post('/admin/generos-e-tags/generos', ['name' => 'Ficção científica'])->assertSessionHasNoErrors();
        $genre = Genre::firstOrFail();
        $this->assertSame('ficcao-cientifica', $genre->slug);

        $this->actingAs($editor)->put("/admin/generos-e-tags/generos/{$genre->id}", ['name' => 'Sci-fi']);
        $this->assertSame(['Sci-fi', 'ficcao-cientifica'], [$genre->fresh()->name, $genre->fresh()->slug], 'slug não muda');

        $work = Work::factory()->create();
        $work->genres()->attach($genre);
        $this->actingAs($editor)->delete("/admin/generos-e-tags/generos/{$genre->id}");
        $this->assertSame(0, $work->genres()->count());

        $this->actingAs($editor)->post('/admin/generos-e-tags/inexistente', ['name' => 'X'])->assertNotFound();
    }

    public function test_only_admin_links_a_creator_to_an_account(): void
    {
        $person = User::factory()->create(['email' => 'pessoa@example.com']);
        $editor = $this->userWith(Role::Editor);

        $this->actingAs($editor)->post('/admin/produtores', ['name' => 'Fulana', 'account_email' => 'pessoa@example.com']);
        $this->assertNull(Creator::firstOrFail()->user_id, 'editor não vincula conta');

        $this->actingAs($this->userWith(Role::Admin))->put('/admin/produtores/'.Creator::first()->id, ['name' => 'Fulana', 'account_email' => 'pessoa@example.com']);
        $this->assertSame($person->id, Creator::first()->user_id);
    }

    public function test_creator_with_works_cannot_be_deleted(): void
    {
        $creator = Creator::factory()->create();
        Work::factory()->create()->creators()->attach($creator, ['role' => 'artist']);

        $this->actingAs($this->userWith(Role::Editor))->delete("/admin/produtores/{$creator->id}")->assertSessionHasErrors('delete');
        $this->assertModelExists($creator);
    }

    public function test_page_body_is_sanitized_on_save_and_reserved_urls_are_refused(): void
    {
        $editor = $this->userWith(Role::Editor);

        $this->actingAs($editor)->post('/admin/paginas', [
            'title' => 'Regulamento', 'slug' => 'regulamento', 'published' => '1',
            'body' => '<h2>Regras</h2><p onclick="x()">Texto</p><script>alert(1)</script>',
        ])->assertSessionHasNoErrors();

        $page = Page::where('slug', 'regulamento')->firstOrFail();
        $this->assertSame('<h2>Regras</h2><p>Texto</p>', $page->body);
        $this->get('/regulamento')->assertOk();

        $this->actingAs($editor)->post('/admin/paginas', ['title' => 'X', 'slug' => 'admin'])->assertSessionHasErrors('slug');
    }
}
