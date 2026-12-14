# Security policy

## Reporting a vulnerability

Please report security problems **privately**, not in a public issue:

- GitHub: <https://github.com/se7enxweb/exp_image_filters/security/advisories/new> (private vulnerability report), or
- email: info@se7enx.com, subject starting with `[exp_image_filters security]`.

Include the version, a description, steps to reproduce and the impact you see.

## What happens next

| Step | Target time |
|---|---|
| Acknowledgement of your report | 3 working days |
| First assessment (confirmed or not, severity) | 10 working days |
| Fix released for a confirmed high or critical issue | 30 days |
| Fix released for a confirmed low or medium issue | next regular release, at most 90 days |

A fix is published as a new version (never by changing an existing tag) together with a GitHub security advisory.

## Supported versions

| Version | Security fixes |
|---|---|
| 1.x (latest minor) | Yes |
| Older minors of 1.x | Upgrade to the latest 1.x |

## Scope and design

The extension has no module views, no forms and no endpoints: it runs only inside the image converters, with filter
data from `image.ini` (written by site administrators). Still:

- every filter value is validated (whole numbers 1 to 10000 for sizes, 0 to 255 for colors, 0 to 1 for focus
  points); a filter with unusable data is skipped with a warning, never passed on;
- every ImageMagick argument the extension writes is quoted one by one with `eZSys::escapeShellArgument()`;
- the focal point lookup only reads the database through `eZPersistentObject`, with the file path as a bound value.
