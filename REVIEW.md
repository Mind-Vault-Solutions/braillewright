# How to review a Braillewright pull request

A failure here means a change that reaches TTT staging and then all eight fleet sites and leaves a page that a screen-reader or keyboard user cannot use, that changes a site's look when its settings are at their defaults, or that breaks a page outright. Anything that can cause one of those is Important.

- Back every claim about behavior with a file and a line.
- When a bug is part of a pattern, say so, so every instance gets fixed.
- A new Customizer setting must change nothing at its default; check that the default prints nothing.
- Never accept a claim of WCAG conformance in code, comments, docs or output: describe what was tested and found.
- Minified CSS and JS are built by `tools/build-css.js` and `tools/build-js.js`, never edited by hand; a source change without its rebuilt file is a bug.
- `phpstan-baseline.neon` may only shrink; a new entry there hides a defect.
- A theme asset is enqueued with `braillewright_asset_version()`, never the bare theme version, or browsers keep the old file for years.
- Skip lockfiles, generated files and anything CI already checks (coding standards, spelling, syntax).
- Style and naming are Nits. Report five Nits at most.
