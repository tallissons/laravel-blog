<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function t(string $name): string
    {
        return config('blog.table_prefix', 'blog_').$name;
    }

    public function up(): void
    {
        Schema::create($this->t('categories'), function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create($this->t('tags'), function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create($this->t('api_tokens'), function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('token_hash', 64)->unique();
            $table->boolean('can_publish')->default(false);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create($this->t('posts'), function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->string('cover_image')->nullable();
            $table->string('cover_alt')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('author_name')->nullable();
            $table->foreignId('category_id')->nullable()->constrained($this->t('categories'))->nullOnDelete();
            $table->string('source', 20)->default('admin');
            $table->foreignId('api_token_id')->nullable()->constrained($this->t('api_tokens'))->nullOnDelete();
            $table->string('idempotency_key')->nullable();
            $table->timestamps();

            $table->unique(['api_token_id', 'idempotency_key']);
        });

        Schema::create($this->t('post_tag'), function (Blueprint $table) {
            $table->foreignId('post_id')->constrained($this->t('posts'))->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained($this->t('tags'))->cascadeOnDelete();
            $table->primary(['post_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists($this->t('post_tag'));
        Schema::dropIfExists($this->t('posts'));
        Schema::dropIfExists($this->t('api_tokens'));
        Schema::dropIfExists($this->t('tags'));
        Schema::dropIfExists($this->t('categories'));
    }
};
