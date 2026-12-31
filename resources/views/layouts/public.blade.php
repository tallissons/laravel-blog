<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription ?? config('blog.description') }}">
    <link rel="canonical" href="{{ $canonical }}">
    @if (! empty($noindex))
        <meta name="robots" content="noindex, follow">
    @endif
    <link rel="alternate" type="application/rss+xml" title="{{ config('blog.name') }}" href="{{ route('blog.feed') }}">

    <meta property="og:site_name" content="{{ config('blog.site_name') }}">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription ?? config('blog.description') }}">
    <meta property="og:url" content="{{ $canonical }}">
    @if ($ogImage = ($ogImage ?? config('blog.default_image')))
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    @stack('blog-head')

    <link rel="icon" href="/favicon.ico" sizes="any">
    <style>
        :root { --blog-color: {{ config('blog.color', '#059669') }}; --ink: #18181b; --muted: #52525b; --line: #e4e4e7; --bg: #fafafa; }
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: var(--ink); background: var(--bg); line-height: 1.6; }
        a { color: var(--blog-color); }
        img { max-width: 100%; height: auto; }
        .wrap { max-width: 72rem; margin: 0 auto; padding: 0 1.25rem; }
        .narrow { max-width: 46rem; }
        header.site { background: #fff; border-bottom: 1px solid var(--line); }
        header.site .wrap { display: flex; align-items: center; justify-content: space-between; height: 4rem; gap: 1rem; }
        .brand { display: flex; align-items: center; gap: .6rem; font-weight: 700; color: var(--ink); text-decoration: none; }
        .brand img { height: 2rem; width: auto; }
        .brand .dot { width: 2rem; height: 2rem; border-radius: .5rem; background: var(--blog-color); }
        nav.site a { color: var(--muted); text-decoration: none; font-size: .95rem; margin-left: 1.25rem; }
        nav.site a:hover { color: var(--ink); }
        main { padding: 2.5rem 0 4rem; }
        h1 { font-size: clamp(1.8rem, 4vw, 2.6rem); line-height: 1.2; margin: 0 0 .75rem; letter-spacing: -.02em; }
        .intro { color: var(--muted); font-size: 1.1rem; margin: 0 0 2rem; }
        .grid { display: grid; gap: 1.5rem; grid-template-columns: repeat(auto-fill, minmax(18rem, 1fr)); }
        .card { background: #fff; border: 1px solid var(--line); border-radius: .9rem; overflow: hidden; display: flex; flex-direction: column; }
        .card img { aspect-ratio: 16/9; object-fit: cover; width: 100%; display: block; }
        .card .body { padding: 1.1rem 1.25rem 1.4rem; display: flex; flex-direction: column; gap: .4rem; }
        .card h2 { font-size: 1.15rem; line-height: 1.35; margin: 0; }
        .card h2 a { color: var(--ink); text-decoration: none; }
        .card h2 a:hover { color: var(--blog-color); }
        .card p { margin: 0; color: var(--muted); font-size: .95rem; }
        .meta { color: var(--muted); font-size: .85rem; }
        .meta a { text-decoration: none; }
        .pill { display: inline-block; font-size: .8rem; font-weight: 600; color: var(--blog-color); text-decoration: none; }
        .empty { color: var(--muted); padding: 3rem 0; text-align: center; }
        .pager { display: flex; justify-content: space-between; margin-top: 2.5rem; }
        .pager a, .pager span { padding: .55rem 1rem; border: 1px solid var(--line); border-radius: .5rem; background: #fff; text-decoration: none; color: var(--ink); }
        .pager span { color: #a1a1aa; }
        .cover { border-radius: .9rem; margin: 1.5rem 0 2rem; width: 100%; }
        .prose { font-size: 1.08rem; }
        .prose h2 { font-size: 1.55rem; margin: 2.2rem 0 .8rem; line-height: 1.3; }
        .prose h3 { font-size: 1.25rem; margin: 1.8rem 0 .6rem; }
        .prose p, .prose ul, .prose ol { margin: 0 0 1.15rem; }
        .prose li { margin: .3rem 0; }
        .prose blockquote { margin: 1.5rem 0; padding: .5rem 1.25rem; border-left: 4px solid var(--blog-color); color: var(--muted); background: #fff; }
        .prose code { background: #f4f4f5; padding: .1rem .35rem; border-radius: .3rem; font-size: .92em; }
        .prose pre { background: #18181b; color: #f4f4f5; padding: 1rem 1.25rem; border-radius: .6rem; overflow-x: auto; }
        .prose pre code { background: none; padding: 0; }
        .prose table { width: 100%; border-collapse: collapse; margin: 0 0 1.25rem; font-size: .95rem; display: block; overflow-x: auto; }
        .prose th, .prose td { border: 1px solid var(--line); padding: .5rem .75rem; text-align: left; }
        .prose img { border-radius: .6rem; }
        .tags { display: flex; flex-wrap: wrap; gap: .5rem; margin: 2rem 0; }
        .tags a { font-size: .85rem; padding: .25rem .7rem; border-radius: 999px; background: #fff; border: 1px solid var(--line); color: var(--muted); text-decoration: none; }
        .cta { margin: 2.5rem 0; padding: 1.75rem; border-radius: .9rem; background: var(--blog-color); color: #fff; }
        .cta h2 { margin: 0 0 .4rem; font-size: 1.35rem; }
        .cta p { margin: 0 0 1.1rem; opacity: .92; }
        .cta a { display: inline-block; background: #fff; color: var(--blog-color); font-weight: 700; padding: .65rem 1.3rem; border-radius: .55rem; text-decoration: none; }
        .related h2 { font-size: 1.3rem; margin: 3rem 0 1rem; }
        .preview-bar { background: #fef3c7; color: #92400e; text-align: center; padding: .6rem; font-size: .9rem; }
        .crumbs { font-size: .85rem; color: var(--muted); margin-bottom: 1rem; }
        .crumbs a { color: var(--muted); }
        footer.site { border-top: 1px solid var(--line); padding: 2rem 0; color: var(--muted); font-size: .9rem; }
    </style>
</head>
<body>
    @if (! empty($preview))
        <div class="preview-bar">Prévia: {{ isset($post) ? $post->stateLabel() : '' }}. Só quem tem acesso ao painel vê esta página.</div>
    @endif

    <header class="site">
        <div class="wrap">
            <a class="brand" href="{{ config('blog.home_url', '/') }}">
                @if (config('blog.logo_url'))
                    <img src="{{ config('blog.logo_url') }}" alt="{{ config('blog.site_name') }}">
                @else
                    <span class="dot"></span>
                @endif
                <span>{{ config('blog.site_name') }}</span>
            </a>
            <nav class="site">
                <a href="{{ route('blog.index') }}">{{ config('blog.name') }}</a>
                <a href="{{ config('blog.home_url', '/') }}">Início</a>
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="site">
        <div class="wrap">
            © {{ date('Y') }} {{ config('blog.site_name') }} · <a href="{{ route('blog.feed') }}">RSS</a>
        </div>
    </footer>
</body>
</html>
