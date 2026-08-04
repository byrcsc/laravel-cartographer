<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

final class Tag extends BaseModel
{
    /** @return BelongsToMany<Post, $this> */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class)
            ->withPivot(['sort_order', 'added_by'])
            ->withTimestamps();
    }

    /** @return MorphToMany<Post, $this> */
    public function taggedPosts(): MorphToMany
    {
        return $this->morphedByMany(Post::class, 'taggable');
    }
}
