<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identidade do blog
    |--------------------------------------------------------------------------
    | Nome, cor, logo e chamada para o app. Cada app tem os seus.
    */
    'name' => env('BLOG_NAME', 'Blog'),
    'site_name' => env('BLOG_SITE_NAME', env('APP_NAME', 'Laravel')),
    'description' => env('BLOG_DESCRIPTION', ''),
    'color' => env('BLOG_COLOR', '#059669'),
    'logo_url' => env('BLOG_LOGO_URL'),
    'home_url' => env('BLOG_HOME_URL', '/'),
    'default_author' => env('BLOG_AUTHOR'),
    'default_image' => env('BLOG_DEFAULT_IMAGE'), // URL da imagem usada quando o post não tem capa (Open Graph)

    // Bloco de chamada no fim de cada post. Deixe 'url' vazio para esconder.
    'cta' => [
        'title' => env('BLOG_CTA_TITLE'),
        'text' => env('BLOG_CTA_TEXT'),
        'button' => env('BLOG_CTA_BUTTON', 'Conhecer'),
        'url' => env('BLOG_CTA_URL'),
    ],

    'per_page' => 12,

    /*
    |--------------------------------------------------------------------------
    | Rotas públicas
    |--------------------------------------------------------------------------
    */
    'routes' => [
        'prefix' => env('BLOG_PREFIX', 'blog'),
        'middleware' => ['web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Painel de revisão
    |--------------------------------------------------------------------------
    | Usa o login do app. Quem pode entrar é decidido pelo Gate "blog.manage":
    | por padrão, usuários com is_admin verdadeiro. Para mudar, defina o Gate
    | no AppServiceProvider do app: Gate::define('blog.manage', fn ($user) => ...).
    */
    'admin' => [
        'enabled' => true,
        'prefix' => env('BLOG_ADMIN_PREFIX', 'admin/blog'),
        'middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | API de automação
    |--------------------------------------------------------------------------
    | Tokens criados com: php artisan blog:token "nome" [--publicar]
    | Sem --publicar, o token só cria e edita rascunhos.
    */
    'api' => [
        'enabled' => true,
        'prefix' => env('BLOG_API_PREFIX', 'api/blog'),
        'middleware' => ['api'],
        'rate_limit' => (int) env('BLOG_API_RATE_LIMIT', 60), // requisições por minuto, por token
        'create_categories' => (bool) env('BLOG_API_CREATE_CATEGORIES', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Imagens
    |--------------------------------------------------------------------------
    */
    'media' => [
        'disk' => env('BLOG_DISK', 'public'),
        'directory' => 'blog',
        'max_kb' => 5120,
    ],

    /*
    |--------------------------------------------------------------------------
    | Aviso de rascunho criado pela API
    |--------------------------------------------------------------------------
    | E-mail(s) separados por vírgula e/ou URL que recebe um POST JSON.
    */
    'notify' => [
        'mail' => env('BLOG_NOTIFY_MAIL'),
        'webhook' => env('BLOG_NOTIFY_WEBHOOK'),
    ],

    'table_prefix' => 'blog_',
];
