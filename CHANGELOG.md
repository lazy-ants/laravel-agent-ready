# Changelog

## Unreleased

- CI runs the test suite against the lowest supported dependency versions.

## 0.1.0

First release.

- `/llms.txt` route built from config sections and `ProvidesLlmsSections` classes, with `Cache-Control` and `ETag`.
- AI crawler robots.txt policy that merges into an existing file, an optional route and the `agent-ready:robots` command with an atomic `--write`.
- Validated schema.org `Product` JSON-LD: GTIN check digits, offers with decimal-string prices, availability and condition enums, shipping details, return policy, aggregate rating.
- Script-safe JSON encoding and the `<x-agent-ready::product-jsonld>` Blade component.
- `agent-ready:check` command that validates product models in chunks, with table and JSON output.
