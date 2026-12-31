@extends('blog::layouts.admin')

@section('title', 'Posts')

@section('content')
    <div class="top">
        <h1>Posts</h1>
        <a class="btn p" href="{{ route('blog.admin.posts.create') }}">+ Novo post</a>
    </div>

    <div class="top">
        <nav class="filters">
            <a href="{{ route('blog.admin.index') }}" class="{{ ! $filter ? 'on' : '' }}">Todos</a>
            <a href="{{ route('blog.admin.index', ['estado' => 'draft']) }}" class="{{ $filter === 'draft' ? 'on' : '' }}">Rascunhos ({{ $drafts }})</a>
            <a href="{{ route('blog.admin.index', ['estado' => 'scheduled']) }}" class="{{ $filter === 'scheduled' ? 'on' : '' }}">Agendados</a>
            <a href="{{ route('blog.admin.index', ['estado' => 'published']) }}" class="{{ $filter === 'published' ? 'on' : '' }}">Publicados</a>
        </nav>
        <form method="get" style="min-width: 16rem">
            @if ($filter)<input type="hidden" name="estado" value="{{ $filter }}">@endif
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar pelo título">
        </form>
    </div>

    <div class="box">
        @if ($posts->isEmpty())
            <p class="pad muted">Nenhum post por aqui.</p>
        @else
            <table>
                <thead>
                    <tr><th>Título</th><th>Situação</th><th>Categoria</th><th>Atualizado</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($posts as $post)
                        <tr>
                            <td class="t">
                                <a href="{{ route('blog.admin.posts.edit', ['post' => $post->id]) }}">{{ $post->title }}</a>
                                @if ($post->source === 'api')
                                    <span class="badge b-api" title="Criado pela API">IA/API</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge b-{{ $post->state() }}">{{ $post->stateLabel() }}</span>
                                @if ($post->state() === 'scheduled')
                                    <div class="hint">{{ $post->published_at->format('d/m/Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="muted">{{ $post->category?->name ?? '—' }}</td>
                            <td class="muted">{{ $post->updated_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="row-actions">
                                    @if ($post->state() === 'published')
                                        <a class="btn sm" href="{{ $post->url() }}" target="_blank">Ver</a>
                                    @else
                                        <a class="btn sm" href="{{ route('blog.admin.posts.preview', ['post' => $post->id]) }}" target="_blank">Prévia</a>
                                    @endif
                                    @if ($post->state() === 'draft')
                                        <form method="post" action="{{ route('blog.admin.posts.publish', ['post' => $post->id]) }}" onsubmit="return confirm('Publicar agora?')">
                                            @csrf
                                            <button class="btn sm p">Publicar</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($posts->hasPages())
                <div class="pager">
                    @if ($posts->previousPageUrl())<a class="btn sm" href="{{ $posts->previousPageUrl() }}">← Anterior</a>@endif
                    @if ($posts->nextPageUrl())<a class="btn sm" href="{{ $posts->nextPageUrl() }}">Próxima →</a>@endif
                </div>
            @endif
        @endif
    </div>
@endsection
