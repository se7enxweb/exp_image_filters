# Changelog

## 1.0.1

- Updated: a PHP error while looking up the editor's focal point falls back to the alias or default focus instead of
  breaking the conversion.

## 1.0.0

- Added: `geometry/fill=W;H[;fx;fy]`: scale to cover and cut to exactly W x H around the image's focal point, the
  alias's focus or the default focus.
- Added: `geometry/scalemin=W;H` and `geometry/scalemindownonly=W;H`: the shorter side reaches its target.
- Added: `geometry/pad=W;H[;color]` and `geometry/paddownonly=W;H[;color]`: fit and letterbox to exactly W x H with a
  color or transparency.
- Added: `border/frame=N[;color]` and `border/inset=N[;color]`: outside and inside borders that behave the same with
  GD and ImageMagick.
- Added: `filter/sharpen[=strength[;always]]`, by default only after scaling down, and `filter/strip`.
- Added: GD and ImageMagick converters (`expImageFiltersGDFactory`, `expImageFiltersShellFactory`) that keep every
  built-in filter and report the result size of the new filters for on-demand aliases.
- Added: seven example aliases, the template `exp_image_filters/image.tpl`, kernel-free tests and a conversion test
  for both converters.
- Added: the alias preview `exp_image_filters/preview/<node id>` (policy `exp_image_filters/preview`) and its
  request-shield rule.
