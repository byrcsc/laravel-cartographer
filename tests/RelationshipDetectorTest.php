<?php

declare(strict_types=1);

use Byrcsc\Cartographer\Relationship;
use Byrcsc\Cartographer\RelationshipDetector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Workbench\App\Models\Category;
use Workbench\App\Models\Comment;
use Workbench\App\Models\Document;
use Workbench\App\Models\Post;
use Workbench\App\Models\Tag;
use Workbench\App\Models\Telemetry;
use Workbench\App\Models\User;

it('extracts complete metadata for :dataset', function (mixed $model, string $name, Relationship $expected): void {
    if (! is_string($model) || ! is_subclass_of($model, Model::class)) {
        throw new LogicException('The relation fixture must be an Eloquent model class.');
    }

    $relationship = collect((new RelationshipDetector)->detect($model))
        ->firstWhere('name', $name);

    expect($relationship)->toEqual($expected);
})->with([
    'belongs to' => [Post::class, 'author', new Relationship('author', 'belongs_to', User::class, 'author_id', 'id')],
    'has one' => [User::class, 'primaryDocument', new Relationship('primaryDocument', 'has_one', Document::class, 'owner_id', 'id')],
    'has many' => [User::class, 'posts', new Relationship('posts', 'has_many', Post::class, 'author_id', 'id')],
    'belongs to many' => [Post::class, 'tags', new Relationship('tags', 'belongs_to_many', Tag::class, null, 'id', 'post_tag', 'post_id', 'tag_id')],
    'morph to' => [Comment::class, 'commentable', new Relationship('commentable', 'morph_to', null, 'commentable_id', morphName: 'commentable')],
    'morph one' => [Post::class, 'featuredComment', new Relationship('featuredComment', 'morph_one', Comment::class, 'commentable_id', 'id', morphName: 'commentable')],
    'morph many' => [Post::class, 'comments', new Relationship('comments', 'morph_many', Comment::class, 'commentable_id', 'id', morphName: 'commentable')],
    'morph to many' => [Post::class, 'morphTags', new Relationship('morphTags', 'morph_to_many', Tag::class, null, 'id', 'taggables', 'taggable_id', 'tag_id', 'taggable')],
    'morphed by many' => [Tag::class, 'taggedPosts', new Relationship('taggedPosts', 'morphed_by_many', Post::class, null, 'id', 'taggables', 'tag_id', 'taggable_id', 'taggable')],
    'has one through' => [User::class, 'firstPostComment', new Relationship('firstPostComment', 'has_one_through', Comment::class, 'commentable_id', 'id', intermediateModel: Post::class)],
    'has many through' => [User::class, 'postComments', new Relationship('postComments', 'has_many_through', Comment::class, 'commentable_id', 'id', intermediateModel: Post::class)],
]);

it('detects self-referencing relations', function (): void {
    $relations = collect((new RelationshipDetector)->detect(Category::class));

    expect($relations->where('relatedModel', Category::class)->pluck('name')->all())
        ->toBe(['children', 'parent']);
});

it('skips throwing methods while retaining other relations', function (): void {
    Telemetry::$sideEffects = [];

    $relations = (new RelationshipDetector)->detect(Telemetry::class);

    expect(array_column($relations, 'name'))->toBe(['alternateUser', 'untypedUser', 'user'])
        ->and(Telemetry::$sideEffects)->toContain('flushed', 'untypedUser');
});

it('executes no queries while detecting relations', function (): void {
    DB::flushQueryLog();
    DB::enableQueryLog();

    (new RelationshipDetector)->detect(Post::class);

    expect(DB::getQueryLog())->toBe([]);
});

it('only invokes typed relation methods in strict mode', function (): void {
    Telemetry::$sideEffects = [];

    $relations = (new RelationshipDetector(strictTypesOnly: true))->detect(Telemetry::class);

    expect(array_column($relations, 'name'))->toBe(['alternateUser', 'user'])
        ->and(Telemetry::$sideEffects)->toBe([]);
});
