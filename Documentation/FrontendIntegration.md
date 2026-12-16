# Frontend Integration

This extension renders a small AI-origin marker on every content element that is
flagged (`tx_ailabel_origin` = "AI created" or "AI modified") and not yet
reviewed, once its TypoScript is included in your project:

![A text element in the frontend with the heading "Spring Opening Hours"; below it, right-aligned, the marker "AI generated".](Images/frontend-content-element.png)

**Site-Set-based projects** (TYPO3 v13.4+): add `b13/ai-label` to your own
Site Set's `dependencies` in `config.yaml` (for discoverability/settings
merging), **and** explicitly `@import` its TypoScript in your own Set's
`setup.typoscript` - listing a dependency alone does **not** pull in its
TypoScript:

```yaml
# config.yaml
dependencies:
  - b13/ai-label
```

```typoscript
# setup.typoscript
@import 'EXT:ai_label/Configuration/TypoScript/setup.typoscript'
```

**Classic TypoScript template projects**: select "Include static: AI Label"
in the TypoScript template module (Web > Template), or `@import` the same
file directly.

Once included, it hooks into `EXT:fluid_styled_content`'s `lib.contentElement`
via a higher-priority `partialRootPaths` entry (`Configuration/Sets/AiLabel/setup.typoscript`)
that overrides `Partials/DropIn/After/All.html` - an extension point
`EXT:fluid_styled_content` ships intentionally empty for exactly this
purpose, already rendered after every content element's main output by its
`Layouts/Default.html`:

```html
<f:render section="After" optional="true">
    <f:render partial="DropIn/After/All" arguments="{_all}" />
</f:render>
```

This extension's `DropIn/After/All.html` (`Resources/Private/Partials/DropIn/After/All.html`)
just adds one line to that otherwise-empty placeholder:

```html
<f:render partial="AiLabel" arguments="{record: data}" />
```

The `AiLabel` partial (`Resources/Private/Partials/AiLabel.html`):

- Resolves the current record's `AiMetadata` via `<ailabel:recordMetadata>`
  (or, if a `file` argument is passed, e.g. from your own template,
  `<ailabel:fileMetadata>`).
- Renders nothing unless the metadata says so, and the condition differs per
  argument: a `record` has to be flagged **and** not reviewed, a `file` only has
  to be flagged. The automatic integration always passes a `record`; the shipped
  media partial is what passes a `file`, in `overlay` mode.
- Outputs one of eight bundled SVG icons
  (`Resources/Public/Icons/ai_generated_*.svg` / `ai_modified_*.svg` -
  `black`/`white` x plain/`_transparent`, selected via the optional `variant`
  argument) via `f:image` - no image-processing/asset-pipeline
  dependency beyond core Fluid.
- Picks the color like this: a `record` uses `variant`, default `black`. A
  `file` uses the same color as the badge burned into it (see
  [Files / images: watermark settings](#files--images-watermark-settings)):
  the file's own watermark color first, then `variant`, then the global
  `watermarkColor`. A file's color keeps the `_transparent` of the requested
  variant; a project variant of your own (see `iconPath`) is never replaced.
- Ships its own `<f:asset.css>` for the `.b_ai-label`/`.b_ai-label__icon`
  classes, positioned entirely through CSS custom properties
  (`--ai-label-position`, `--ai-label-inset`, `--ai-label-margin`,
  `--ai-label-gridcolumn`, `--ai-label-alignitems`, `--ai-label-zindex`,
  `--ai-label-icon-width`, `--ai-label-icon-height`) - set these on a
  surrounding container in your own CSS to position the marker for a given
  content element/component. `--ai-label-position` and `--ai-label-inset` have no
  fallback, so by default the marker stays in normal flow below the element,
  right-aligned; `overlay` mode is what sets them to put it on the image.

## Overriding the Default Markup/Icons

**Own icon set**: set the extension configuration `iconPath` (default
`EXT:ai_label/Resources/Public/Icons/`) to a public folder of your own. It is the
one setting for both markers - the `AiLabel` partial reads it through
`{ailabel:iconPath()}`, the badge burned into images in `baked` mode reads it
directly. The folder has to contain the same file names as the bundled one:

- `ai_generated_<variant>.svg` / `ai_modified_<variant>.svg` for every `variant`
  your templates pass (default `black`)
- `ai_generated_black.png`, `ai_generated_white.png`, `ai_modified_black.png`,
  `ai_modified_white.png` for `baked` mode

```php
// config/system/settings.php
'EXTENSIONS' => [
    'ai_label' => [
        'iconPath' => 'EXT:my_sitepackage/Resources/Public/AiLabel/',
    ],
],
```

Run `vendor/bin/typo3 ailabel:flushWatermarks` afterwards, see the note in [Marking Images](MarkingImages.md).

**Own markup or positioning**: override the partial with a higher-priority
`partialRootPaths` entry pointing to your own `AiLabel.html` (same filename, same
argument contract - optional `file`, `record`, `variant`):

```typoscript
lib.contentElement {
    partialRootPaths {
        2000 = EXT:my_sitepackage/Resources/Private/Partials/
    }
}
```

## Lower-Level Building Blocks

The automatic rendering above is built entirely on the same public building
blocks documented below - `AiMetadata`, the DataProcessor and the two
ViewHelpers. Use them directly if you need the flag somewhere the automatic
`DropIn/After/All` override doesn't reach (e.g. a custom Layout that doesn't use
`fluid_styled_content`'s `Default` layout, or a per-image marker inside a
gallery).

`AiMetadata` (`B13\AiLabel\Domain\Model\AiMetadata`) exposes:

```php
$aiMetadata->getOrigin(): AiOrigin   // B13\AiLabel\Domain\Enum\AiOrigin: Human|Generated|Manipulated
$aiMetadata->isAiCreated(): bool     // getOrigin() === AiOrigin::Generated
$aiMetadata->isAiModified(): bool    // getOrigin() === AiOrigin::Manipulated
$aiMetadata->isFlagged(): bool       // getOrigin() !== AiOrigin::Human
$aiMetadata->isReviewed(): bool
$aiMetadata->getReviewedBy(): int    // be_users uid, 0 if not reviewed
$aiMetadata->getReviewedTimestamp(): int
```

## Content Elements: DataProcessor

Register `AiLabelProcessor` via TypoScript to make the current content
element's `AiMetadata` available as a Fluid variable (default name
`aiMetadata`, configurable via `as`):

