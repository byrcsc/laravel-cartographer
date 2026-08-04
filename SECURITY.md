# Security Policy

## Supported versions

Fixes go into the newest release only. To get a fix, upgrade to it.

| Version | Supported |
| --- | --- |
| 1.x | Yes |

## Reporting a vulnerability

Please do not open a public issue.

Report privately through
[GitHub security advisories](https://github.com/byrcsc/laravel-cartographer/security/advisories/new),
or email developer@cloverly.tech.

Include what you did, what happened, and what you expected. A reproduction
against the workbench app is the fastest route to a fix.

This package is maintained by one person, so an acknowledgement may take a few
days. You will get one.

## Scope

Cartographer is a development dependency that reads database structure and
writes a Markdown file. It runs no queries against your rows and adds nothing
browser facing to your application. Reports that involve installing it as a
production dependency, or pointing it at an untrusted database, are still worth
sending: they are in scope even though they sit outside the intended use.
