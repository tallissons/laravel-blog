{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ route('blog.index') }}</loc>
        @if ($posts->isNotEmpty())
            <lastmod>{{ $posts->max('updated_at')->toAtomString() }}</lastmod>
        @endif
    </url>
    @foreach ($categories as $category)
        <url>
            <loc>{{ route('blog.category', $category) }}</loc>
        </url>
    @endforeach
    @foreach ($posts as $post)
        @continue($post->canonical_url) {{-- post com canonical externo não entra no sitemap --}}
        <url>
            <loc>{{ $post->url() }}</loc>
            <lastmod>{{ $post->updated_at->toAtomString() }}</lastmod>
        </url>
    @endforeach
</urlset>
