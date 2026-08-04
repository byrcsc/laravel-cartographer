<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;

final class User extends BaseModel
{
    /** @return HasOne<Document, $this> */
    public function primaryDocument(): HasOne
    {
        return $this->hasOne(Document::class, 'owner_id');
    }

    /** @return HasMany<Post, $this> */
    public function posts(): HasMany
    {
        // Custom foreign key: author_id.
        return $this->hasMany(Post::class, 'author_id');
    }

    /** @return HasMany<Document, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'owner_id');
    }

    /** @return HasManyThrough<Comment, Post, $this> */
    public function postComments(): HasManyThrough
    {
        return $this->hasManyThrough(Comment::class, Post::class, 'author_id', 'commentable_id');
    }

    /** @return HasOneThrough<Comment, Post, $this> */
    public function firstPostComment(): HasOneThrough
    {
        return $this->hasOneThrough(Comment::class, Post::class, 'author_id', 'commentable_id');
    }

    /** @return MorphMany<Comment, $this> */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
