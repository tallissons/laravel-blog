@extends('blog::layouts.admin')

@section('title', $post->exists ? 'Editar post' : 'Novo post')

@php
    $state = old('status', $post->exists ? $post->state() : 'draft');
    $publishedAt = old('published_at', $post->published_at?->format('Y-m-d\TH:i'));
    $tags = old('tags', $post->relationLoaded('tags') ? $post->tags->pluck('name')->implode(', ') : '');
@endphp

@section('content')
    <div class="top">
        <h1>{{ $post->exists ? 'Editar post' : 'Novo post' }}</h1>
        <div class="row-actions">
            @if ($post->exists)
                @if ($post->state() === 'published')
                    <a class="btn" href="{{ $post->url() }}" target="_blank">Ver publicado ↗</a>
                @else
                    <a class="btn" href="{{ route('blog.admin.posts.preview', ['post' => $post->id]) }}" target="_blank">Prévia ↗</a>
                @endif
            @endif
            <a class="btn" href="{{ route('blog.admin.index') }}">Voltar</a>
        </div>
    </div>

    @if ($post->exists && $post->source === 'api' && $post->state() === 'draft')
        <div class="flash warn">Este rascunho foi criado pela API{{ $post->apiToken ? ' (token "'.$post->apiToken->name.'")' : '' }}. Revise o texto, os dados e os links antes de publicar.</div>
    @endif

    <form method="post" enctype="multipart/form-data"
          action="{{ $post->exists ? route('blog.admin.posts.update', ['post' => $post->id]) : route('blog.admin.posts.store') }}">
        @csrf
        @if ($post->exists) @method('put') @endif

        <div class="cols">
            <div class="box pad">
                <div class="field">
                    <label for="title">Título</label>
                    <input type="text" id="title" name="title" value="{{ old('title', $post->title) }}" required maxlength="255">
                </div>
                <div class="field">
                    <label for="slug">Endereço (slug)</label>
                    <input type="text" id="slug" name="slug" value="{{ old('slug', $post->slug) }}" placeholder="gerado a partir do título">
                    <div class="hint">{{ url(config('blog.routes.prefix')) }}/<strong>{{ $post->slug ?: '…' }}</strong>. Mudar o endereço de um post publicado quebra links já compartilhados.</div>
                </div>
                <div class="field">
                    <label for="excerpt">Resumo</label>
                    <textarea id="excerpt" name="excerpt" rows="2" maxlength="500">{{ old('excerpt', $post->excerpt) }}</textarea>
                    <div class="hint">Aparece na lista de posts. Vazio = começo do texto.</div>
                </div>
                <div class="field">
                    <label for="content">Conteúdo (Markdown)</label>
                    <textarea id="content" name="content" class="md" required>{{ old('content', $post->content) }}</textarea>
                    <div class="hint">## Subtítulo · **negrito** · [link](https://...) · - lista · ![imagem](url) · tabelas com | coluna |</div>
                </div>
            </div>

            <div>
                <div class="box pad side field">
                    <h3>Publicação</h3>
                    <div class="field">
                        <label for="status">Situação</label>
                        <select id="status" name="status">
                            <option value="draft" @selected($state === 'draft')>Rascunho</option>
                            <option value="published" @selected($state === 'published')>Publicado</option>
                            <option value="scheduled" @selected($state === 'scheduled')>Agendado</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="published_at">Data de publicação</label>
                        <input type="datetime-local" id="published_at" name="published_at" value="{{ $publishedAt }}">
                        <div class="hint">Vazio ao publicar = agora. Para agendar, uma data futura.</div>
                    </div>
                    <div class="field">
                        <label for="author_name">Autor</label>
                        <input type="text" id="author_name" name="author_name" value="{{ old('author_name', $post->author_name) }}" placeholder="{{ config('blog.default_author') ?: config('blog.site_name') }}">
                    </div>
                    <button class="btn p" style="width:100%; justify-content:center">Salvar</button>
                </div>

                <div class="box pad side field">
                    <h3>Organização</h3>
                    <div class="field">
                        <label for="category_id">Categoria</label>
                        <select id="category_id" name="category_id">
                            <option value="">Sem categoria</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $post->category_id) == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <div class="hint"><a href="{{ route('blog.admin.categories.index') }}">Gerenciar categorias</a></div>
                    </div>
                    <div class="field">
                        <label for="tags">Tags</label>
                        <input type="text" id="tags" name="tags" value="{{ $tags }}" placeholder="separadas por vírgula">
                    </div>
                </div>

                <div class="box pad side field">
                    <h3>Imagem de capa</h3>
                    @if ($post->coverUrl())
                        <img src="{{ $post->coverUrl() }}" alt="" style="width:100%; border-radius:.5rem; margin-bottom:.5rem">
                        <label style="font-weight:400"><input type="checkbox" name="remove_cover" value="1"> Remover capa</label>
                    @endif
                    <div class="field">
                        <input type="file" name="cover_file" accept="image/*">
                    </div>
                    <div class="field">
                        <label for="cover_alt">Texto alternativo</label>
                        <input type="text" id="cover_alt" name="cover_alt" value="{{ old('cover_alt', $post->cover_alt) }}" placeholder="descreva a imagem">
                    </div>
                </div>

                <div class="box pad side field">
                    <h3>SEO</h3>
                    <div class="field">
                        <label for="meta_title">Título no Google <span class="counter" data-count="meta_title" data-max="60"></span></label>
                        <input type="text" id="meta_title" name="meta_title" value="{{ old('meta_title', $post->meta_title) }}" placeholder="vazio = título do post">
                    </div>
                    <div class="field">
                        <label for="meta_description">Descrição no Google <span class="counter" data-count="meta_description" data-max="160"></span></label>
                        <textarea id="meta_description" name="meta_description" rows="3" maxlength="320" placeholder="vazio = resumo">{{ old('meta_description', $post->meta_description) }}</textarea>
                    </div>
                    <div class="field">
                        <label for="canonical_url">URL canônica</label>
                        <input type="url" id="canonical_url" name="canonical_url" value="{{ old('canonical_url', $post->canonical_url) }}" placeholder="só se o texto saiu antes em outro site">
                    </div>
                </div>
            </div>
        </div>
    </form>

    @if ($post->exists)
        <form method="post" action="{{ route('blog.admin.posts.destroy', ['post' => $post->id]) }}" onsubmit="return confirm('Excluir este post? Não dá para desfazer.')" style="margin-top:1rem">
            @csrf @method('delete')
            <button class="btn d">Excluir post</button>
        </form>
    @endif

    <script>
        document.querySelectorAll('[data-count]').forEach(function (el) {
            var input = document.getElementById(el.dataset.count), max = +el.dataset.max;
            function up() { var n = input.value.length; el.textContent = n + '/' + max; el.style.color = n > max ? '#b91c1c' : ''; }
            input.addEventListener('input', up); up();
        });
    </script>
@endsection
