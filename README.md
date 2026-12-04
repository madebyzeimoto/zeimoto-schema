# zeimoto Schema

`zeimoto/schema` renders indexable pages as Schema.org JSON-LD. It owns the
supported page graphs, shared website/entity/breadcrumb nodes, FAQ graphs, and
the reusable Schema Type blueprint.

## Installation

Requires PHP 8.5, Kirby 6, and `zeimoto/compute`:

```sh
composer require zeimoto/schema
```

The plugin is harmless when pages are not indexable. It reads the host's
`faqs` structure when present and emits a separate `FAQPage` graph for any
indexable template with populated FAQs.

## Usage

Call the registered snippet from the document head:

```php
<?php snippet("zeimoto/schema"); ?>
```

The host may consume the blueprint with `extends: fields/schema/type`.

## Development

Develop in the plugin's own clone, linked into the kit with `npm run plugins:link`,
and set `ZEIMOTO_KIT_DIR` to the kit root for the formatter launcher. From the kit
root, run:

```sh
node tools/check-style.mjs --plugin site/plugins/zeimoto-schema
ZEIMOTO_TEST_AUTOLOAD="$PWD/vendor/autoload.php" php vendor/bin/phpunit -c site/plugins/zeimoto-schema/phpunit.xml
```

In a standalone checkout, run `composer install` and `composer test` instead.

Panel text lives in `languages/blueprints/en.php`. The contract tests fail when
blueprint text is a literal string or names a key that does not resolve, or when
a toggle's text uses a Kirby core key instead of a plugin key.
