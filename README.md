# Exponential Image Filters (exp_image_filters)

Image aliases that come out at exactly the size the design asks for: a 400 x 300 teaser is 400 x 300 for a
landscape photo, a portrait photo and a tiny logo alike.

The extension adds nine filters to the two image converters of Exponential (GD and ImageMagick). They are written in
`image.ini` like the built-in filters, work the same with both converters, and their result size is known before the
file is made, so on-demand aliases get correct `width` and `height` attributes.

| Filter | What it does | Result size |
|---|---|---|
| `geometry/fill=W;H[;fx;fy]` | scale to cover W x H, cut W x H around the focal point | exactly W x H |
| `geometry/scalemin=W;H` | scale so the shorter side reaches its target; the other side overflows | at least W x H |
| `geometry/scalemindownonly=W;H` | the same, never enlarging | at least W x H, or the original |
| `geometry/pad=W;H[;R;G;B]` | fit inside W x H, fill the rest with a color (or `transparent`) | exactly W x H |
| `geometry/paddownonly=W;H[;R;G;B]` | the same, never enlarging (small logos keep their pixels) | exactly W x H |
| `border/frame=N[;R;G;B]` | a border of N pixels around the image | grows by 2N |
| `border/inset=N[;R;G;B]` | a border of N pixels drawn inside the image | unchanged |
| `filter/sharpen[=strength[;always]]` | light unsharp step after scaling down | unchanged |
| `filter/strip` | drop EXIF, IPTC, XMP, comments and color profiles | unchanged |

`geometry/fill` keeps the **focal point** an editor set on the image (the focal point of Exponential 6 image
attributes) in view. Without one it uses the alias's own focus (`fx;fy`, fractions 0 to 1) or the configured default
(the center).

## What Exponential already does

Check the built-in filters first; many designs need nothing more. `settings/image.ini` of Exponential 6 has:

- `geometry/scale`, `geometry/scaledownonly`: fit inside a box, aspect ratio kept (the default aliases use these);
- `geometry/scalewidth`, `geometry/scaleheight` (and their `downonly` forms): one side exact;
- `geometry/scaleexact`: exact size, **distorted** when the aspect ratio differs;
- `geometry/crop=W;H;X;Y`: a fixed window; with a **focal point** set on the image, the kernel moves every crop
  window onto it (`expImageFocalPoint`), after a scale of known size;
- `border`, `border/color`, `border/width`, `colorspace/gray`, ImageMagick's `resize`, `flatten` and more;
- on-demand aliases (`[AliasSettings] AliasGeneration=on-demand`): sizes computed without converting, the file made
  when the browser asks for it; `./console exp:image:alias` makes, remakes, purges and tests aliases from the
  command line (`test --node=<id> --alias=<name>` shows the size a template gets and makes the file).

What is missing is a cover scale: `geometry/scale` fits inside, so the result is smaller than the box in one
direction, and `geometry/scaleexact` distorts. A fixed `geometry/crop` after `geometry/scalewidth` works only when
every image has the same orientation. The kernel's border filters also behave differently per converter (with GD
`border=W;H` draws nothing and `border/width` works; with ImageMagick `border` works and `border/width` fails), so
this extension adds `border/frame` and `border/inset`, which behave the same on both.

## Install

```bash
composer require se7enxweb/exp_image_filters
```

Then activate it in `settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_image_filters
```

Regenerate the autoloads and clear the caches:

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-tag=ini
```

Restart PHP-FPM (and any persistent PHP workers) so they load the new converter classes. Details:
[doc/INSTALL.md](doc/INSTALL.md).

## Configure

The extension points the `[GD]` and `[ImageMagick]` converters at its own factories (its
`settings/image.ini.append.php`); the converter order stays as it is. Write aliases as usual:

```ini
# settings/override/image.ini.append.php
[AliasSettings]
AliasList[]=teaser

[teaser]
Reference=reference
Filters[]=geometry/fill=400;300
Filters[]=filter/sharpen
Filters[]=filter/strip
```

Defaults (pad color, border color, sharpen strength, default focus, whether the image's focal point is used) are in
`settings/expimagefilters.ini.append.php`. Seven example aliases (`expif_card`, `expif_hero`, `expif_square`,
`expif_cover`, `expif_logo`, `expif_framed`, `expif_matted`) are active; see [doc/USAGE.md](doc/USAGE.md).

## Use in templates

```smarty
{include uri='design:exp_image_filters/image.tpl' attribute=$node.data_map.image alias='expif_card'}
```

renders `<img src="..." width="400" height="300" alt="..." class="expif-image expif-expif_card" loading="lazy">`.
Or use the alias as any other: `{attribute_view_gui attribute=$node.data_map.image image_class='expif_card'}`.

## Alias preview

`/exp_image_filters/preview/<node id>` (in the administration interface) shows the original of an image next to
every alias of the site, with each alias's filters and the exact size a template gets; the files are made on demand
as the page loads. It needs the policy `exp_image_filters/preview` (administrators have it). For request-shield
users, `rules/exp-image-filters.rules` gives the view a budget.

## Test

```bash
php tests/run.php                                                          # no kernel needed
php bin/php/ezexec.php extension/exp_image_filters/tests/convert.php       # both converters, from the site root
```

## Compatibility

| | Supported |
|---|---|
| Exponential | 6.x (focal point and on-demand sizes need 6.0.15) |
| PHP | 7.4 to 8.6 |
| Converters | GD (PHP extension), ImageMagick 6 or 7 (`convert`) |
| Databases | every database the kernel supports (the focal point lookup uses `eZPersistentObject`) |

**Older installs** (4.7, 5.4 legacy): the converters and `image.ini` work the same way, so the filters convert there
too. Those versions have no focal point and no on-demand aliases: `geometry/fill` then uses the alias's focus or the
default, and `filterResultSize()` is simply not called.

## Documentation

- [doc/INSTALL.md](doc/INSTALL.md): installation, activation, removal
- [doc/USAGE.md](doc/USAGE.md): every filter with examples, templates, pitfalls
- [doc/CHANGELOG.md](doc/CHANGELOG.md)
- [SECURITY.md](SECURITY.md), [CONTRIBUTING.md](CONTRIBUTING.md)

## License

GNU General Public License v2.0 or (at your option) any later version. See [LICENSE](LICENSE).
Copyright (C) 1998 - 2026 Exponential Foundation and 7x.
