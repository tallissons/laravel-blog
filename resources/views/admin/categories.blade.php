@extends('blog::layouts.admin')

@section('title', 'Categorias')

@section('content')
    <div class="top"><h1>Categorias</h1></div>

    <div class="cols">
        <div class="box">
            @if ($categories->isEmpty())
                <p class="pad muted">Nenhuma categoria ainda.</p>
            @else
                <table>
                    <thead><tr><th>Nome</th><th>Endereço</th><th>Posts</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td class="t">{{ $category->name }}</td>
                                <td class="muted">/{{ trim(config('blog.routes.prefix'), '/') }}/categoria/{{ $category->slug }}</td>
                                <td class="muted">{{ $category->posts_count }}</td>
                                <td>
                                    <form method="post" action="{{ route('blog.admin.categories.destroy', ['category' => $category->id]) }}" onsubmit="return confirm('Excluir a categoria? Os posts dela ficam sem categoria.')">
                                        @csrf @method('delete')
                                        <button class="btn sm d">Excluir</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <form method="post" action="{{ route('blog.admin.categories.store') }}" class="box pad side">
            @csrf
            <h3>Nova categoria</h3>
            <div class="field">
                <label for="name">Nome</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="field">
                <label for="description">Descrição</label>
                <textarea id="description" name="description" rows="3">{{ old('description') }}</textarea>
                <div class="hint">Aparece no topo da página da categoria e no Google.</div>
            </div>
            <button class="btn p">Criar</button>
        </form>
    </div>
@endsection
