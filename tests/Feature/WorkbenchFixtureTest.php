<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Schema;
use Workbench\App\Models\BaseModel;
use Workbench\App\Models\Category;
use Workbench\App\Models\Document;
use Workbench\App\Models\Post;
use Workbench\App\Models\Telemetry;

/**
 * The fixture schema is the shared input for every later issue, so its awkward
 * corners are asserted here rather than rediscovered downstream.
 */
it('migrates every fixture table', function (): void {
    foreach (['users', 'categories', 'posts', 'comments', 'tags', 'post_tag', 'documents', 'telemetry_events', 'legacy_audit_log'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue("missing table: {$table}");
    }
});

it('has a table with no model behind it', function (): void {
    expect(Schema::hasTable('legacy_audit_log'))->toBeTrue()
        ->and(class_exists('Workbench\\App\\Models\\LegacyAuditLog'))->toBeFalse();
});

it('names a foreign key something other than the convention', function (): void {
    expect(Schema::hasColumn('posts', 'author_id'))->toBeTrue()
        ->and(Schema::hasColumn('posts', 'user_id'))->toBeFalse()
        ->and(Post::query()->getModel()->author())->toBeInstanceOf(BelongsTo::class);
});

it('carries extra columns on the pivot table', function (): void {
    expect(Schema::hasColumn('post_tag', 'sort_order'))->toBeTrue()
        ->and(Schema::hasColumn('post_tag', 'added_by'))->toBeTrue()
        ->and(Post::query()->getModel()->tags())->toBeInstanceOf(BelongsToMany::class);
});

it('references itself through parent_id', function (): void {
    expect(Schema::hasColumn('categories', 'parent_id'))->toBeTrue()
        ->and(Category::query()->getModel()->parent()->getRelated())->toBeInstanceOf(Category::class);
});

it('keys a table by uuid', function (): void {
    $document = new Document;

    expect($document->getKeyName())->toBe('id')
        ->and($document->getKeyType())->toBe('string')
        ->and($document->getIncrementing())->toBeFalse();
});

it('has a polymorphic relation', function (): void {
    expect(Schema::hasColumn('comments', 'commentable_type'))->toBeTrue()
        ->and(Schema::hasColumn('comments', 'commentable_id'))->toBeTrue()
        ->and(Post::query()->getModel()->comments())->toBeInstanceOf(MorphMany::class);
});

it('has a model whose relation method throws', function (): void {
    expect(fn () => (new Telemetry)->subject())->toThrow(RuntimeException::class);
});

it('has an abstract base model that cannot be instantiated', function (): void {
    expect((new ReflectionClass(BaseModel::class))->isAbstract())->toBeTrue();
});
