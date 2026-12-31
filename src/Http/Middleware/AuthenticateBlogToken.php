<?php

namespace Geremp\Blog\Http\Middleware;

use Closure;
use Geremp\Blog\Models\ApiToken;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateBlogToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        $token = $plain ? ApiToken::findActive($plain) : null;

        if (! $token) {
            return response()->json(['message' => 'Token do blog inválido ou revogado.'], 401);
        }

        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        // JSON quebrado (ex.: acentos fora de UTF-8) viraria "campo obrigatório" sem explicação.
        if ($request->isJson() && trim($request->getContent()) !== '') {
            json_decode($request->getContent());

            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json(['message' => 'JSON inválido: '.json_last_error_msg().'. Envie o corpo em UTF-8.'], 400);
            }
        }

        $request->attributes->set('blog_token', $token);

        return $next($request);
    }
}
