<?php

namespace Geremp\Blog\Tests\Feature;

use Geremp\Blog\Models\Category;
use Geremp\Blog\Models\Post;
use Geremp\Blog\Tests\TestCase;

class PublicAndAdminTest extends TestCase
{
    private function makePost(array $attrs = []): Post
    {
        return Post::create(array_merge([
            'title' => 'Título do post',
            'slug' => 'titulo-do-post',
            'content' => "## Seção\n\nConteúdo **forte**.\n\n<script>alert(1)</script>",
            'status' => Post::PUBLISHED,
            'published_at' => now()->subHour(),
        ], $attrs));
    }

    public function test_post_publicado_aparece_com_seo(): void
    {
        $this->makePost();

        $this->get('/blog')->assertOk()->assertSee('Título do post');

        $this->get('/blog/titulo-do-post')
            ->assertOk()
            ->assertSee('<strong>forte</strong>', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('<link rel="canonical" href="http://localhost/blog/titulo-do-post">', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_rascunho_e_agendado_nao_aparecem(): void
    {
        $this->makePost(['slug' => 'rascunho', 'title' => 'Rascunho X', 'status' => Post::DRAFT]);
        $this->makePost(['slug' => 'futuro', 'title' => 'Futuro X', 'published_at' => now()->addDay()]);

        $this->get('/blog/rascunho')->assertNotFound();
        $this->get('/blog/futuro')->assertNotFound();
        $this->get('/blog')->assertDontSee('Rascunho X')->assertDontSee('Futuro X');
        $this->get('/blog/sitemap.xml')->assertDontSee('futuro');
    }

    public function test_sitemap_rss_e_categoria(): void
    {
        $cat = Category::create(['name' => 'Dicas', 'slug' => 'dicas']);
        $this->makePost(['category_id' => $cat->id]);

        $this->get('/blog/sitemap.xml')->assertOk()->assertSee('http://localhost/blog/titulo-do-post')->assertSee('/blog/categoria/dicas');
        $this->get('/blog/feed')->assertOk()->assertSee('<rss', false)->assertSee('Título do post');
        $this->get('/blog/categoria/dicas')->assertOk()->assertSee('Título do post');
    }

    public function test_painel_so_para_quem_pode(): void
    {
        $this->actingAs($this->admin(false))->get('/admin/blog')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/blog')->assertOk();
    }

    public function test_painel_cria_previa_e_publica(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/blog/posts', [
            'title' => 'Novo pelo painel',
            'content' => 'Texto',
            'status' => 'draft',
            'tags' => 'um, dois',
        ])->assertRedirect();

        $post = Post::firstWhere('slug', 'novo-pelo-painel');
        $this->assertSame('draft', $post->state());
        $this->assertCount(2, $post->tags);

        $this->get('/admin/blog/posts/'.$post->id.'/previa')->assertOk()->assertSee('Prévia');

        $this->post('/admin/blog/posts/'.$post->id.'/publicar')->assertRedirect();
        $this->assertSame('published', $post->fresh()->state());
        $this->get('/blog/novo-pelo-painel')->assertOk();
    }
}
