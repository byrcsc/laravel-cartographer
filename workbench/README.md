# Workbench

A throwaway Laravel app that Cartographer runs against during development. It
exists so the package can be exercised end to end without a host application.

## The loop

Build the app and migrate the fixture schema from clean:

```bash
composer build
```

Run the command against it:

```bash
vendor/bin/testbench cartographer:erd
```

Boot it in a browser if you need to poke at it:

```bash
composer serve
```

`composer build` is destructive by design: it wipes the SQLite database and
re-runs every migration, so the fixture schema is always exactly what the
migrations say it is.

## The fixture schema

The schema is deliberately awkward. Every table exists to make one specific
thing hard, so a change that only works on a tidy schema fails here first.

| Table | What it exercises |
| --- | --- |
| `users` | The ordinary case, plus a unique column on `email` |
| `categories` | Self reference through `parent_id` |
| `posts` | A foreign key named `author_id` rather than `user_id` |
| `comments` | A polymorphic `commentable_type` / `commentable_id` pair |
| `tags`, `post_tag` | A pivot table carrying `sort_order` and `added_by` beyond the two keys |
| `documents` | A UUID primary key instead of an auto incrementing bigint |
| `telemetry_events` | Backs a model whose relation method throws |
| `legacy_audit_log` | A table with no model behind it |

The models add two more cases that never reach the database:

- `BaseModel` is abstract, so discovery must skip it.
- `Telemetry::subject()` throws and `Telemetry::flush()` has a side effect, so
  relation detection must guard every method it invokes.

Anything added here is inherited by every test in the suite, so prefer
extending the fixture over building a private schema inside a test.
