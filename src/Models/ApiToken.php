<?php

namespace Geremp\Blog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token_hash'];

    protected $casts = [
        'can_publish' => 'boolean',
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return config('blog.table_prefix', 'blog_').'api_tokens';
    }

    /**
     * Cria um token e devolve [modelo, texto do token]. O texto só existe aqui:
     * no banco fica apenas o hash.
     */
    public static function issue(string $name, bool $canPublish = false): array
    {
        $plain = 'blog_'.Str::random(40);

        $token = static::create([
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'can_publish' => $canPublish,
        ]);

        return [$token, $plain];
    }

    public static function findActive(string $plain): ?static
    {
        return static::where('token_hash', hash('sha256', $plain))
            ->whereNull('revoked_at')
            ->first();
    }
}
