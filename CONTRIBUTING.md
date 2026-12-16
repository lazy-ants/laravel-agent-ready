# Contributing

Bug reports and pull requests are welcome.

## Setup

```bash
composer install
composer check
```

`composer check` runs Pint (code style), PHPStan at the maximum level with Larastan, and PHPUnit. A pull request needs all three to pass.

## Guidelines

- Every behaviour change comes with a test. A bug fix comes with a regression test that fails without the fix.
- Keep `declare(strict_types=1)` in every file and avoid new runtime dependencies.
- Code must run on PHP 8.2: no typed class constants and no other 8.3+ syntax. CI runs 8.2 to 8.5.
- Validate at the edge. Input that ends up in markup, robots.txt or JSON-LD is rejected, not sanitised silently.
- Format with `composer pint:fix` before committing.

## Reporting a security problem

Please do not open a public issue. See [SECURITY.md](SECURITY.md).
