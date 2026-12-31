@extends('blog::layouts.public', [
    'seoTitle' => $seoTitle,
    'seoDescription' => $intro ?: config('blog.description'),
    'canonical' => $posts->currentPage() > 1 ? $canonical.'?page='.$posts->currentPage() : $canonical,
])

@section('content')
    <div class="wrap">
        <h1>{{ $heading }}</h1>
        @if ($intro)
            <p class="intro">{{ $intro }}</p>
        @endif

        @if ($posts->isEmpty())
            <p class="empty">Nenhum artigo publicado ainda.</p>
        @else
            <div class="grid">
                @foreach ($posts as $item)
                    <article class="card">
                        @if ($item->coverUrl())
                            <a href="{{ $item->url() }}"><img src="{{ $item->coverUrl() }}" alt="{{ $item->cover_alt ?: $item->title }}" loading="lazy"></a>
                        @endif
                        <div class="body">
                            @if ($item->category)
                                <a class="pill" href="{{ route('blog.category', $item->category) }}">{{ $item->category->name }}</a>
                            @endif
                            <h2><a href="{{ $item->url() }}">{{ $item->title }}</a></h2>
                            <p>{{ $item->summary() }}</p>
                            <span class="meta">{{ $item->published_at->translatedFormat('d \d\e F \d\e Y') }} · {{ $item->readingMinutes() }} min de leitura</span>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($posts->hasPages())
                <nav class="pager" aria-label="Paginação">
                    @if ($posts->previousPageUrl())
                        <a href="{{ $posts->previousPageUrl() }}" rel="prev">← Mais recentes</a>
                    @else
                        <span>← Mais recentes</span>
                    @endif
                    @if ($posts->nextPageUrl())
                        <a href="{{ $posts->nextPageUrl() }}" rel="next">Mais antigos →</a>
                    @else
                        <span>Mais antigos →</span>
                    @endif
                </nav>
            @endif
        @endif
    </div>
@endsection
