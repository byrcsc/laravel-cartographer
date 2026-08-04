<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

final class Tag extends BaseModel
{
    /** @return BelongsToMany<Post, $this> */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class)
            ->withPivot(['sort_order', 'added_by'])
            ->withTimestamps();
    }
}
