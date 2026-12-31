# geremp/laravel-blog

Blog pronto para qualquer app Laravel (11, 12 ou 13, PHP 8.2+):

- **Público**: `/blog`, `/blog/{slug}`, `/blog/categoria/{slug}`, `/blog/tag/{slug}`, `/blog/feed` (RSS), `/blog/sitemap.xml`.
- **SEO embutido**: title e description por post, canonical, Open Graph, `BlogPosting` e `BreadcrumbList` em JSON-LD, sitemap, RSS, `noindex` em tags e prévias.
- **Painel** em `/admin/blog`: lista com filtros (rascunho, agendado, publicado), editor em Markdown, prévia, publicar com um clique, categorias. Usa o login do app.
- **API** em `/api/blog` com token próprio, para automação (IA, n8n, scripts). Por padrão só cria **rascunhos**.

## Instalação

No `composer.json` do app, aponte para o repositório git do pacote:

```json
"repositories": [
    { "type": "vcs", "url": "git@github.com:SUA-CONTA/laravel-blog.git" }
]
```

Depois:

```bash
composer require "geremp/laravel-blog:^1.0"
php artisan blog:install      # publica config/blog.php, roda migrations e (com disco public) storage:link
```

Repositório privado: a máquina que roda o `composer install` (seu PC, o servidor, o build do Docker)
precisa de acesso a ele, por chave SSH com permissão de leitura ou por token HTTPS:

```bash
composer config --global github-oauth.github.com SEU_TOKEN      # GitHub
composer config --global gitlab-token.gitlab.com SEU_TOKEN      # GitLab
```

No Docker, prefira passar o token pela variável `COMPOSER_AUTH` no build em vez de gravar `auth.json` na imagem.

### Lançar uma versão nova

O Composer lê as versões pelas tags do git:

```bash
git tag v1.1.0 && git push origin main --tags
```

Nos apps: `composer update geremp/laravel-blog`. Use `v1.x.y` para mudanças compatíveis e `v2.0.0` quando algo quebrar
compatibilidade (o `^1.0` dos apps não pula para a 2 sozinho).

## Configuração por app (.env)

```dotenv
BLOG_NAME="Blog"
BLOG_SITE_NAME="GerTalk"
BLOG_DESCRIPTION="Dicas de atendimento pelo WhatsApp para empresas."
BLOG_COLOR="#059669"
BLOG_LOGO_URL="https://talk.geremp.com.br/logo.png"
BLOG_HOME_URL="/"
BLOG_DEFAULT_IMAGE="https://talk.geremp.com.br/og-image.jpg"
BLOG_AUTHOR="Equipe GerTalk"

BLOG_CTA_TITLE="Atenda pelo WhatsApp em equipe"
BLOG_CTA_TEXT="Vários atendentes no mesmo número, com agente de IA."
BLOG_CTA_BUTTON="Testar grátis"
BLOG_CTA_URL="https://talk.geremp.com.br/register"

BLOG_NOTIFY_MAIL="voce@exemplo.com"      # aviso de rascunho criado pela API
BLOG_NOTIFY_WEBHOOK=                      # ou uma URL que recebe POST JSON
```

Outras opções (prefixos de rota, middleware, disco das imagens, limite da API) em `config/blog.php`.

**Quem entra no painel**: por padrão, usuários com `is_admin` verdadeiro. Para mudar, no `AppServiceProvider` do app:

```php
Gate::define('blog.manage', fn ($user) => $user->hasRole('marketing'));
```

**Visual**: as telas são do pacote (CSS próprio, sem depender do Vite do app). Para personalizar:
`php artisan vendor:publish --tag=blog-views` e edite `resources/views/vendor/blog`.

**Sitemap**: inclua `/blog/sitemap.xml` no `robots.txt` (`Sitemap: https://seu-app/blog/sitemap.xml`) ou no índice de sitemaps do app, e envie no Google Search Console.

## API

```bash
php artisan blog:token "agente-ia"              # só rascunhos (recomendado)
php artisan blog:token "agente-ia" --publicar   # pode publicar e agendar
php artisan blog:token --listar
php artisan blog:token --revogar=3
```

Todas as chamadas com `Authorization: Bearer <token>` e `Accept: application/json`. Limite padrão de 60 por minuto por token.

| Método | Rota | O que faz |
|---|---|---|
| GET | `/api/blog/posts?state=draft\|scheduled\|published&q=` | Lista posts |
| POST | `/api/blog/posts` | Cria post (rascunho por padrão) |
| GET | `/api/blog/posts/{id}` | Mostra um post (com o conteúdo) |
| PATCH | `/api/blog/posts/{id}` | Altera só os campos enviados |
| DELETE | `/api/blog/posts/{id}` | Exclui |
| POST | `/api/blog/media` | Envia imagem (`file`, multipart) ou baixa de `url` |
| GET | `/api/blog/categories` | Categorias existentes |
| GET | `/api/blog/tags` | Tags existentes (mais usadas primeiro) |

`{id}` é o `id` (uuid) devolvido pela API.

### Criar um post

```bash
curl -X POST https://talk.geremp.com.br/api/blog/posts \
  -H "Authorization: Bearer blog_xxx" -H "Accept: application/json" \
  -H "Content-Type: application/json" -H "Idempotency-Key: pauta-2027-01-05" \
  -d '{
    "title": "Como organizar o atendimento pelo WhatsApp da empresa",
    "content": "## Por que organizar\n\nTexto em **Markdown**...",
    "excerpt": "Passo a passo para dividir o atendimento entre a equipe.",
    "category": "Atendimento",
    "tags": ["whatsapp", "atendimento"],
    "meta_title": "Atendimento pelo WhatsApp: como organizar",
    "meta_description": "Veja como dividir o atendimento do WhatsApp entre vários atendentes sem perder clientes.",
    "cover_url": "https://exemplo.com/imagem.jpg",
    "cover_alt": "Equipe atendendo clientes no celular"
  }'
```

Campos: `title`*, `content`* (Markdown), `slug`, `excerpt`, `category` (nome ou slug de uma categoria existente), `tags` (lista), `status` (`draft` | `published` | `scheduled`), `published_at` (ISO 8601; obrigatório e no futuro para `scheduled`), `meta_title`, `meta_description`, `canonical_url`, `author_name`, `cover_image` (o `path` devolvido por `/media`) ou `cover_url` (a API baixa a imagem), `cover_alt`.

A resposta traz `data` (o post, com `url` e `review_url`) e `warnings`: avisos que não impedem a gravação, como slug repetido, título parecido com outro post ou título de SEO longo demais.

Comportamento:

- **Idempotency-Key**: repetir a chamada com a mesma chave devolve o post já criado (200) em vez de duplicar.
- **Categoria inexistente** dá erro 422 com a lista das existentes (para a IA não inventar categorias). Para permitir criar, use `BLOG_API_CREATE_CATEGORIES=true`. Tags novas são criadas sempre.
- **Token sem `--publicar`** recebe 403 ao tentar publicar ou agendar, e não altera nem exclui post já publicado.
- HTML cru no Markdown é removido e links `javascript:` são bloqueados.
- `cover_url` e `/media` com `url` recusam endereços internos (localhost, rede privada) e arquivos que não sejam imagem (até 5 MB).

## Testes

```bash
composer install
vendor/bin/phpunit
```
