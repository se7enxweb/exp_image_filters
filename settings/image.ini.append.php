<?php /* #?ini charset="utf-8"?

# exp_image_filters: image alias filters that give exactly the size a design asks for.
#
# The two kernel converters are replaced by subclasses that know nine more filters. Every built-in filter
# (geometry/scale, geometry/scaledownonly, geometry/crop, border, colorspace/gray ...) keeps working as before,
# and the converter order of [ImageConverterSettings] ImageConverters[] is not touched.

[GD]
# The kernel's GD converter plus the extra filters (classes/expimagefiltersgdhandler.php)
Handler=expImageFiltersGDFactory

[ImageMagick]
# The kernel's ImageMagick converter plus the extra filters (classes/expimagefiltersshellhandler.php)
Handler=expImageFiltersShellFactory
# The extra filters. The converter follows the image size and writes exact options for them
# (a fill becomes -resize 1333x750! -crop 800x450+267+0 +repage); the text below is only used when the
# size cannot be followed (a filter before it whose result size is not known, a file the analyzer cannot read).
#
# geometry/fill=W;H[;fx;fy]       scale to cover W x H, cut W x H around the focus: always exactly W x H
Filters[]=geometry/fill=-resize %1x%2^ -gravity center -extent %1x%2 +gravity +repage
# geometry/scalemin=W;H           the shorter side (relative to its target) reaches the target, the other overflows
Filters[]=geometry/scalemin=-resize %1x%2^
# geometry/scalemindownonly=W;H   the same, never enlarging
Filters[]=geometry/scalemindownonly=-resize %1x%2^>
# geometry/pad=W;H[;R;G;B]        fit inside W x H, then fill up to exactly W x H (color or "transparent")
Filters[]=geometry/pad=-resize %1x%2 -background white -gravity center -extent %1x%2 +gravity +repage
# geometry/paddownonly=W;H[;R;G;B] the same, never enlarging (small logos keep their pixels)
Filters[]=geometry/paddownonly=-resize %1x%2> -background white -gravity center -extent %1x%2 +gravity +repage
# border/frame=N[;R;G;B]          a border of N pixels around the image (it grows by 2N)
Filters[]=border/frame=-bordercolor white -border %1x%1
# border/inset=N[;R;G;B]          a border of N pixels drawn inside the image (the size stays)
Filters[]=border/inset=-shave %1x%1 -bordercolor white -border %1x%1
# filter/sharpen[=strength[;always]] sharpen after scaling down (strength 0.1 to 3, see expimagefilters.ini)
Filters[]=filter/sharpen=-unsharp 0x0.75+0.6+0.008
# filter/strip                    drop EXIF, IPTC, XMP, comments and color profiles
Filters[]=filter/strip=-strip

[AliasSettings]
# Example aliases; remove the ones you do not use in settings/override/image.ini.append.php
# (AliasList[] cannot drop single entries: repeat the whole list there, after an empty AliasList[]).
AliasList[]=expif_card
AliasList[]=expif_hero
AliasList[]=expif_square
AliasList[]=expif_cover
AliasList[]=expif_logo
AliasList[]=expif_framed
AliasList[]=expif_matted

# A teaser card: exactly 400 x 300, the editor's focal point (or the center) kept in view
[expif_card]
Reference=reference
Filters[]=geometry/fill=400;300
Filters[]=filter/sharpen
Filters[]=filter/strip

# A wide page header: exactly 1200 x 500; without a focal point on the image the window sits on the upper third
[expif_hero]
Reference=
Filters[]=geometry/fill=1200;500;0.5;0.35
Filters[]=filter/sharpen
Filters[]=filter/strip

# A square avatar or grid tile: exactly 300 x 300
[expif_square]
Reference=reference
Filters[]=geometry/fill=300;300
Filters[]=filter/sharpen=0.8

# A background that has to cover 600 x 600: the shorter side becomes 600 (never enlarged), the other overflows
[expif_cover]
Reference=
Filters[]=geometry/scalemindownonly=600;600
Filters[]=filter/strip

# A logo wall: every logo on an exactly 240 x 160 white tile, never enlarged
[expif_logo]
Reference=
Filters[]=geometry/paddownonly=240;160;255;255;255
Filters[]=filter/strip

# A framed tile: exactly 360 x 240 with a 6 pixel dark frame drawn inside
[expif_framed]
Reference=reference
Filters[]=geometry/fill=360;240
Filters[]=border/inset=6;34;34;34
Filters[]=filter/strip

# A matted print: a 336 x 216 fill plus a 12 pixel white mat around it = exactly 360 x 240
[expif_matted]
Reference=reference
Filters[]=geometry/fill=336;216
Filters[]=border/frame=12;255;255;255
Filters[]=filter/strip

*/ ?>
