# Changelog

## 0.1.1

- Fixed: the groups added to robots.txt let AI agents into paths that the file closes for everybody. A crawler ignores `User-agent: *` once a group names it, and the new groups did not repeat those rules. **If you ran `agent-ready:robots --write` with 0.1.0, delete the generated groups from robots.txt and run the command again**, because groups that are already in the file are kept as they are.
- Fixed: `agent-ready:check` stopped at the first product whose `productSchema()` failed with anything but `InvalidProductSchema`, such as a `null` price. It now reports that product and goes on.
- The README explains how to install the package while it is not on Packagist.
- CI runs the test suite against the lowest supported dependency versions.

## 0.1.0

First release.

- `/llms.txt` route built from config sections and `ProvidesLlmsSections` classes, with `Cache-Control` and `ETag`.
- AI crawler robots.txt policy that merges into an existing file, an optional route and the `agent-ready:robots` command with an atomic `--write`.
- Validated schema.org `Product` JSON-LD: GTIN check digits, offers with decimal-string prices, availability and condition enums, shipping details, return policy, aggregate rating.
- Script-safe JSON encoding and the `<x-agent-ready::product-jsonld>` Blade component.
- `agent-ready:check` command that validates product models in chunks, with table and JSON output.