```typoscript
tt_content {
    dataProcessing {
        10 = B13\AiLabel\DataProcessing\AiLabelProcessor
        # or, using the short alias registered in Services.yaml:
        10 = ai-label
        10 {
            as = aiMetadata
        }
    }
}
```

In the template:

```html
<f:if condition="{aiMetadata.flagged}">
    <!-- your own markup, e.g. -->
    <span>AI-assisted content</span>
</f:if>
```

## Content Elements or Any Other Record: ViewHelper

`<ailabel:recordMetadata>` resolves the `AiMetadata` object for any record row
you already have at hand (useful outside of `tt_content`, or wherever wiring
up a DataProcessor isn't practical):

```html
<html xmlns:ailabel="http://typo3.org/ns/B13/AiLabel/ViewHelpers" data-namespace-typo3-fluid="true">

<!-- assign it directly, no f:variable needed -->
<ailabel:recordMetadata record="{data}" as="aiMetadata" />
<f:if condition="{aiMetadata.flagged}">...</f:if>

<!-- or use it inline, e.g. together with f:variable yourself -->
<f:variable name="aiMetadata" value="{ailabel:recordMetadata(record: data)}" />

</html>
```

## Files / Images: ViewHelper

`<ailabel:fileMetadata>` does the same for a FAL file reference (`tx_ailabel_metadata`
lives on `sys_file_metadata`, not on the file reference itself):

```html
<html xmlns:ailabel="http://typo3.org/ns/B13/AiLabel/ViewHelpers" data-namespace-typo3-fluid="true">

<f:for each="{data.image}" as="image">
    <ailabel:fileMetadata fileReference="{image}" as="aiMetadata" />
    <f:if condition="{aiMetadata.flagged}">
        <!-- your own markup -->
    </f:if>
    <f:image image="{image}" />
</f:for>

</html>
```

Both ViewHelpers render nothing themselves when used with `as` - they only
assign the variable. Without `as`, they return the `AiMetadata` object
directly, so they can be used inline as shown above.

## Files / Images: Watermark Settings

`{ailabel:watermark(file: image)}` returns the badge settings of a file exactly
as `baked` mode burns them in - the per-file override from the file's
metadata first, the global extension configuration second:

| Key | Value |
| --- | --- |
| `baked` | `true` if the badge is actually burned into this file's processed images (`baked` mode, ImageMagick, raster image, flagged) |
| `color` | `black` / `white` |
| `position` | `top-left` / `top-right` / `bottom-left` / `bottom-right` |
| `width` | `160` / `80` |
| `variant` | The icon variant for a marker that has to match the badge. Pass the variant your template wants as `variant` - the file's own color still wins, see the `AiLabel` partial above |

The `AiLabel` partial uses it for every `file`. Use it directly when your own
markup has to react to the badge, e.g. a background image whose visible area
depends on the viewport:

```html
<html xmlns:ailabel="http://typo3.org/ns/B13/AiLabel/ViewHelpers" data-namespace-typo3-fluid="true">

<f:variable name="watermark" value="{ailabel:watermark(file: image)}" />
<div class="stage" data-ai-badge="{f:if(condition: watermark.baked, then: watermark.position)}">
    <f:render partial="AiLabel" arguments="{file: image}" />
</div>

</html>
```
