# Laravel Cartographer

[![Latest Version on Packagist](https://img.shields.io/packagist/v/byrcsc/laravel-cartographer.svg?style=flat-square)](https://packagist.org/packages/byrcsc/laravel-cartographer)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/byrcsc/laravel-cartographer/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/byrcsc/laravel-cartographer/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub PHPStan Action Status](https://img.shields.io/github/actions/workflow/status/byrcsc/laravel-cartographer/phpstan.yml?branch=main&label=phpstan&style=flat-square)](https://github.com/byrcsc/laravel-cartographer/actions?query=workflow%3APHPStan+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/byrcsc/laravel-cartographer.svg?style=flat-square)](https://packagist.org/packages/byrcsc/laravel-cartographer)

Generate a Mermaid entity relationship diagram of your Laravel application
from its Eloquent models and database schema. Every app eventually needs one:
onboarding a developer, planning a migration, working out what still points at
a table. Drawn by hand, it is wrong within a month.

The package provides the diagram generator. Your application keeps ownership
of its models, its schema, and where the output file lives. Cartographer never
reads your data.

| Laravel | Tested PHP versions |
|---|---|
| 12.x | 8.3, 8.4 |
| 13.x | 8.3, 8.4 |

Tested on MySQL, PostgreSQL, and SQLite.

One artisan command writes a Markdown file that GitHub and GitLab render on
sight. Commit it, and each schema change shows up as a diff in the pull
request that caused it.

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

## Installation

Install as a dev dependency:

```bash
composer require --dev byrcsc/laravel-cartographer
```

Publish the config file if you want to change the defaults:

```bash
php artisan vendor:publish --tag=cartographer-config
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

## Quick start

Generate the full ERD to `docs/erd.md`:

```bash
php artisan cartographer:erd
```

Everything is included by default. Use the options to limit it:

| Option | Default | Purpose |
| --- | --- | --- |
| `--models=Order,Invoice` | all models | Seed models to focus on |
| `--depth=2` | unlimited | How many relationship hops to follow from the seeds |
| `--group=billing` | all groups | Render only one configured group |
| `--only=Order,Invoice` | all models | Scope this run to these models |
| `--except=Telemetry` | none | Leave these models out of this run |
| `--columns=all\|keys\|none` | `all` | Column detail per entity. `keys` shows only PK, FK, and unique columns |
| `--exclude-relations=through,morph` | none | Relation types to leave out |
| `--format=markdown\|mmd\|svg\|png` | `markdown` | Markdown with a mermaid fence, a raw `.mmd` file, or a rendered image |
| `--theme=light\|dracula` | `light` | Visual preset for an `svg` or `png` export |
| `--font=mono\|sans\|default` | the theme's own | Font stack for an `svg` or `png` export |
| `--output=docs/erd.md` | from config | Where the file is written. An `svg` or `png` run replaces the extension with the format |
| `--stdout` | off | Print to stdout instead of writing a file |
| `--connection=` | default connection | Which database connection to introspect |

Output is deterministic: tables, columns, and edges are always emitted in the
same order, so the committed ERD only changes when your schema or models do.

## Splitting a big app into groups

One diagram of a hundred tables is a wall, and past a certain size no hosted
renderer will draw it at all. Groups are the structural answer: name the
subsets your team actually talks about, and each one gets its own committed
diagram.

```php
'groups' => [
    'billing' => [App\Models\Invoice::class, App\Models\Payment::class],
    'catalog' => [App\Models\Product::class, App\Models\Category::class],
],
```

A bare `php artisan cartographer:erd` now writes the full diagram plus one
file per group, derived from the main output path:

```
docs/erd.md
docs/erd/billing.md
docs/erd/catalog.md
```

Give a group an `output` key to put its file somewhere else:

```php
'billing' => [
    'models' => [App\Models\Invoice::class],
    'output' => 'docs/finance/billing.md',
],
```

`--group=billing` regenerates one group on its own, and
`cartographer:check` covers every group alongside the full diagram.

A relation that leaves a group keeps its edge, and the model on the far side
is drawn as an empty box. You can see that an invoice belongs to a user
without the billing diagram growing a copy of the user table:

```mermaid
erDiagram
    invoices }o--|| users : "user"

    invoices {
        bigint id PK
        bigint user_id FK
    }
    users
```

For a one-off diagram that is not worth committing, `--only` and `--except`
scope a single run without touching the group files:

```bash
php artisan cartographer:erd --only=Order,Invoice --stdout
php artisan cartographer:erd --except=Telemetry
```

`--only` scopes the diagram the way a group does, stubs and all. `--except`
removes those models entirely, on top of whatever `exclude_models` already
drops.

## Rendering to SVG or PNG

Text output is the default because it reviews well and every host draws it.
When you need a picture instead, `--format=svg` and `--format=png` render one
through a locally installed [mermaid-cli]:

```bash
npm i -D @mermaid-js/mermaid-cli
php artisan cartographer:erd --format=svg
```

mermaid-cli is never a dependency of this package. Cartographer looks for it
at `export.mermaid_cli`, then in your project's `node_modules/.bin/mmdc`, then
on your PATH, and tells you how to install it if none of those has one.

An export writes two files:

```
docs/erd.svg        the rendered diagram
docs/erd.svg.mmd    the Mermaid source it came from
```

`--stdout` writes the rendered artifact and no source file, so it is for
one-off piping rather than for something you commit.

The source is written beside the image because that is what
`cartographer:check` compares. mermaid-cli output is not byte-stable between
its own versions, so checking the image itself would report drift every time
someone upgraded it. Checking never runs mermaid-cli at all, so CI can verify
an exported diagram without installing node.

Because Cartographer supplies the renderer configuration here, the hosted
size limits do not apply: an export succeeds on diagrams GitHub refuses to
draw, and no size warning is printed for one.

### Themes and fonts

An export can be drawn in a preset. There are two built in: `light`, the
default, and `dracula`.

```bash
php artisan cartographer:erd --format=svg --theme=dracula
```

`dracula` is the Dracula palette: `#282a36` behind the diagram, `#f8f8f2`
text, `#44475a` entity boxes with `#bd93f9` borders, and `#ff79c6`
relationship lines.

Each preset carries a font stack, and `--font` swaps it: `mono` (JetBrains
Mono, Fira Code, SF Mono, Consolas, monospace) is the default, `sans` is
Inter, Segoe UI, system-ui, and `default` is Mermaid's own trebuchet stack.
An SVG references the whole stack and the viewer falls through it; a PNG
rasterizes with whatever fonts the rendering machine has, so the later
entries in a stack are what actually shows up there.

Define your own preset under `themes` and select it by name, exactly like a
built-in. Reusing a built-in name replaces it:

```php
'themes' => [
    'midnight' => [
        'themeVariables' => [
            'background' => '#11131a',
            'textColor' => '#e6edf3',
        ],
        'font' => 'sans',
    ],
],
```

Themes never enter the Mermaid source. They are passed to the renderer at
export time, so committed Markdown and `.mmd` output stays theme-neutral and
GitHub keeps theming it to whatever the reader has chosen. Passing `--theme`
or `--font` to a text format is a no-op with a notice, not an error, so a
scripted run stays portable across formats.

[mermaid-cli]: https://github.com/mermaid-js/mermaid-cli

## Keeping it honest in CI

A committed diagram is only useful while it is true. `cartographer:check`
regenerates everything your config declares, compares it byte for byte against
the files on disk, and fails when any of them has drifted:

```bash
php artisan cartographer:check
```

It exits 0 when every file matches, and 1 listing each stale or missing file
with a short diff and the command that fixes it. It writes nothing, so it is
safe on a read-only checkout. A file that was never generated counts as stale,
not as an error.

Because it runs the same pipeline as `cartographer:erd`, the two cannot
disagree: a schema change, a model change, or a config change all show up the
same way.

The diagram is built from your database structure, so the check needs a
migrated database in the same way your test suite does — the step goes after
whatever your workflow already does to get one:

```yaml
      - name: Migrate
        run: php artisan migrate --force

      - name: Check the ERD is current
        run: php artisan cartographer:check
```

| Option | Purpose |
| --- | --- |
| `--group=billing` | Check one configured group instead of everything |
| `--connection=` | Which database connection to introspect |

Use `--group` to split the check across CI jobs, never as the only check: a
bare `cartographer:check` is what proves every committed file is current.

## Hosted renderer limits

GitHub, GitLab, and the Mermaid live editor cap how much they will draw:
50,000 characters of diagram source (`maxTextSize`) and 500 edges
(`maxEdges`). Past either one they show "Maximum text size in diagram
exceeded" instead of the diagram.

Cartographer never trims the diagram to fit. The generated file is valid
Mermaid at any size, and a renderer you control can be configured to draw it.
What the command does is warn you when a generated diagram crosses a limit,
so you find out on the run that caused it rather than in a pull request:

```
WARN  The diagram is 63,412 characters, over the 50,000 character limit
      hosted Mermaid renderers enforce (maxTextSize). ...
```

The ways out, cheapest first:

- `--columns=keys` keeps only PK, FK, and unique columns. `--columns=none`
  drops the column blocks entirely and usually halves the source again.
- Groups split the app into per-domain diagrams that each stay well inside
  the limit. See the section above.
- `--format=svg` renders the diagram yourself, where the limits do not apply.
- `--models` with `--depth` renders one subsystem instead of the whole app.
- `--exclude-relations=through,morph` drops the edge types that fan out most.

If you render with your own Mermaid configuration and have raised its limits,
set the matching key in `limits` to `null` to switch the check off. The
warning never changes the exit code, so a run that trips it still succeeds.

## Configuration

```php
return [
    // Directories scanned for models. Globs are supported,
    // so modular layouts work: 'src/Domain/*/Models'.
    'paths' => [
        app_path('Models'),
    ],

    // Model classes to leave out of every diagram.
    'exclude_models' => [],

    // Connection to introspect. Null uses your default connection.
    'connection' => null,

    // Output location, relative to the project root.
    'output' => 'docs/erd.md',

    // Renderer format: markdown | mmd.
    'format' => 'markdown',

    'columns' => [
        // Column detail per entity: all | keys | none.
        'mode' => 'all',

        // Columns to hide, keyed by model class.
        'exclude' => [],
    ],

    // Path to a mermaid-cli binary for the svg and png formats. Null searches
    // node_modules/.bin/mmdc and then your PATH. Theme and font apply to
    // exports only.
    'export' => [
        'mermaid_cli' => null,
        'theme' => 'light',
        'font' => null,
    ],

    // Your own export presets, selectable by name like the built-in
    // 'light' and 'dracula'.
    'themes' => [],

    // Named subsets that each get their own diagram, written beside the main
    // one: docs/erd.md gives docs/erd/billing.md. Add an 'output' key to a
    // group to place its file elsewhere.
    'groups' => [
        // 'billing' => [App\Models\Invoice::class],
    ],

    // Hosted renderer limits. Crossing one only produces a warning; the
    // diagram is never trimmed. Null switches a check off.
    'limits' => [
        'max_text_size' => 50000,
        'max_edges' => 500,
    ],

    'relations' => [
        // Relation types to leave out: 'through', 'morph', ...
        'exclude' => [],

        // Only inspect methods with a declared Relation return type.
        'strict_types_only' => false,
    ],
];
```

The published `config/cartographer.php` documents every key inline. Defaults
and validation rules are in the configuration reference under Documentation
below.

### A note on how relations are found

Cartographer instantiates each model and invokes its public zero-argument
methods inside a guard, keeping only the ones that return a `Relation`.
Building a relation object does not run a query. If your models have
zero-argument methods with side effects, either exclude those models or turn
on `strict_types_only` and type your relation methods.

## Documentation

- [Introduction](https://docs.rcsc.dev/laravel-cartographer/v1/introduction)
- [Installation and setup](https://docs.rcsc.dev/laravel-cartographer/v1/installation)
- [Quick start](https://docs.rcsc.dev/laravel-cartographer/v1/quick-start)
- [How a diagram is built](https://docs.rcsc.dev/laravel-cartographer/v1/how-it-works)
- [Model discovery](https://docs.rcsc.dev/laravel-cartographer/v1/model-discovery)
- [Relationship detection](https://docs.rcsc.dev/laravel-cartographer/v1/relationship-detection)
- [Schema introspection](https://docs.rcsc.dev/laravel-cartographer/v1/schema-introspection)
- [Scoping a diagram](https://docs.rcsc.dev/laravel-cartographer/v1/scoping)
- [Diagrams per subsystem](https://docs.rcsc.dev/laravel-cartographer/v1/focused-diagrams)
- [Keeping the diagram current](https://docs.rcsc.dev/laravel-cartographer/v1/keeping-it-current)
- [Continuous integration](https://docs.rcsc.dev/laravel-cartographer/v1/continuous-integration)
- [Configuration](https://docs.rcsc.dev/laravel-cartographer/v1/configuration)
- [Console commands](https://docs.rcsc.dev/laravel-cartographer/v1/console-commands)
- [Diagram syntax](https://docs.rcsc.dev/laravel-cartographer/v1/diagram-syntax)
- [PHP API](https://docs.rcsc.dev/laravel-cartographer/v1/php-api)
- [Testing](https://docs.rcsc.dev/laravel-cartographer/v1/testing)
- [Troubleshooting](https://docs.rcsc.dev/laravel-cartographer/v1/troubleshooting)

## Out of scope

Things this package will not do, so you can decide quickly whether it fits:

- **Parse migration files.** Migrations are history, not a schema. The
  database structure is the single source of truth.
- **Read table data.** No query ever runs against your rows. Introspection
  reads structure only.
- **Support Laravel 11 or older.** Laravel 11 no longer receives security
  patches. Laravel 10 and older also need doctrine/dbal for introspection,
  which is a permanent second code path for end-of-life framework versions.
- **Support ORMs other than Eloquent.**
- **Add routes, pages, or anything browser-facing to your app.** Cartographer
  is an artisan command that writes files.

## Versioning

The package follows [semantic versioning](https://semver.org/spec/v2.0.0.html).

- Upgrading within `1.x` is safe. Nothing you use will break.
- Only a new major version, like `2.0.0`, can break your code.
- If the README or the documentation describes it, it is safe to build on.
  If they don't, treat it as internal and expect it to change.

Concretely, that covers the `cartographer:erd` and `cartographer:check`
commands and their options, the
config file keys and their defaults, and the classes on the PHP API reference
page.

One deliberate exception: the exact layout of the generated diagram is not
covered. Cardinality notation, edge labels, and column ordering may be refined
in a minor release, which will show up as a diff in your committed ERD the next
time you regenerate it. Determinism is guaranteed, so a given schema always
produces the same file on a given version, but the rendering itself is free to
improve. Anything that moves lines gets a changelog entry.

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

MIT. See [LICENSE.md](LICENSE.md). Changelog in [CHANGELOG.md](CHANGELOG.md).
