<?php

namespace Geremp\Blog\Console;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'blog:install {--sem-migrate : Não roda as migrations}';

    protected $description = 'Publica a configuração do blog e cria as tabelas';

    public function handle(): int
    {
        $this->call('vendor:publish', ['--tag' => 'blog-config']);

        if (! $this->option('sem-migrate')) {
            $this->call('migrate');
        }

        if (config('blog.media.disk') === 'public' && ! file_exists(public_path('storage'))) {
            $this->call('storage:link');
        }

        $this->newLine();
        $this->info('Blog instalado.');
        $this->line('  Público:  /'.trim(config('blog.routes.prefix'), '/'));
        $this->line('  Painel:   /'.trim(config('blog.admin.prefix'), '/'));
        $this->line('  API:      /'.trim(config('blog.api.prefix'), '/').'  (token: php artisan blog:token "nome")');
        $this->line('  Ajuste nome, cor e chamada em config/blog.php ou nas variáveis BLOG_* do .env.');

        return self::SUCCESS;
    }
}
