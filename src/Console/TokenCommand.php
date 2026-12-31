<?php

namespace Geremp\Blog\Console;

use Geremp\Blog\Models\ApiToken;
use Illuminate\Console\Command;

class TokenCommand extends Command
{
    protected $signature = 'blog:token
        {name? : Nome do token (ex.: agente-ia)}
        {--publicar : Permite publicar direto, sem passar por rascunho}
        {--listar : Lista os tokens}
        {--revogar= : Revoga o token com este id}';

    protected $description = 'Cria, lista ou revoga tokens da API do blog';

    public function handle(): int
    {
        if ($this->option('listar')) {
            $this->table(['id', 'nome', 'publica direto', 'último uso', 'situação'], ApiToken::orderBy('id')->get()->map(fn ($t) => [
                $t->id, $t->name, $t->can_publish ? 'sim' : 'não',
                $t->last_used_at?->format('d/m/Y H:i') ?? '-', $t->revoked_at ? 'revogado' : 'ativo',
            ]));

            return self::SUCCESS;
        }

        if ($id = $this->option('revogar')) {
            $token = ApiToken::find($id);

            if (! $token) {
                $this->error("Token {$id} não encontrado.");

                return self::FAILURE;
            }

            $token->update(['revoked_at' => now()]);
            $this->info("Token \"{$token->name}\" revogado.");

            return self::SUCCESS;
        }

        $name = $this->argument('name') ?: $this->ask('Nome do token', 'automacao');
        [$token, $plain] = ApiToken::issue($name, (bool) $this->option('publicar'));

        $this->info("Token \"{$token->name}\" criado (id {$token->id}).");
        $this->line($token->can_publish ? 'Pode publicar direto.' : 'Só cria e edita rascunhos.');
        $this->newLine();
        $this->line("  <fg=yellow>{$plain}</>");
        $this->newLine();
        $this->warn('Guarde agora: ele não será mostrado de novo.');

        return self::SUCCESS;
    }
}
