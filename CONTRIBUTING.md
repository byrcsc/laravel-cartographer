# Contributing

Thanks for taking the time. This is a small package, so the process is short.

## Setup

You need PHP 8.3 or newer and Composer.

```bash
git clone https://github.com/byrcsc/laravel-cartographer
cd laravel-cartographer
composer install
```

Then build the demo app the package is developed against:

```bash
composer build
```

That creates a SQLite database and migrates the fixture schema. See
[workbench/README.md](workbench/README.md) for what lives in it and why.

The SVG and PNG export tests need mermaid-cli. It is optional: without it
those tests skip and the rest of the suite runs unchanged.

```bash
npm i -D @mermaid-js/mermaid-cli
```

## The three checks

A pull request needs all three green. CI runs the same commands.

```bash
composer test      # Pest
composer analyse   # PHPStan at max, no baseline
composer format    # Pint
```

`composer format` rewrites files in place. CI runs it with `--test`, which
fails instead of fixing, so run it locally before you push.

PHPStan has no baseline and that is deliberate. If it flags your change, fix
the underlying type rather than suppressing the error.

## Tests

Tests live in `tests/` and run through Orchestra Testbench against the
workbench app. Reach for the existing fixture schema before adding tables of
your own; if your case genuinely is not covered, extend the fixture so every
later test inherits it.

CI runs the suite across PHP 8.3 and 8.4, Laravel 12 and 13, and SQLite,
MySQL and PostgreSQL. Anything touching schema introspection should be assumed
driver specific until it has passed on all three.

To run one file while you work:

```bash
vendor/bin/pest tests/Feature/ErdCommandTest.php
```

## Pull requests

- One concern per pull request.
- Add a test that fails without your change.
- Update the README and the documentation if you changed something they
  describe. The command options, the config keys, and the documented classes
  are public API and covered by semantic versioning. Diagram layout is not:
  see the Versioning section of the README before changing the renderer.

## Bugs and ideas

Bugs with a reproduction go in
[issues](https://github.com/byrcsc/laravel-cartographer/issues). Questions and
ideas go in
[discussions](https://github.com/byrcsc/laravel-cartographer/discussions).
Security problems go to [SECURITY.md](SECURITY.md), never a public issue.
