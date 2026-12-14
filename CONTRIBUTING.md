# Contributing to exp_image_filters

Thank you for helping.

## Before you start

- For a bug, open an issue with the version, PHP version, converter (GD or ImageMagick and its version), the alias
  definition, the size of the source image and what you expected.
- For a new filter, open an issue first: filter names and their data are public interface.
- Security problems: never in an issue, see [SECURITY.md](SECURITY.md).

## Working on the code

```bash
git clone https://github.com/se7enxweb/exp_image_filters.git
cd exp_image_filters
php tests/run.php                                   # kernel-free tests
for f in classes/*.php tests/*.php ezinfo.php; do php -l "$f"; done
```

With the extension installed on a test site, run the conversion test from the site root:

```bash
php bin/php/ezexec.php extension/exp_image_filters/tests/convert.php
```

## Rules of the code

- PHP 7.4 syntax as the floor (no `match`, no constructor promotion, no union types, no nullsafe operator); no
  deprecated functions of the newest PHP. Lint with 7.4 and the newest PHP.
- A new filter needs: its size in `expImageFiltersGeometry::resultSize()`, the GD method, the ImageMagick arguments
  (exact form and the INI fallback in `settings/image.ini.append.php`), a line in README.md and doc/USAGE.md, a
  test in tests/run.php and a case in tests/convert.php for both converters.
- GD and ImageMagick must give the same size, and the size `filterResultSize()` reports before converting.
- Class names start with `expImageFilters`; file names are the lower-case class name.

## Commits and pull requests

- One topic per pull request; describe what changed and why.
- Commit titles start with `Added:`, `Updated:`, `Removed:` or `Renamed:`.
- By contributing you agree that your contribution is licensed under GPL-2.0-or-later.
