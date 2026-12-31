# laravel-agent-ready

[![CI](https://github.com/lazy-ants/laravel-agent-ready/actions/workflows/ci.yml/badge.svg)](https://github.com/lazy-ants/laravel-agent-ready/actions/workflows/ci.yml)

A Laravel package that helps a store be read by AI shopping agents and search crawlers:

- an `/llms.txt` route built from config and your own classes,
- a robots.txt policy for AI crawlers, merged into the file you already have,
- schema.org `Product` JSON-LD with strict validation and script-safe output,
- an `agent-ready:check` command that validates every product in your database.

It targets Laravel 12 and 13 on PHP 8.2 or newer.

## Install

The package is not on Packagist yet, so add the repository first:

```bash
composer config repositories.laravel-agent-ready vcs https://github.com/lazy-ants/laravel-agent-ready
composer require lazy-ants/laravel-agent-ready:^0.1
php artisan vendor:publish --tag=agent-ready-config
```

The service provider is discovered automatically. `/llms.txt` is served as soon as the package is installed.

## llms.txt

[llms.txt](https://llmstxt.org) is a markdown file that gives language models a short, curated map of a site: an H1 with the name, a blockquote summary and H2 sections with link lists.

```php
// config/agent-ready.php
'store' => [
    'name' => 'Acme Shop',
    'summary' => 'Hand tools and workshop supplies, shipped from Germany.',
],
'llms' => [
    'sections' => [
        ['title' => 'Policies', 'links' => [
            ['title' => 'Returns', 'url' => 'https://shop.example/returns', 'description' => '30 days, free'],
            ['title' => 'Shipping', 'url' => 'https://shop.example/shipping'],
        ]],
    ],
    'providers' => [App\Agents\CategorySections::class],
],
```

Sections that depend on your data come from a class that implements `ProvidesLlmsSections`. It is resolved through the container, so it can take dependencies:

```php
use LazyAnts\AgentReady\Contracts\ProvidesLlmsSections;
use LazyAnts\AgentReady\Llms\{Link, Section};

final class CategorySections implements ProvidesLlmsSections
{
    public function llmsSections(): iterable
    {
        yield new Section('Categories', Category::query()->limit(20)->get()
            ->map(fn (Category $c) => new Link($c->name, route('categories.show', $c)))
            ->all());
    }
}
```

Output:

```markdown
# Acme Shop

> Hand tools and workshop supplies, shipped from Germany.

## Policies

- [Returns](https://shop.example/returns): 30 days, free
- [Shipping](https://shop.example/shipping)
```

Notes:

- Static sections come first, then providers. Sections created with `optional: true` are moved to the end.
- Links must be absolute `http(s)` URLs. Anything else throws, so a bad config fails on the first request instead of publishing a broken file.
- The response is `public`, carries `Cache-Control: max-age` (`llms.max_age`, default 3600 seconds) and a strong `ETag`, and answers `304` to a matching `If-None-Match`. The route has no middleware by default, so it sets no cookies; add some in `llms.middleware` if you need it.
- Change the location with `llms.path`, or switch it off with `llms.enabled`.

## robots.txt for AI crawlers

`RobotsPolicy` writes groups for two kinds of agents:

- **Retrieval agents** fetch a page to answer a user's question. They are allowed, minus the paths in `disallow_paths`.
- **Training agents** collect data for model training. They are blocked unless `allow_training` is `true`.

```bash
php artisan agent-ready:robots            # print the merged file
php artisan agent-ready:robots --write    # replace public/robots.txt atomically
```

Given an existing file with `User-agent: *` / `Disallow: /admin`, `disallow_paths` of `/cart` and `/checkout` and a sitemap, the result is:

```text
User-agent: *
Disallow: /admin

User-agent: ChatGPT-User
Allow: /
Disallow: /cart
Disallow: /checkout
Disallow: /admin

User-agent: OAI-SearchBot
Allow: /
Disallow: /cart
Disallow: /checkout
Disallow: /admin

User-agent: PerplexityBot
Allow: /
Disallow: /cart
Disallow: /checkout
Disallow: /admin

User-agent: GPTBot
Disallow: /

User-agent: Google-Extended
Disallow: /

User-agent: CCBot
Disallow: /

User-agent: Applebot-Extended
Disallow: /

User-agent: Bytespider
Disallow: /

Sitemap: https://shop.example/sitemap.xml
```

Merging rules: your existing lines are kept as they are; an agent that the file already mentions keeps your rules and is not added again; the `Sitemap:` line is added once. Running the merge twice gives the same file.

A crawler that finds a group with its own name ignores `User-agent: *`. That is why every allowed agent also gets a copy of the `Allow` and `Disallow` rules you have for everybody (`/admin` above). Only a block of the whole site (`Disallow: /`) is not copied, because these are the agents you want to let in; remove them from `retrieval_agents` if you do not. The copy is made when the group is added, so after changing the rules under `User-agent: *` in a file written with `--write`, delete the generated groups and run the command again.

If your web server serves `public/robots.txt` directly, use the command. Otherwise remove that file and set `robots.route` to `true` to serve the merged result from Laravel.

**Limits.** The default agent names are examples from public vendor documentation and are not a complete list. Vendors rename and add agents, so check their current documentation and edit `retrieval_agents` and `training_agents`. Robots rules are a request, not access control: crawlers that ignore them are not stopped.

## Product JSON-LD

Implement `ProvidesProductSchema` on the model that you sell:

```php
use LazyAnts\AgentReady\Contracts\ProvidesProductSchema;
use LazyAnts\AgentReady\Schema\{AggregateRating, Availability, ItemCondition, Offer, ProductSchema, ReturnPolicy, ShippingDetails};

class Product extends Model implements ProvidesProductSchema
{
    public function productSchema(): ProductSchema
    {
        return new ProductSchema(
            name: $this->name,
            description: $this->description,
            sku: $this->sku,
            gtin: $this->ean,
            brand: $this->brand?->name,
            images: $this->images->pluck('url')->all(),
            url: route('products.show', $this),
            offers: new Offer(
                price: $this->price,            // "19.99" (string), int or float
                currency: 'EUR',
                availability: $this->stock > 0 ? Availability::InStock : Availability::OutOfStock,
                condition: ItemCondition::New,
                shipping: new ShippingDetails('4.90', 'DE', transitMinDays: 1, transitMaxDays: 3),
                returnPolicy: new ReturnPolicy('DE', days: 30, freeReturns: true),
            ),
            rating: $this->reviews_count > 0 ? new AggregateRating($this->rating, $this->reviews_count) : null,
        );
    }
}
```

Render it in a Blade view:

```blade
<x-agent-ready::product-jsonld :product="$product" />
```

The component accepts a `ProvidesProductSchema` object or a `ProductSchema`. It prints one `<script type="application/ld+json">` element. For the example above the JSON is:

```json
{
    "@context": "https://schema.org",
    "@type": "Product",
    "name": "Claw hammer 500 g",
    "description": "Forged steel head, ash handle.",
    "image": ["https://shop.example/img/ham-500.jpg"],
    "sku": "HAM-500",
    "gtin13": "4006381333931",
    "brand": {"@type": "Brand", "name": "Acme"},
    "url": "https://shop.example/p/ham-500",
    "offers": {
        "@type": "Offer",
        "price": "19.99",
        "priceCurrency": "EUR",
        "availability": "https://schema.org/InStock",
        "itemCondition": "https://schema.org/NewCondition",
        "shippingDetails": {"...": "OfferShippingDetails with rate, destination and delivery time"},
        "hasMerchantReturnPolicy": {"...": "MerchantReturnPolicy with days and fees"}
    },
    "aggregateRating": {"@type": "AggregateRating", "ratingValue": 4.6, "reviewCount": 128, "bestRating": 5, "worstRating": 1}
}
```

(The shipping and return objects are shortened here. The real output spells them out.)

### What is validated

Invalid data throws `InvalidProductSchema` with the field name instead of publishing markup that search engines will ignore:

| Field | Rule |
| --- | --- |
| `name` | Required, valid UTF-8, no control characters |
| `gtin` | 8, 12, 13 or 14 digits with a correct GS1 check digit. Spaces and hyphens are removed. The property (`gtin8` … `gtin14`) follows the length |
| `offers` | At least one `Offer` |
| `price` | Plain decimal, up to 4 places, never negative, no thousands separator or currency symbol. Floats are rounded to two places, so pass a string for other precision. The output is always a string |
| `currency` | Upper-case three letters (format only; the code is not checked against the ISO list) |
| `availability`, `condition` | Enums that map to the schema.org URLs |
| `images`, `url`, `offers.url` | Absolute `http(s)` URLs, at most 20 images |
| `AggregateRating` | Value within `worstRating`..`bestRating`, at least one review. Omit the rating when there are no reviews |
| `ShippingDetails` | Non-negative rate, upper-case ISO 3166-1 alpha-2 country, `0 <= min <= max <= 365` days |
| `ReturnPolicy` | Upper-case country; 1–3650 days when returns are allowed |

An invalid model rendered through the Blade component raises while the view renders, so the page returns an error. Catch it where you want a softer failure, or find the bad products ahead of time with `agent-ready:check`.

### Script-safe output

The JSON is encoded with `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`, so `<`, `>`, `&`, `'` and `"` inside values become `\uXXXX` escapes. A product called `</script><script>alert(1)</script>` cannot close the element. The component prints the string without running it through Blade, so values such as `{{ ... }}` stay literal.

## Checking your catalog

List the models in the config:

```php
'check' => [
    'models' => [App\Models\Product::class],
    'chunk_size' => 500,
],
```

```bash
php artisan agent-ready:check
php artisan agent-ready:check --format=json --limit=200
php artisan agent-ready:check --fail-on-invalid     # exit status 1 if anything is invalid, for CI
```

A product whose `productSchema()` throws anything else, for example a `TypeError` because the price is `null`, is reported as invalid too and does not stop the check.

Rows are read with `chunkById`, so memory use does not grow with the table. `--limit` (default 50) caps the list of problems only; the counts always cover every row. The JSON report has `checked`, `valid`, `invalid`, `truncated`, `models` and `problems`.

## Configuration reference

| Key | Default | Meaning |
| --- | --- | --- |
| `store.name` | `APP_NAME` | H1 of llms.txt |
| `store.summary` | `null` | Blockquote under the H1 |
| `llms.enabled` | `true` | Register the route |
| `llms.path` | `llms.txt` | Route path |
| `llms.middleware` | `[]` | Middleware for the route |
| `llms.max_age` | `3600` | `Cache-Control: max-age` in seconds |
| `llms.content_type` | `text/plain; charset=utf-8` | Content type header |
| `llms.sections` | `[]` | Static sections |
| `llms.providers` | `[]` | Classes implementing `ProvidesLlmsSections` |
| `robots.route` | `false` | Serve the merged robots.txt from Laravel |
| `robots.file` | `public/robots.txt` | File to merge into and write |
| `robots.retrieval_agents` | see config | Agents that are allowed |
| `robots.training_agents` | see config | Agents that are blocked unless `allow_training` |
| `robots.allow_training` | `false` | Allow the training agents too |
| `robots.disallow_paths` | `/cart`, `/checkout`, `/account` | Paths kept from allowed agents |
| `robots.sitemap` | `null` | Absolute sitemap URL |
| `check.models` | `[]` | Models for `agent-ready:check` |
| `check.chunk_size` | `500` | Rows per query |

## Testing and verification

```bash
composer install
composer check      # Pint, PHPStan (max) and PHPUnit
```

What has been verified, and what has not:

- The test suite (200+ tests, in-memory SQLite) and static analysis were run locally on **PHP 8.5** with Laravel 13, and the tests also on Laravel 12.
- PHP 8.2–8.4 and the other combinations in the CI matrix are covered by CI only; they were not run locally.
- A separate CI job installs the lowest dependency versions allowed by `composer.json` (`--prefer-lowest`) on PHP 8.2 and runs the test suite, so the declared lower bounds are exercised, not only the newest releases.
- The formats follow the public documentation for llms.txt, schema.org and Google product structured data. The package has not been tested against live crawlers, agents or search engines, and a valid document does not guarantee a rich result or any agent behaviour.
- To check what a deployed store actually serves, the Go CLI [agent-ready-store](https://github.com/lazy-ants/agent-ready-store) can be pointed at it.

## Security

See [SECURITY.md](SECURITY.md). Contributions are described in [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT © Lazy Ants
