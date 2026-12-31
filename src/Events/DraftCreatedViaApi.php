<?php

namespace Geremp\Blog\Events;

use Geremp\Blog\Models\Post;
use Illuminate\Foundation\Events\Dispatchable;

/** Um rascunho novo chegou pela API e espera revisão no painel. */
class DraftCreatedViaApi
{
    use Dispatchable;

    public function __construct(public Post $post) {}
}
