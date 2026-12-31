@php
    $ld = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => \Illuminate\Support\Str::limit($post->title, 110, ''),
        'description' => $post->seoDescription(),
        'image' => $post->coverUrl() ?: config('blog.default_image'),
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => $post->updated_at?->toIso8601String(),
        'mainEntityOfPage' => $post->canonical(),
        'inLanguage' => 'pt-BR',
        'author' => $post->author()
            ? ['@type' => 'Person', 'name' => $post->author()]
            : ['@type' => 'Organization', 'name' => config('blog.site_name')],
        'publisher' => array_filter([
            '@type' => 'Organization',
            'name' => config('blog.site_name'),
            'logo' => config('blog.logo_url') ? ['@type' => 'ImageObject', 'url' => config('blog.logo_url')] : null,
        ]),
        'keywords' => $post->tags->pluck('name')->implode(', ') ?: null,
        'articleSection' => $post->category?->name,
    ]);

    $crumbs = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_values(array_filter([
        ['@type' => 'ListItem', 'position' => 1, 'name' => config('blog.name'), 'item' => route('blog.index')],
        $post->category ? ['@type' => 'ListItem', 'position' => 2, 'name' => $post->category->name, 'item' => route('blog.category', $post->category)] : null,
        ['@type' => 'ListItem', 'position' => $post->category ? 3 : 2, 'name' => $post->title],
    ]))];

    $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
@endphp

@extends('blog::layouts.public', [
    'seoTitle' => $post->seoTitle(),
    'seoDescription' => $post->seoDescription(),
    'canonical' => $post->canonical(),
    'ogType' => 'article',
    'ogImage' => $post->coverUrl(),
    'noindex' => $preview,
])

@push('blog-head')
    @if ($post->published_at)
        <meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">
    @endif
    <meta property="article:modified_time" content="{{ $post->updated_at?->toIso8601String() }}">
    @if ($post->category)
        <meta property="article:section" content="{{ $post->category->name }}">
    @endif
    @foreach ($post->tags as $tag)
        <meta property="article:tag" content="{{ $tag->name }}">
    @endforeach
    <script type="application/ld+json">{!! json_encode($ld, $jsonFlags) !!}</script>
    <script type="application/ld+json">{!! json_encode($crumbs, $jsonFlags) !!}</script>
@endpush

@section('content')
    <article class="wrap narrow">
        <div class="crumbs">
            <a href="{{ route('blog.index') }}">{{ config('blog.name') }}</a>
            @if ($post->category)
                › <a href="{{ route('blog.category', $post->category) }}">{{ $post->category->name }}</a>
            @endif
        </div>

        <h1>{{ $post->title }}</h1>
        <div class="meta">
            @if ($post->author())
                {{ $post->author() }} ·
            @endif
            @if ($post->published_at)
                <time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->translatedFormat('d \d\e F \d\e Y') }}</time> ·
            @endif
            {{ $post->readingMinutes() }} min de leitura
        </div>

        @if ($post->coverUrl())
            <img class="cover" src="{{ $post->coverUrl() }}" alt="{{ $post->cover_alt ?: $post->title }}">
        @endif

        <div class="prose">
            {!! $post->html() !!}
        </div>

        @if ($post->tags->isNotEmpty())
            <div class="tags">
                @foreach ($post->tags as $tag)
                    <a href="{{ route('blog.tag', $tag) }}">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif

        @if (config('blog.cta.url'))
            <aside class="cta">
                @if (config('blog.cta.title'))
                    <h2>{{ config('blog.cta.title') }}</h2>
                @endif
                @if (config('blog.cta.text'))
                    <p>{{ config('blog.cta.text') }}</p>
                @endif
                <a href="{{ config('blog.cta.url') }}">{{ config('blog.cta.button', 'Conhecer') }}</a>
            </aside>
        @endif

        @if ($related->isNotEmpty())
            <section class="related">
                <h2>Leia também</h2>
                <div class="grid">
                    @foreach ($related as $item)
                        <article class="card">
                            <div class="body">
                                <h2><a href="{{ $item->url() }}">{{ $item->title }}</a></h2>
                                <p>{{ $item->summary() }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </article>
@endsection
