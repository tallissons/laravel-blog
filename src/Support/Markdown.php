<?php

namespace Geremp\Blog\Support;

use Illuminate\Support\Str;

class Markdown
{
    /**
     * Markdown (com tabelas, listas de tarefa etc.) para HTML. HTML cru no texto
     * é removido e links javascript: são bloqueados: o conteúdo pode vir de IA.
     */
    public static function toHtml(?string $markdown): string
    {
        return (string) Str::markdown((string) $markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
