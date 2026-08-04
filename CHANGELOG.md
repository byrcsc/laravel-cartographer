# Changelog

All notable changes to `byrcsc/laravel-cartographer` are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and the project follows [semantic versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Package scaffold: service provider, publishable config, and a
  `cartographer:erd` command that registers and runs.
- Quality tooling: Pest, PHPStan at max with no baseline, and Pint, wired to
  `composer test`, `composer analyse`, and `composer format`.
- CI across PHP 8.2/8.3/8.4, Laravel 11/12, and SQLite, MySQL, PostgreSQL.
- Workbench demo app with the fixture schema used by the rest of the suite.
