# Changelog

All notable changes to `byrcsc/laravel-cartographer` are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and the project follows [semantic versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.2.0] - 2026-08-07

### Added

- Export themes and font stacks: a `light` default and a `dracula` preset,
  the `mono`, `sans` and `default` font stacks, and your own named presets
  under `themes`. Selected with `--theme` and `--font` or the `export.theme`
  and `export.font` config keys. Themes apply to `svg` and `png` only, so
  committed Markdown stays theme-neutral; passing them to a text format is a
  no-op with a notice.
- `svg` and `png` formats, rendered through a locally installed mermaid-cli.
  The binary is found at `export.mermaid_cli`, in `node_modules/.bin/mmdc`, or
  on PATH, and is never a dependency of this package. The Mermaid source is
  written beside the image, and that is what `cartographer:check` compares, so
  checking an exported diagram needs no renderer.
- Named groups in config, each written to its own committed diagram beside
  the main one. A bare `cartographer:erd` regenerates every group, `--group`
  narrows to one, and `cartographer:check` covers them all. A relation that
  leaves a group keeps its edge, with the foreign entity drawn as an empty
  box.
- `--only` and `--except` on `cartographer:erd`, for scoping a single run
  without touching the committed group files.
- `cartographer:check`, a CI command that regenerates every declared diagram
  and exits 1 when a committed file has drifted, listing each stale or missing
  file with a short diff. It writes nothing, so it is safe on a read-only
  checkout.
- Warning when a generated diagram crosses the limits hosted Mermaid renderers
  enforce, configurable under `limits.max_text_size` and `limits.max_edges`.
  The diagram is never trimmed to fit, and the warning does not change the
  exit code. Set either key to `null` to switch that check off.
- Laravel 13 support.
- Dependency testing against both the lowest and stable supported versions.
- A generation pipeline on the public API, so a diagram can be produced
  without going through a command: `DiagramGenerator` with
  `GenerationSettings`, `GenerationOverrides`, `DiagramTarget`,
  `DiagramGroup`, `GeneratedDiagram`, and `GenerationException`. Every command
  runs through it, so a command and a programmatic call cannot disagree.
  Export and theming are public alongside it: `DiagramExporter`,
  `ExportRequest`, `MermaidCliExporter`, `MermaidCliLocator`, `ThemePreset`,
  `ThemeResolver`, `RendererLimits`, and `UnifiedDiff`.
- `MermaidRenderer::diagram()` and `MermaidRenderer::wrap()`, which split raw
  Mermaid source from its file wrapper so callers can measure or export the
  source without rendering the graph twice. `render()` is unchanged.
- `GraphEntity::$isStub`, marking an entity drawn on the boundary of a scoped
  diagram. A stub keeps its edges and carries no columns.

### Changed

- **`symfony/process` is now a required dependency** (`^7.2 || ^8.0`). It runs
  the mermaid-cli binary for the `svg` and `png` formats. mermaid-cli itself
  is still never a dependency of this package.
- Relationship detection is cached per model class for the lifetime of a run.
  Detection instantiates each model and invokes its methods, so it is the most
  expensive step; a run that draws the same model into the full diagram and
  into one or more groups now pays for it once.
- `minimum-stability` is no longer declared as `dev`. The package resolves
  against stable releases, with `prefer-stable` kept.

### Removed

- **Laravel 11 support.** Laravel 11 no longer receives security patches, and
  no 11.x release carries the fixes for the advisories against it.
- **PHP 8.2 support.** The minimum is now PHP 8.3.

## [1.0.0] - 2026-08-04

### Added

- `cartographer:erd` command that writes a Mermaid entity relationship diagram
  as Markdown or a raw `.mmd` file, with `--models`, `--depth`, `--columns`,
  `--exclude-relations`, `--format`, `--output`, `--stdout`, and `--connection`.
- Model discovery across configured paths, including glob patterns for modular
  and DDD layouts.
- Relationship detection through Eloquent itself, covering `belongsTo`,
  `hasOne`, `hasMany`, `belongsToMany`, the `morph*` relations, and the
  `through` relations, with an optional `strict_types_only` mode.
- Schema introspection over Laravel's native schema builder, with normalized
  column types across MySQL, PostgreSQL, and SQLite.
- Graph assembly with seed models, depth limiting, and relation type
  exclusions, plus deterministic ordering so committed diagrams only change
  when the schema or models do.
- Atomic file writing, so an interrupted run never leaves a truncated diagram.
- Publishable config: model paths, model and column exclusions, connection,
  output path, format, and column mode.
- Workbench demo app with the fixture schema used by the test suite.
- Quality tooling: Pest, PHPStan at max with no baseline, and Pint, wired to
  `composer test`, `composer analyse`, and `composer format`.
- CI across PHP 8.2/8.3/8.4, Laravel 11/12, and SQLite, MySQL, PostgreSQL.

[Unreleased]: https://github.com/byrcsc/laravel-cartographer/compare/v1.2.0...HEAD
[1.2.0]: https://github.com/byrcsc/laravel-cartographer/compare/v1.0.0...v1.2.0
[1.0.0]: https://github.com/byrcsc/laravel-cartographer/releases/tag/v1.0.0
