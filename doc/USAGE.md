# Using exp_image_filters

All filters are written in an alias group of `image.ini` (in `settings/override/image.ini.append.php` or in your
design extension), one `Filters[]` line each, applied in the order given. Data values are separated by `;`.

## Start with the built-in filters

| Need | Built-in | Note |
|---|---|---|
| fit inside a box | `geometry/scaledownonly=W;H` | smaller than the box in one direction |
| one side exact | `geometry/scalewidth=W`, `geometry/scaleheight=H` | the other side follows the ratio |
| exact size, distortion acceptable | `geometry/scaleexact=W;H` | stretches |
| fixed window | `geometry/crop=W;H;X;Y` | the kernel moves it onto the image's focal point |
| gray | `colorspace/gray` | |

Use the filters below when the result must be an exact size whatever the shape of the source image.

## geometry/fill=W;H[;fx;fy]

Scales so the image covers W x H completely, then cuts W x H out of it. The window is placed around:

1. the focal point an editor set on the image (Exponential 6.0.15 image editor), unless
   `[FilterSettings] UseImageFocalPoint=disabled` in `expimagefilters.ini`;
2. else `fx;fy` from the alias (fractions of width and height, `0.5;0.35` = horizontally centered, upper third);
3. else `[FilterSettings] DefaultFocus` (`0.5;0.5`).

The window never leaves the image: a focal point near an edge puts the window at that edge. The result is always
exactly W x H, so images smaller than that are enlarged; where that would look poor, use `geometry/paddownonly`.

```ini
[teaser]
Reference=reference
Filters[]=geometry/fill=400;300

[hero]
Reference=
Filters[]=geometry/fill=1600;600;0.5;0.35
```

## geometry/scalemin=W;H and geometry/scalemindownonly=W;H

The shorter side (relative to its target) becomes exactly its target, the other side is at least its target. A
4000 x 3000 photo with `600;600` becomes 800 x 600; a 3000 x 4000 one 600 x 800. Use it for CSS backgrounds with
`background-size: cover` and for a later crop of your own. `scalemindownonly` leaves images that are already smaller.

## geometry/pad=W;H[;color] and geometry/paddownonly=W;H[;color]

Fits the image inside W x H and centers it on a canvas of exactly W x H. The color is `R;G;B` (0 to 255) or
`transparent` (PNG, GIF and WebP output; JPEG gets white). Without a color: `[FilterSettings] PadColor`.
`paddownonly` never enlarges, so a 120 x 60 logo sits sharp in the middle of a 240 x 160 tile.

```ini
[logo_tile]
Reference=
MIMEType=image/png
Filters[]=geometry/paddownonly=240;160;transparent
```

## border/frame=N[;R;G;B] and border/inset=N[;R;G;B]

`border/frame` adds N pixels around the image (it grows by 2N in both directions). `border/inset` draws the border
over the outer N pixels, so the size stays as it is (at most a third of the shorter side). Without a color:
`[FilterSettings] BorderColor`. Both behave the same with GD and ImageMagick, unlike the kernel's `border`,
`border/width` and `border/color`, which depend on the converter.

To get an exact size with an outer frame, fill to the size minus 2N:

```ini
[matted]
Filters[]=geometry/fill=336;216
Filters[]=border/frame=12;255;255;255
# exactly 360 x 240
```

## filter/sharpen[=strength[;always]]

A light unsharp step that brings back the crispness lost when scaling down. Strength 0.1 to 3 (default
`[FilterSettings] SharpenStrength=0.6`). It only acts when the image is smaller than the file it was made from;
`filter/sharpen=0.8;always` sharpens regardless. Put it after the geometry filters.

## filter/strip

Removes EXIF (camera, GPS position), IPTC, XMP, comments and color profiles from the alias: smaller files and no
location data leaking from photos. With GD there is nothing to remove (GD never writes metadata). Note: dropping the
color profile of an image in a wide-gamut space can shift its colors; most web images are sRGB.

## Templates

```smarty
{include uri='design:exp_image_filters/image.tpl' attribute=$node.data_map.image alias='expif_card'}
{include uri='design:exp_image_filters/image.tpl' attribute=$node.data_map.image alias='expif_hero' lazy=false() class='hero'}
```

The template writes `width` and `height` from the alias, so the browser reserves the exact space. With on-demand
aliases those are known before the file exists: the file is made when the browser asks for it.

A responsive set from two fills of the same ratio (define `expif_card_2x` with `geometry/fill=800;600`):

```smarty
{def $small = $node.data_map.image.content['expif_card']
     $large = $node.data_map.image.content['expif_card_2x']}
<img src={$small.url|ezroot} srcset="{$small.url|ezroot( 'no' )} 1x, {$large.url|ezroot( 'no' )} 2x"
     width="{$small.width}" height="{$small.height}" alt="{$node.name|wash}" class="expif-image" />
{undef $small $large}
```

## Alias preview

Open `/exp_image_filters/preview/<node id>` in the administration interface: the original (before) and every alias
of the site (after) with its filters and size, the extension's aliases first. `(attribute)/<identifier>` picks
another image attribute of the node. Grant `exp_image_filters/preview` to designers who need it.

## Command line

```bash
./console exp:image:alias test --node=<id> --alias=expif_card              # size a template gets, makes the file
./console exp:image:alias regenerate --alias=expif_card --subtree=2 --all  # after changing an alias
```

## Pitfalls

- **Changing an alias does not change existing files.** Regenerate the alias (above) or purge it so it is made
  again on demand.
- **Persistent PHP workers** keep their class map: restart them after installing, or the converters are missing.
- **The focal point is read per conversion** from the image attribute the file belongs to. A file that belongs to no
  image attribute (a test file, an import) uses the alias focus or the default.
- **Aliases made from another alias** (`Reference=`) get the focal point right when that alias only scales (as
  `reference` does). A reference alias that crops moves the picture, not the stored focal point.
- **A built-in filter after a new one** works on the new size; a filter with unknown result size (ImageMagick
  `resize`) before `geometry/fill` makes the ImageMagick converter use the plain centered form from the INI.
- **Upscaling**: `fill` and `pad` enlarge small images to reach the size; use the `downonly` forms or a
  `geometry/scaledownonly` first where that would look poor.
