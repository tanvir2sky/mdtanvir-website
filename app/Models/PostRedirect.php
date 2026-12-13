<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An old slug of a post, kept so links to it 301-redirect to the post's current URL. */
class PostRedirect extends Model
{
    protected $fillable = ['old_slug', 'post_id'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
