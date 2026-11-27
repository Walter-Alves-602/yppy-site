<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Redirect;
use App\Notifications\ContactMessageReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PagesAndContactTest extends TestCase
{
    use RefreshDatabase;

    private function page(array $attributes): Page
    {
        return Page::create($attributes + ['title' => 'Título', 'body' => '<p>Texto</p>']);
    }

    public function test_published_page_is_served_at_its_legacy_url(): void
    {
        $this->page(['slug' => 'sobre', 'title' => 'Sobre a Yppy', 'published_at' => now()->subDay()]);

        $this->get('/sobre')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/pages/Show')
                ->where('page.title', 'Sobre a Yppy'))
            ->assertSee('<meta property="og:title" content="Sobre a Yppy">', false);
    }

    public function test_draft_page_is_404(): void
    {
        $this->page(['slug' => 'rascunho']);

        $this->get('/rascunho')->assertNotFound();
    }

    public function test_page_body_is_sanitized_when_rendered(): void
    {
        $this->page([
            'slug' => 'perigosa',
            'published_at' => now()->subDay(),
            'body' => '<p onclick="alert(1)">Oi</p><script>alert(2)</script>',
        ]);

        $this->get('/perigosa')->assertInertia(fn (Assert $page) => $page->where('page.body', '<p>Oi</p>'));
    }

    public function test_fallback_never_shadows_real_routes(): void
    {
        $this->page(['slug' => 'login', 'title' => 'Página impostora', 'published_at' => now()->subDay()]);

        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('auth/Login'));
    }

    public function test_legacy_redirects_work_with_or_without_trailing_slash(): void
    {
        Redirect::create(['from_path' => '/concurso-da-yppy-e/', 'to_path' => '/concurso-de-hqs-da-yppy-2/', 'status_code' => 301]);

        $this->get('/concurso-da-yppy-e')->assertRedirect('/concurso-de-hqs-da-yppy-2/')->assertStatus(301);

        $this->assertSame(1, Redirect::first()->hits);
    }

    public function test_unknown_url_is_404(): void
    {
        $this->get('/nao-existe')->assertNotFound();
        $this->get('/a/b/c')->assertNotFound();
    }

    public function test_contact_message_is_saved_and_notifies_the_team(): void
    {
        Notification::fake();
        config(['yppy.contact_email' => 'equipe@example.com']);

        $this->from('/contato')->post('/contato', [
            'name' => 'Maria',
            'email' => 'maria@example.com',
            'message' => 'Quero saber como publicar minha HQ.',
        ])->assertRedirect('/contato');

        $message = ContactMessage::first();
        $this->assertSame('Maria', $message->name);
        $this->assertNotNull($message->ip_hash);
        Notification::assertSentOnDemand(ContactMessageReceived::class);
    }

    public function test_contact_message_is_saved_even_without_email_configured(): void
    {
        Notification::fake();
        config(['yppy.contact_email' => null]);

        $this->post('/contato', ['name' => 'João', 'email' => 'joao@example.com', 'message' => 'Mensagem de teste aqui.']);

        $this->assertSame(1, ContactMessage::count());
        Notification::assertNothingSent();
    }

    public function test_contact_validates_input(): void
    {
        $this->post('/contato', ['name' => '', 'email' => 'nao-e-email', 'message' => 'curta'])
            ->assertSessionHasErrors(['name', 'email', 'message']);

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_honeypot_silently_discards_bots(): void
    {
        $this->post('/contato', [
            'name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'Compre agora, promoção!', 'website' => 'http://spam',
        ])->assertRedirect();

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_contact_form_is_rate_limited(): void
    {
        $data = ['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Mensagem número qualquer.'];

        foreach (range(1, 5) as $i) {
            $this->post('/contato', $data)->assertRedirect();
        }

        $this->post('/contato', $data)->assertStatus(429);
    }
}
