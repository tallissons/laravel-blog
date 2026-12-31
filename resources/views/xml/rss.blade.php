{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ config('blog.name') }} | {{ config('blog.site_name') }}</title>
        <link>{{ route('blog.index') }}</link>
        <description>{{ config('blog.description') ?: config('blog.name') }}</description>
        <language>pt-BR</language>
        <atom:link href="{{ route('blog.feed') }}" rel="self" type="application/rss+xml" />
        @foreach ($posts as $post)
            <item>
                <title>{{ $post->title }}</title>
                <link>{{ $post->url() }}</link>
                <guid isPermaLink="false">{{ $post->uuid }}</guid>
                <pubDate>{{ $post->published_at->toRssString() }}</pubDate>
                <description>{{ $post->summary() }}</description>
                @if ($post->category)
                    <category>{{ $post->category->name }}</category>
                @endif
            </item>
        @endforeach
    </channel>
</rss>
