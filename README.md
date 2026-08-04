# Cartographer

Generate a Mermaid entity relationship diagram of your Laravel application
from its Eloquent models and database schema.

One artisan command produces a Markdown file that renders directly on GitHub
and GitLab, so your ERD lives in the repo and schema changes show up in pull
request diffs.

```bash
php artisan cartographer:erd
```

```mermaid
erDiagram
    categories }o--|| categories : "parent"
    categories ||--o{ categories : "children"
    categories ||--o{ posts : "posts"
    comments }o--|| posts : "commentable (morph)"
    comments }o--|| users : "author"
    comments }o--|| users : "commentable (morph)"
    documents }o--|| users : "owner"
    posts }o--|| categories : "category"
    posts ||--o{ comments : "commentable (morph)"
    posts ||--o| comments : "commentable (morph)"
    posts }o--o{ tags : "tags"
    posts }o--o{ tags : "taggable (morph)"
    posts }o--|| users : "author"
    tags }o--o{ posts : "posts"
    tags }o--o{ posts : "taggable (morph)"
    telemetry_events }o--|| users : "alternateUser"
    telemetry_events }o--|| users : "untypedUser"
    telemetry_events }o--|| users : "user"
    users ||--o{ comments : "postComments (through)"
    users ||--o| comments : "firstPostComment (through)"
    users ||--o{ comments : "commentable (morph)"
    users ||--o{ documents : "documents"
    users ||--o| documents : "primaryDocument"
    users ||--o{ posts : "posts"

    categories {
        bigint id PK
        bigint parent_id FK
    }
    comments {
        bigint author_id FK
        bigint id PK
    }
    documents {
        varchar id PK
        bigint owner_id FK
    }
    post_tag {
        bigint id PK
        bigint post_id FK, UK
        bigint tag_id FK, UK
    }
    posts {
        bigint author_id FK
        bigint category_id FK
        bigint id PK
    }
    taggables {
        bigint tag_id FK, UK
        bigint taggable_id UK
        varchar taggable_type UK
    }
    tags {
        bigint id PK
        varchar name UK
    }
    telemetry_events {
        bigint id PK
        bigint user_id FK
    }
    users {
        varchar email UK
        bigint id PK
    }
```

## How it works

Cartographer never reads your data. It builds the diagram from two sources:

- **Your models.** Relationship methods are resolved through Eloquent itself,
  so foreign keys, pivot tables, and polymorphic names come out exactly as
  your application resolves them. This covers `belongsTo`, `hasOne`,
  `hasMany`, `belongsToMany`, every `morph*` relation, and the `through`
  relations.
- **Your schema.** Tables, columns, types, and keys come from Laravel's
  native schema introspection on your development connection. Structure only:
  no query ever touches your rows.

Because the schema is read from the database, it stays correct on apps with
squashed migrations, raw SQL migrations, and long migration histories.

## Installation

Install as a dev dependency:

```bash
composer require --dev byrcsc/laravel-cartographer
```

Publish the config file if you want to change the defaults:

```bash
php artisan vendor:publish --tag=cartographer-config
```

## Usage

Generate the full ERD to `docs/erd.md`:

```bash
php artisan cartographer:erd
```

Everything is included by default. Use the options to limit it:

| Option | Default | Purpose |
| --- | --- | --- |
| `--models=Order,Invoice` | all models | Seed models to focus on |
| `--depth=2` | unlimited | How many relationship hops to follow from the seeds |
| `--columns=all\|keys\|none` | `all` | Column detail per entity. `keys` shows only PK, FK, and unique columns |
| `--exclude-relations=through,morph` | none | Relation types to leave out |
| `--format=markdown\|mmd` | `markdown` | Markdown with a mermaid fence, or a raw `.mmd` file |
| `--output=docs/erd.md` | from config | Where the file is written |
| `--stdout` | off | Print to stdout instead of writing a file |
| `--connection=` | default connection | Which database connection to introspect |

Output is deterministic: tables, columns, and edges are always emitted in the
same order, so the committed ERD only changes when your schema or models do.

## Configuration

```php
return [

    // Directories scanned for models. Globs are supported, so modular and
    // DDD layouts work: 'src/Domain/*/Models'.
    'paths' => [
        app_path('Models'),
    ],

    // Model classes to leave out of every diagram.
    'exclude_models' => [
        // App\Models\Telemetry::class,
    ],

    // Connection to introspect. null uses your default connection.
    'connection' => null,

    // Default output location, relative to the project root.
    'output' => 'docs/erd.md',

    // Default renderer format: markdown | mmd.
    'format' => 'markdown',

    'columns' => [
        // all | keys | none
        'mode' => 'all',

        // Columns to hide per model.
        'exclude' => [
            // App\Models\User::class => ['remember_token'],
        ],
    ],

    'relations' => [
        // Relation types to leave out: 'through', 'morph', ...
        'exclude' => [],

        // When true, only methods with a declared Relation return type are
        // inspected. Off by default so untyped codebases still work.
        'strict_types_only' => false,
    ],
];
```

### A note on how relations are found

Cartographer instantiates each model and invokes its public zero-argument
methods inside a guard, keeping only the ones that return a `Relation`.
Building a relation object does not run a query. If your models have
zero-argument methods with side effects, either exclude those models or turn
on `strict_types_only` and type your relation methods.

## Compatibility

| Package | PHP | Laravel | Databases |
| --- | --- | --- | --- |
| 1.x | 8.2, 8.3, 8.4 | 11, 12 | MySQL, PostgreSQL, SQLite |

## Out of scope

Things this package will not do, so you can decide quickly whether it fits:

- **Parse migration files.** Migrations are history, not a schema. The
  database structure is the single source of truth.
- **Read table data.** No query ever runs against your rows. Introspection
  reads structure only.
- **Support Laravel 10 or older.** Those versions need doctrine/dbal for
  introspection, which is a permanent second code path for end-of-life
  framework versions.
- **Support ORMs other than Eloquent.**
- **Add routes, pages, or anything browser-facing to your app.** Cartographer
  is an artisan command that writes files.

Rendering Mermaid to PNG or SVG is not in the package today. GitHub, GitLab,
and `mmdc` already render the output; a built-in exporter may be considered
later if there is real demand.

## Versioning

The package follows [semantic versioning](https://semver.org/spec/v2.0.0.html).

- Upgrading within `1.x` is safe. Nothing you use will break.
- Only a new major version, like `2.0.0`, can break your code.
- If the README or the documentation describes it, it is safe to build on.
  If they don't, treat it as internal and expect it to change.

Bug fixes go into the newest version only. To get a fix, upgrade to it.

## Questions and issues

- **Stuck, or have an idea?** Start a
  [discussion](https://github.com/byrcsc/laravel-cartographer/discussions).
  Usage questions and feature ideas both live there.
- **Found a bug you can reproduce?**
  [Open an issue](https://github.com/byrcsc/laravel-cartographer/issues). A
  failing test is the fastest way to a fix, and a short reproduction is the
  next best thing.
- **Found a security problem?** Please don't open a public issue. See
  [SECURITY.md](SECURITY.md) for how to report it privately.
- **Planning a pull request?** [CONTRIBUTING.md](CONTRIBUTING.md) covers the
  setup and the three checks it needs to pass.

This package is maintained by one person, so replies can take a while.
Everything gets read.

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
