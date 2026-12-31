<?php

namespace Geremp\Blog;

use Geremp\Blog\Console\InstallCommand;
use Geremp\Blog\Console\TokenCommand;
use Geremp\Blog\Events\DraftCreatedViaApi;
use Geremp\Blog\Http\Middleware\AuthenticateBlogToken;
use Geremp\Blog\Listeners\NotifyDraftCreated;
use Geremp\Blog\Services\MediaStore;
use Geremp\Blog\Services\PostWriter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class BlogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/blog.php', 'blog');

        $this->app->bind(PostWriter::class);
        $this->app->singleton(MediaStore::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'blog');

        $this->app['router']->aliasMiddleware('blog.token', AuthenticateBlogToken::class);

        RateLimiter::for('blog-api', function (Request $request) {
            $token = $request->attributes->get('blog_token');

            return Limit::perMinute((int) config('blog.api.rate_limit', 60))
                ->by($token ? 'token:'.$token->id : 'ip:'.$request->ip());
        });

        // Regra padrão de quem entra no painel. Definida depois do boot do app,
        // para que um Gate::define('blog.manage') do próprio app prevaleça.
        $this->app->booted(function () {
            if (! Gate::has('blog.manage')) {
                Gate::define('blog.manage', fn ($user) => (bool) ($user->is_admin ?? false));
            }
        });

        Event::listen(DraftCreatedViaApi::class, NotifyDraftCreated::class);

        $this->registerRoutes();

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class, TokenCommand::class]);

            $this->publishes([__DIR__.'/../config/blog.php' => config_path('blog.php')], 'blog-config');
            $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/blog')], 'blog-views');
            $this->publishes([__DIR__.'/../database/migrations' => database_path('migrations')], 'blog-migrations');
        }
    }

    private function registerRoutes(): void
    {
        if (config('blog.api.enabled')) {
            Route::prefix(config('blog.api.prefix'))
                ->middleware(array_merge(config('blog.api.middleware', ['api']), ['blog.token', 'throttle:blog-api']))
                ->name('blog.api.')
                ->group(__DIR__.'/../routes/api.php');
        }

        if (config('blog.admin.enabled')) {
            Route::prefix(config('blog.admin.prefix'))
                ->middleware(array_merge(config('blog.admin.middleware', ['web', 'auth']), ['can:blog.manage']))
                ->name('blog.admin.')
                ->group(__DIR__.'/../routes/admin.php');
        }

        // Por último: as rotas públicas têm {post} curinga no fim.
        Route::prefix(config('blog.routes.prefix'))
            ->middleware(config('blog.routes.middleware', ['web']))
            ->name('blog.')
            ->group(__DIR__.'/../routes/web.php');
    }
}
