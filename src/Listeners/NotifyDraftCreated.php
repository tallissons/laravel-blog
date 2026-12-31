<?php

namespace Geremp\Blog\Listeners;

use Geremp\Blog\Events\DraftCreatedViaApi;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Avisa por e-mail e/ou webhook (config blog.notify) que há rascunho para revisar. */
class NotifyDraftCreated
{
    public function handle(DraftCreatedViaApi $event): void
    {
        $post = $event->post;
        $reviewUrl = route('blog.admin.posts.edit', ['post' => $post->id]);
        $emails = array_filter(array_map('trim', explode(',', (string) config('blog.notify.mail'))));

        try {
            if ($emails) {
                Mail::raw(
                    "Um rascunho novo chegou pela API do blog e espera revisão:\n\n{$post->title}\n\nRevisar: {$reviewUrl}",
                    fn ($m) => $m->to($emails)->subject('[Blog] Rascunho para revisar: '.$post->title)
                );
            }

            if ($webhook = config('blog.notify.webhook')) {
                Http::timeout(10)->post($webhook, [
                    'event' => 'blog.draft_created',
                    'blog' => config('blog.site_name'),
                    'post' => ['uuid' => $post->uuid, 'title' => $post->title, 'review_url' => $reviewUrl],
                ]);
            }
        } catch (Throwable $e) {
            // O aviso nunca derruba a criação do post.
            Log::warning('Blog: falha ao avisar rascunho novo', ['post' => $post->uuid, 'erro' => $e->getMessage()]);
        }
    }
}
