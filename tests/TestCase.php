<?php

namespace Geremp\Blog\Tests;

use Geremp\Blog\BlogServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [BlogServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('blog.media.disk', 'blog-test');
        $app['config']->set('filesystems.disks.blog-test', ['driver' => 'local', 'root' => sys_get_temp_dir().'/blog-test', 'url' => '/storage']);
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_admin')->default(false);
            $table->timestamps();
        });
    }

    protected function admin(bool $isAdmin = true): User
    {
        return User::create(['name' => 'Ana', 'email' => uniqid().'@x.test', 'password' => 'x', 'is_admin' => $isAdmin]);
    }
}
