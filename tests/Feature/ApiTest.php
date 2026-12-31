<?php

namespace Geremp\Blog\Tests\Feature;

use Geremp\Blog\Events\DraftCreatedViaApi;
use Geremp\Blog\Models\ApiToken;
use Geremp\Blog\Models\Category;
use Geremp\Blog\Models\Post;
use Geremp\Blog\Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;

class ApiTest extends TestCase
{
    private function token(bool $canPublish = false): string
    {
        return ApiToken::issue('ia', $canPublish)[1];
    }

    private function api(string $token): static
    {
        return $this->withHeaders(['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json']);
    }

    public function test_sem_token_ou_com_token_revogado_recusa(): void
    {
        $this->postJson('/api/blog/posts', ['title' => 'x', 'content' => 'y'])->assertStatus(401);

        [$token, $plain] = ApiToken::issue('ia');
        $token->update(['revoked_at' => now()]);

        $this->api($plain)->postJson('/api/blog/posts', ['title' => 'x', 'content' => 'y'])->assertStatus(401);
    }

    public function test_cria_rascunho_por_padrao_e_avisa(): void
    {
        Event::fake([DraftCreatedViaApi::class]);

        $res = $this->api($this->token())->postJson('/api/blog/posts', [
            'title' => 'Como organizar o atendimento no WhatsApp',
            'content' => "## Introdução\n\nTexto.",
            'tags' => ['WhatsApp', 'Atendimento'],
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.state', 'draft')
            ->assertJsonPath('data.slug', 'como-organizar-o-atendimento-no-whatsapp')
            ->assertJsonCount(2, 'data.tags');

        $this->assertSame(Post::SOURCE_API, Post::first()->source);
        Event::assertDispatched(DraftCreatedViaApi::class);
    }

    public function test_token_sem_permissao_nao_publica(): void
    {
        $this->api($this->token())->postJson('/api/blog/posts', [
            'title' => 'X', 'content' => 'Y', 'status' => 'published',
        ])->assertForbidden();

        $this->assertSame(0, Post::count());
    }

    public function test_token_com_permissao_publica_e_agenda(): void
    {
        $token = $this->token(true);

        $this->api($token)->postJson('/api/blog/posts', ['title' => 'Agora', 'content' => 'Y', 'status' => 'published'])
            ->assertCreated()->assertJsonPath('data.state', 'published');

        $this->api($token)->postJson('/api/blog/posts', [
            'title' => 'Depois', 'content' => 'Y', 'status' => 'scheduled', 'published_at' => now()->addDay()->toIso8601String(),
        ])->assertCreated()->assertJsonPath('data.state', 'scheduled');

        $this->api($token)->postJson('/api/blog/posts', [
            'title' => 'Errado', 'content' => 'Y', 'status' => 'scheduled', 'published_at' => now()->subDay()->toIso8601String(),
        ])->assertStatus(422)->assertJsonValidationErrors('published_at');
    }

    public function test_idempotency_key_nao_duplica(): void
    {
        $token = $this->token();
        $payload = ['title' => 'Mesmo post', 'content' => 'Y'];

        $first = $this->api($token)->withHeaders(['Idempotency-Key' => 'abc'])->postJson('/api/blog/posts', $payload)->assertCreated();
        $second = $this->api($token)->withHeaders(['Idempotency-Key' => 'abc'])->postJson('/api/blog/posts', $payload)->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Post::count());
    }

    public function test_slug_repetido_ganha_sufixo_e_aviso(): void
    {
        $token = $this->token();
        $this->api($token)->postJson('/api/blog/posts', ['title' => 'Guia completo', 'content' => 'Y'])->assertCreated();

        $res = $this->api($token)->postJson('/api/blog/posts', ['title' => 'Guia completo', 'content' => 'Z'])->assertCreated();

        $res->assertJsonPath('data.slug', 'guia-completo-2');
        $this->assertNotEmpty($res->json('warnings'));
    }

    public function test_categoria_inexistente_e_recusada_e_existente_e_aceita(): void
    {
        Category::create(['name' => 'Atendimento', 'slug' => 'atendimento']);
        $token = $this->token();

        $this->api($token)->postJson('/api/blog/posts', ['title' => 'X', 'content' => 'Y', 'category' => 'Inventada'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('category');

        $this->api($token)->postJson('/api/blog/posts', ['title' => 'X', 'content' => 'Y', 'category' => 'Atendimento'])
            ->assertCreated()
            ->assertJsonPath('data.category.slug', 'atendimento');
    }

    public function test_token_de_rascunho_nao_altera_post_publicado(): void
    {
        $post = Post::create(['title' => 'Pub', 'slug' => 'pub', 'content' => 'x', 'status' => Post::PUBLISHED, 'published_at' => now()]);

        $this->api($this->token())->patchJson('/api/blog/posts/'.$post->uuid, ['title' => 'Mudou'])->assertForbidden();
        $this->api($this->token())->deleteJson('/api/blog/posts/'.$post->uuid)->assertForbidden();

        $this->assertSame('Pub', $post->fresh()->title);
    }

    public function test_atualiza_rascunho_parcialmente(): void
    {
        $token = $this->token();
        $id = $this->api($token)->postJson('/api/blog/posts', ['title' => 'Antes', 'content' => 'Texto'])->json('data.id');

        $this->api($token)->patchJson('/api/blog/posts/'.$id, ['excerpt' => 'Resumo novo'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Antes')
            ->assertJsonPath('data.excerpt', 'Resumo novo');
    }

    public function test_upload_de_imagem(): void
    {
        $res = $this->api($this->token())->post('/api/blog/media', [
            'file' => UploadedFile::fake()->image('capa.png', 1200, 630),
        ]);

        $res->assertCreated()->assertJsonStructure(['path', 'url']);
    }

    public function test_url_de_imagem_interna_e_recusada(): void
    {
        $this->api($this->token())->postJson('/api/blog/media', ['url' => 'http://127.0.0.1/x.png'])
            ->assertStatus(422);
    }

    public function test_json_invalido_da_erro_claro(): void
    {
        $res = $this->call('POST', '/api/blog/posts', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->token(),
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], '{"title":"x');

        $res->assertStatus(400);
        $this->assertStringStartsWith('JSON inválido', $res->json('message'));
    }

    public function test_lista_categorias(): void
    {
        Category::create(['name' => 'Dicas', 'slug' => 'dicas']);

        $this->api($this->token())->getJson('/api/blog/categories')->assertOk()->assertJsonPath('data.0.slug', 'dicas');
    }
}
