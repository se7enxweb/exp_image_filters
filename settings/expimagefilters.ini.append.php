<?php /* #?ini charset="utf-8"?

[FilterSettings]
# geometry/fill keeps the focal point an editor set on the image (the focal point of the image editor of
# Exponential 6, stored with the image) in view. disabled: only the alias's own focus or DefaultFocus.
UseImageFocalPoint=enabled
# The focus of geometry/fill when neither the image nor the alias gives one: x;y as fractions (0 to 1) of the
# width and height. 0.5;0.5 is the center; 0.5;0.33 keeps faces of portrait photos in view more often.
DefaultFocus=0.5;0.5
# The fill color of geometry/pad and geometry/paddownonly when the alias gives none: R;G;B (0 to 255) or
# transparent (PNG, GIF and WebP output only; other formats get white).
PadColor=255;255;255
# The color of border/frame and border/inset when the alias gives none: R;G;B.
BorderColor=255;255;255
# The strength of filter/sharpen when the alias gives none (0.1 to 3). The filter sharpens only an image that
# is smaller than the file it was made from, unless the alias says filter/sharpen=<strength>;always.
SharpenStrength=0.6

*/ ?>
