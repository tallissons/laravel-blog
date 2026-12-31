<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Blog') · Painel do blog</title>
    <style>
        :root { --c: {{ config('blog.color', '#059669') }}; --ink: #18181b; --muted: #71717a; --line: #e4e4e7; }
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: var(--ink); background: #f4f4f5; font-size: 15px; }
        a { color: var(--c); }
        header { background: #fff; border-bottom: 1px solid var(--line); }
        header .in, main { max-width: 68rem; margin: 0 auto; padding: 0 1.25rem; }
        header .in { display: flex; align-items: center; gap: 1.5rem; height: 3.5rem; }
        header strong { margin-right: auto; }
        header a { text-decoration: none; color: var(--muted); }
        header a.on, header a:hover { color: var(--ink); }
        main { padding-top: 1.75rem; padding-bottom: 4rem; }
        h1 { font-size: 1.5rem; margin: 0; }
        .top { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; flex-wrap: wrap; }
        .box { background: #fff; border: 1px solid var(--line); border-radius: .75rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .75rem 1rem; border-bottom: 1px solid var(--line); vertical-align: middle; }
        th { font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); font-weight: 600; }
        tr:last-child td { border-bottom: 0; }
        td.t a { color: var(--ink); font-weight: 600; text-decoration: none; }
        .badge { display: inline-block; padding: .15rem .55rem; border-radius: 999px; font-size: .78rem; font-weight: 600; }
        .b-draft { background: #fef3c7; color: #92400e; }
        .b-scheduled { background: #dbeafe; color: #1e40af; }
        .b-published { background: #dcfce7; color: #166534; }
        .b-api { background: #f3e8ff; color: #6b21a8; }
        .btn { display: inline-flex; align-items: center; gap: .35rem; border: 1px solid var(--line); background: #fff; color: var(--ink); padding: .5rem .9rem; border-radius: .5rem; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; font-size: .9rem; }
        .btn.p { background: var(--c); border-color: var(--c); color: #fff; }
        .btn.d { color: #b91c1c; }
        .btn.sm { padding: .3rem .65rem; font-size: .82rem; }
        .row-actions { display: flex; gap: .4rem; justify-content: flex-end; }
        .row-actions form { margin: 0; }
        .filters { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; }
        .filters a { padding: .35rem .8rem; border-radius: 999px; text-decoration: none; color: var(--muted); border: 1px solid transparent; }
        .filters a.on { background: #fff; border-color: var(--line); color: var(--ink); font-weight: 600; }
        input[type=text], input[type=search], input[type=url], input[type=datetime-local], select, textarea { width: 100%; font: inherit; padding: .55rem .7rem; border: 1px solid #d4d4d8; border-radius: .5rem; background: #fff; }
        textarea { resize: vertical; }
        textarea.md { min-height: 28rem; font-family: ui-monospace, Consolas, monospace; font-size: .9rem; line-height: 1.55; }
        label { display: block; font-weight: 600; font-size: .88rem; margin: 0 0 .35rem; }
        .hint { color: var(--muted); font-size: .8rem; margin-top: .3rem; }
        .field { margin-bottom: 1.1rem; }
        .cols { display: grid; grid-template-columns: minmax(0, 1fr) 19rem; gap: 1.25rem; align-items: start; }
        @media (max-width: 900px) { .cols { grid-template-columns: 1fr; } }
        .pad { padding: 1.25rem; }
        .side h3 { font-size: .9rem; margin: 0 0 .9rem; }
        .flash { padding: .75rem 1rem; border-radius: .6rem; margin-bottom: 1rem; }
        .flash.ok { background: #dcfce7; color: #166534; }
        .flash.warn { background: #fef3c7; color: #92400e; }
        .flash.err { background: #fee2e2; color: #991b1b; }
        .flash ul { margin: .3rem 0 0; padding-left: 1.2rem; }
        .counter { font-weight: 400; color: var(--muted); font-size: .8rem; }
        .muted { color: var(--muted); }
        .pager { display: flex; gap: .5rem; justify-content: flex-end; padding: 1rem; }
    </style>
</head>
<body>
    <header>
        <div class="in">
            <strong>{{ config('blog.name') }} · {{ config('blog.site_name') }}</strong>
            <a href="{{ route('blog.admin.index') }}" class="{{ request()->routeIs('blog.admin.index', 'blog.admin.posts.*') ? 'on' : '' }}">Posts</a>
            <a href="{{ route('blog.admin.categories.index') }}" class="{{ request()->routeIs('blog.admin.categories.*') ? 'on' : '' }}">Categorias</a>
            <a href="{{ route('blog.index') }}" target="_blank">Ver blog ↗</a>
        </div>
    </header>
    <main>
        @if (session('blog_status'))
            <div class="flash ok">{{ session('blog_status') }}</div>
        @endif
        @if (session('blog_warnings'))
            <div class="flash warn">
                <strong>Atenção:</strong>
                <ul>@foreach (session('blog_warnings') as $w)<li>{{ $w }}</li>@endforeach</ul>
            </div>
        @endif
        @if ($errors->any())
            <div class="flash err">
                <strong>Corrija os campos:</strong>
                <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
