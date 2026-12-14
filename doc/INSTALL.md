# Installing exp_image_filters

## Requirements

- Exponential 6.x (6.0.15 or later for the focal point and on-demand sizes), PHP 7.4 to 8.6
- the GD extension of PHP; ImageMagick 6 or 7 (`convert`) for the formats GD cannot read and for
  `filter/strip` of real metadata

## 1. Get the code

```bash
composer require se7enxweb/exp_image_filters
```

Composer puts it in `extension/exp_image_filters`. Without Composer: clone
<https://github.com/se7enxweb/exp_image_filters> to `extension/exp_image_filters`.

## 2. Activate

`settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_image_filters
```

## 3. Autoloads, caches, workers

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-tag=ini
```

Then reload PHP-FPM. Persistent PHP workers (Velocity and the like) keep the class map they started with: restart
them too, or the `[GD]` and `[ImageMagick]` converters cannot be created there and no alias is made until they are.

## 4. Check

```bash
php tests/run.php                                                       # in extension/exp_image_filters
php bin/php/ezexec.php extension/exp_image_filters/tests/convert.php    # in the site root: both converters
./console exp:image:alias status                                        # the converters the site uses
./console exp:image:alias test --node=<an image node> --alias=expif_card
```

## What the extension changes

Only `image.ini`, from its own settings directory:

- `[GD] Handler=expImageFiltersGDFactory` and `[ImageMagick] Handler=expImageFiltersShellFactory`: the kernel's
  converters with nine more filters; everything else (order, MIME types, quality, the built-in filters) stays;
- nine `[ImageMagick] Filters[]` lines (the fallback command lines);
- seven example aliases in `[AliasSettings] AliasList[]`.

Existing aliases are not touched and do not need to be made again.

## Removing

Use none of the new filters in your aliases any more (an alias with an unknown filter is made without it), remove the
`ActiveExtensions[]` line, regenerate the autoloads, clear the INI cache and reload PHP. To make the affected aliases
again: `./console exp:image:alias regenerate --alias=<names> --all`.
