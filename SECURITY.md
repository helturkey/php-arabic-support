# Security Policy

## Reporting a vulnerability

Please do not open a public issue for security problems. Report them privately through GitHub's "Report a vulnerability" feature on this repository (Security → Advisories). Include a minimal reproduction and the affected version. You should receive a response within a few days.

## Scope

In scope: text-cleaning functions that are documented to remove markup or invisible characters (`clean`, `stripHtml`, `securityClean`, `removeInvisible`, `safeFilename`), crashes or data loss on malformed input, and regular-expression denial of service.

Out of scope: using plain-text results in HTML without escaping them, and the content of user-supplied blocked-word lists. See "HTML cleaning contract" in `docs/en/security-and-patterns.md`.
