# EXT:ai_label

Mark content in TYPO3 as created or modified by AI, keep track of who checked
it, and show a marker to your visitors - so your website meets the disclosure
rules of the EU AI Act.

## What does it do?

Since 2 August 2026, the EU AI Act requires websites to tell their visitors when
certain content was made or altered by AI. This extension gives your editors a
simple way to record that, and takes care of showing the notice on the website.

**For editors**, every page, content element and image gets a new "AI Metadata"
tab with two things to fill in:

- **AI origin** - was this content created by AI from scratch, modified by AI,
  or is no AI involved at all? Everyday helpers such as spell-checking or
  colour correction don't count.
- **Reviewed** - tick this once you have actually read the content and checked
  that it is correct. TYPO3 remembers who reviewed it and when.

Whenever a flagged record is edited again, the review is cleared automatically,
so changed content always gets a fresh pair of eyes before it counts as checked.

**For visitors**, a flagged content element automatically shows a small AI marker
on the published page until it has been reviewed - no template work needed. The icons, wording and
position can all be replaced with your own. Optionally, flagged **images** can
carry the marker themselves, either as a layer drawn over the image or burned
into its pixels so it survives being downloaded - see *Marking images
themselves* below.

**For everyone working in the backend**, flagged records are easy to spot: an
"AI" marker with the review status appears in the List module, the Filelist and
the Page module (for the page itself and for each content element). A dedicated
"AI Label" backend module lists every flagged record across the whole site, so
you can see at a glance what still needs reviewing.

If a flagged file is later replaced or overwritten, editors get a reminder to
check whether the stored AI origin still fits - the old classification was made
for the old file, after all - and any existing review of that file is reset.

## How this helps with the EU AI Act

The relevant rule is **Article 50 of the EU AI Act** (Regulation (EU) 2024/1689),
which applies since **2 August 2026**. It puts two duties on you as the operator
of a website that publishes AI content:

1. **AI-generated or AI-altered images, audio and video** that could pass as
   real ("deepfakes") must be disclosed to the visitor.
2. **AI-generated or AI-altered text on matters of public interest** - politics,
   health, public safety, the environment, consumer protection and similar
   topics relevant to public debate - must be disclosed as well. This one has an
   exception: if a person genuinely reviewed the text for substance and someone
   holds editorial responsibility for publishing it, no public label is required.

In both cases the disclosure has to be **clear, easy to understand, and visible
by the time the visitor first sees the content**. A technical watermark alone is
not enough.

This is what the extension maps onto:

| What the law asks for | How the extension covers it |
| --- | --- |
| Record whether content was generated or manipulated by AI | The **AI origin** field, using the law's own wording |
| Show visitors a clear notice at first sight | The **AI marker**, rendered automatically on flagged content elements that have not been reviewed; flagged files carry their own marker once `imageMarker` is switched on |
| Human review with editorial responsibility (the text exception) | The **Reviewed** checkbox, storing who checked it and when |
| Keep that review meaningful over time | Editing a flagged record **resets** the review automatically |
| Keep an overview of what is published | The **AI Label** backend module, plus the markers in the List, Filelist and Page modules |

Two things worth knowing:

- **Reviewing a record drops its marker.** Article 50(4) allows leaving the label
  off properly reviewed text, and that is what the shipped `AiLabel` partial does:
  a record is marked while it is flagged and not yet reviewed. Showing the label
  anyway is always permitted, so if you would rather mark reviewed content too,
  override the `AiLabel` partial (see *Frontend integration* below).
- **Human review does not remove the duty for images, audio and video, and the
  extension does not make that distinction for you.** The exception in Article
  50(4) covers text only, but the partial decides per *record*, with no CType
  check - so a reviewed, flagged image element renders no marker either. Where
  that duty applies, mark the file itself (*Marking images themselves* below,
  which is flag-only and ignores the review), leave those records unreviewed, or
  override the partial to skip the review condition for the CTypes concerned.

This extension provides the tooling; it cannot make you compliant on its own.
Whether a given piece of content falls under Article 50, and whether your review
process meets the standard the law expects, remains your decision. This document
is not legal advice.

## Requirements

- Extension key: `ai_label`
- Composer package: `b13/ai-label`
- PHP namespace: `B13\AiLabel`
- Compatible with TYPO3 v13.4 and v14.3+

---

## How it works internally

- Adds a `tx_ailabel_origin` select (`No AI involvement` / `AI created` / `AI
  modified`, exclusive - a record is never both) plus a `tx_ailabel_reviewed`
  checkbox to every applicable table (`tt_content`, `pages`, `sys_file_metadata`
  by default - extensible via `ApplicableTablesEvent`). Field names are prefixed
  to avoid colliding with a same-named field from another extension.
- State is stored in a single `tx_ailabel_metadata` JSON column added directly
  to each applicable table's schema - no separate table, no TCA-visible real
  columns for the select/checkbox themselves. Internally the JSON keys stay
  short (`origin`, `reviewed_by`, `reviewed_timestamp`) since that column is
  private to this extension.
- As long as a record is flagged, changing its content resets the review
  state, so an editor has to review it again - unless the same save also
  (re-)ticks "reviewed".
- The "AI Label" backend module (Web menu) and the record/file list markers are
  workspace-aware, resolving records for the currently selected workspace.
- The overview module (and the Page/Layout module's flagged-content badges) is
  permission-aware for non-admin backend users: a record only shows up if its page
  is inside the user's DB mount and readable (`sys_file_metadata`: its file inside a
  mounted file storage/folder and readable), and only links to editing it if it's
  actually editable - the same rules the Web > List/File > Filelist modules already
  apply, just re-checked here since this module queries across the whole site
  directly instead of going through those modules' own listings.
- The two form fields carry TCA `description` texts explaining the Article 50
  duties in plain language, plus a palette description above them
  (`AddAiMetaFieldsToTca`, labels in `locallang_db.xlf`).
- Changing a flagged file's actual content (replacing it, or overwriting its
  contents directly) shows a flash message in the backend reminding the editor
  to double-check whether the stored AI origin is still correct - the origin
  itself isn't touched automatically. If the file had already been reviewed,
  that review is reset (back to "review required"), the same way changing a
  flagged content element's/page's content does.

## Public API for other extensions

Other extensions that generate or edit content with AI (e.g. an AI text/image
generator) can flag a record directly, without going through the backend form,
via `B13\AiLabel\Service\AiLabelApi` (constructor-inject it like any other
service):

```php
final class AiLabelApi
{
    public function aiCreated(string $table, int $uid, ?BackendUserAuthentication $user = null): void;
    public function aiModified(string $table, int $uid, ?BackendUserAuthentication $user = null): void;
    public function aiRemoved(string $table, int $uid, ?BackendUserAuthentication $user = null): void;
    public function aiMetadataUpdate(string $table, int $uid, ?AiMetadata $aiMetadata, ?BackendUserAuthentication $user = null): void;
}
```

```php
$this->aiLabelApi->aiCreated('tt_content', 123);
$this->aiLabelApi->aiModified('tt_content', 123, $someSpecificBackendUser);
$this->aiLabelApi->aiRemoved('tt_content', 123);
```

What this does for you:

- **Writes through a real `DataHandler` run**, not a raw query - the same
  permission checks apply as for any other backend edit (page/table access for
  the given backend user), and the change shows up in that record's history
  (`sys_history`) like a normal edit would.
- **`$user` defaults to `$GLOBALS['BE_USER']`** if not given; if neither is
  available, it throws `\RuntimeException`.
- **`aiCreated()`/`aiModified()` always reset the review state** (`reviewed_by`/
  `reviewedTimestamp` back to "needs review") - every call means the content was
  just (re-)touched by AI, regardless of whether it was reviewed before.
- **The AI origin is exclusive** - a record is either untouched by AI,
  AI-created, or AI-modified, never more than one at once. Calling
  `aiModified()` on a record that was `aiCreated()` replaces the origin, it
  doesn't add to it.
- **`aiRemoved()` clears the flag entirely** - origin back to "no AI
  involvement", not just a boolean toggled off.
- **Throws `\InvalidArgumentException`** if `$table` isn't one of the applicable
  tables (see below) - this API never silently writes `tx_ailabel_metadata` onto
  a table that was never set up to carry it.

`aiMetadataUpdate()` is the lower-level method the three convenience methods
above are built on; use it directly if you've already computed the full
`AiMetadata` state yourself. `$aiMetadata = null` clears the flag, same as
`aiRemoved()` - it stores an empty JSON value rather than SQL `NULL`, since
DataHandler coerces a submitted `null` for a json column into `[]`.

### Registering your own tables

By default, `tt_content`, `pages` and `sys_file_metadata` are applicable (get
the `tx_ailabel_origin`/`tx_ailabel_reviewed` fields, the `tx_ailabel_metadata`
column, and can be used with `AiLabelApi`). To add your own table, listen to
`B13\AiLabel\Event\ApplicableTablesEvent`:

```php
#[AsEventListener]
final class RegisterMyTableForAiLabel
{
    public function __invoke(ApplicableTablesEvent $event): void
    {
        $event->addApplicableTable('tx_myextension_domain_model_something');
    }
}
```

(`removeApplicableTable()` is available too, if you need to opt a default
table back out.)

Run a database compare afterwards, in the Install Tool or with
`bin/typo3 database:updateschema`: the `tx_ailabel_metadata` column is created
from TCA, so a registered table without it breaks with
`Unknown column 'tx_ailabel_metadata'` as soon as anything touches it - saving a
record, listing the table in Web > List, and the AI Label module for every table,
not just the new one. Tables you have not registered are left alone entirely and
need nothing.

### Extending the overview module's record list

`AiMetadataRecordFinder` (used by the overview module and by the flagged-content
badges in the Page/Layout module) dispatches
`B13\AiLabel\Event\AfterRecordIsBuiltEvent` once per flagged record it builds -
listen to it to add or change keys on that record:

```php
#[AsEventListener]
final class AddCustomColumnToAiLabelOverview
{
    public function __invoke(AfterRecordIsBuiltEvent $event): void
    {
        $table = $event->getRecord()['table'];
        $event->setRecordProperty('myCustomColumn', $this->resolveSomething($table, $event->getRow()));
    }
}
```

`getRow()` gives you the raw DB row the record was built from, in case you need
more than what's already in `getRecord()` (which table it's from is in
`getRecord()['table']`).

### Reacting to processed file invalidation

`ProcessedFileInvalidator` (see "baked" mode above) dispatches
`B13\AiLabel\Event\BeforeProcessedFileInvalidatedEvent` once per processed file
variant it actually deletes - listen to it to react to the removal elsewhere,
e.g. purge the same variant from a CDN:

```php
#[AsEventListener]
final class PurgeProcessedFileFromCdn
{
    public function __invoke(BeforeProcessedFileInvalidatedEvent $event): void
    {
        if ($event->processedFilePublicUrl !== null) {
            $this->cdn->purge($event->processedFilePublicUrl);
        }
    }
}
```

## Frontend integration

This extension renders a small AI-origin marker on every content element that is
flagged (`tx_ailabel_origin` = "AI created" or "AI modified") and not yet
reviewed, once its TypoScript is included in your project:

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

### Marking images themselves

By default the marker belongs to the *content element*. A flagged image can also
be marked on the image itself, controlled by one extension configuration setting
(Admin Tools > Settings > Extension Configuration > ai_label > `imageMarker`):

| Value | What happens |
| --- | --- |
| `off` (default) | Nothing changes - only the content element marker. |
| `overlay` | The marker is drawn over the image as a positioned HTML layer. |
| `baked` | The marker is composited into the pixels of the processed image. |

**`overlay`** costs nothing at render time, stays crisp at any size and keeps the
marker's `alt` text, but it is only markup - it is gone the moment the image is
downloaded, hotlinked or shared. It works by overriding
`EXT:fluid_styled_content`'s `Media/Rendering/Image` partial to wrap the image in
`<span class="b_ai-label-image">` and render the `AiLabel` partial inside it,
positioned by the same CSS custom properties as everywhere else (override
`--ai-label-image-inset` to move it). Only flagged images get the wrapper.

> **This only reaches images that `fluid_styled_content` itself renders.** A
> sitepackage with its own media templates - which is most themes - never calls
> that partial, so nothing appears. Such projects should render the marker in
> their own image template instead: wrap the `<img>` in
> `<span class="b_ai-label-image">` and add
> `<f:render partial="AiLabel" arguments="{file: file}" />` next to it.

**`baked`** writes the badge into the image, so the disclosure travels with the
file wherever it ends up. It is implemented as a FAL processor
(`B13\AiLabel\Imaging\AiWatermarkProcessor`) registered ahead of core's
`LocalImageProcessor`, so it runs once per processed variant and the result is
cached like any other processed image. Things to know:

- **The original file is never touched** - only the generated variants under
  `_processed_/`.
- **Requires ImageMagick.** GraphicsMagick's `convert` has no `-composite`
  operator, so sites on GraphicsMagick silently keep the content element marker.
- **SVGs are skipped** (they are never rasterised) as are images narrower than
  160px, where the badge would be unreadable anyway.
- The badge is a constant width and is never enlarged beyond that, so it stays
  a discreet mark rather than growing with the image. Only on images too small
  to carry it does it shrink, to at most a quarter of the image width.
- **Position, color and width are configurable.** Three extension configuration
  settings, `watermarkPosition` (`top-left`/`top-right`/`bottom-left`/
  `bottom-right`, default `bottom-right`), `watermarkColor` (`black`/`white`,
  default `black`) and `watermarkWidth` (`160`/`80`, default `160`), set the
  site-wide defaults - all three match the previous, fixed behaviour unless
  changed. Width is deliberately a fixed choice of two sizes, not a free-form
  number, so an editor can't shrink the badge into illegibility or blow it up
  past its own artwork's resolution. A flagged file's own `sys_file_metadata`
  edit form gets a "Watermark position"/"Watermark color"/"Watermark width"
  override (visible only in `baked` mode) to set a different corner/color/width
  for that one file; leaving any of them at "Inherit global setting" uses the
  site-wide default. The `AiLabel` partial's marker for that file uses the same
  color, so both markers match.
- Only *processed* images are marked - which includes images rendered at their
  own dimensions: `<f:image image="{file}" width="1920" />` on a 1920px wide
  original still gets the badge, even though there is nothing to scale. What is
  served unmarked is a genuinely direct link to the file, e.g. `{file.publicUrl}`
  or a plain `<img src="{f:uri.resource()}" />`, since no processing happens at
  all there.
- **The alt text gets the label, too.** `{ailabel:alt(file: file)}` returns the
  image's alt text with "(AI generated)"/"(AI modified)" (localized, see
  `alt.aiLabel.*` in `locallang.xlf`) appended whenever the image carries the
  badge; an empty alt becomes the label alone. An alt text overridden on the
  file reference is respected. fluid_styled_content's images get this
  automatically through this extension's `Media/Rendering/Image` partial; in
  your own templates, or with b13/picture's `i:image`, use it directly:
  ```html
  <f:image image="{image}" width="800" alt="{ailabel:alt(file: image)}" />
  ```
- Changing a file's AI flag, or its per-file watermark override, flushes that
  file's processed variants, so the change takes effect on the next render. A
  change to one of the *global* defaults does not - see the note below.

> **Flush the processed files after changing a global setting.** FAL caches
> processed images on the original file, the task and its configuration - none of
> which change when you flip `imageMarker`, `watermarkPosition`, `watermarkColor`,
> `watermarkWidth` or `iconPath`, because those live in the extension configuration rather
> than on a record. Variants rendered before the change therefore stay exactly as
> they were: unmarked if you just enabled `baked`, carrying the old corner, colour
> or size if you changed one of those, and - after switching from `baked` to
> `overlay` - carrying a burned-in badge that the new mode renders a *second* time
> on top of.
>
> ```
> vendor/bin/typo3 ailabel:flushWatermarks
> ```
>
> That flushes the processed variants of every AI-flagged file and nothing else;
> they are regenerated on the next render. It works in any mode, which matters
> when you switch *away* from `baked`. Changing an individual file's AI flag or
> its per-file override still flushes that file by itself - this command is only
> for the global settings.
>
> EXT:lowlevel's `cleanup:localprocessedfiles --all` does the job too, but throws
> away every processed image in the installation, flagged or not (`--all` is
> required there: without it the command only clears orphaned records and stubs,
> and leaves exactly the valid, already-rendered variants you need gone).

Both modes are additive to, not a replacement for, the content element marker,
and the two are decided separately: the element marker reads the *record's* own
flag and review state, so a flagged image inside an unflagged or already reviewed
element carries the image marker but no element marker. Images falling into any of
the exclusions above fall back to the element marker alone.

### Overriding the default markup/icons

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

Run `vendor/bin/typo3 ailabel:flushWatermarks` afterwards, see the note above.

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

### Upgrading: flush the processed images once

Images that were already rendered *before* they were flagged - or before
`imageMarker` was switched to `baked` - can carry a leftover FAL record that
keeps them from ever being processed again, so they stay unmarked no matter what
is changed afterwards. This was fixed in the version that introduced this note;
existing installations need one run to clear the records they already have:

```
vendor/bin/typo3 ailabel:flushWatermarks
```

Only relevant for the `baked` image marker mode. The command is safe to run at
any time - it flushes the processed variants of AI-flagged files and nothing
else, and they are regenerated on the next render.

### Upgrading an existing project with manual `AiLabel` calls

If your project already renders an `AiLabel` partial manually per template
(e.g. `<f:render partial="AiLabel" arguments="{record: record}" />` inside
individual content element templates), pulling in this version of the
extension renders it a **second time**, through the new automatic `DropIn/After/All`
hook. To opt out and keep your existing manual calls as the only source,
register your own `partialRootPaths` entry at a higher priority than the
extension's (`1550`, see `Configuration/Sets/AiLabel/setup.typoscript`) with a
copy of `DropIn/After/All.html` that's empty again (i.e. the original
`EXT:fluid_styled_content/Resources/Private/Partials/DropIn/After/All.html`
placeholder, without the added `<f:render partial="AiLabel" .../>` line):

```typoscript
lib.contentElement {
    partialRootPaths {
        2000 = EXT:my_sitepackage/Resources/Private/Partials/
    }
}
```

That's the only change needed - your existing per-template calls keep working
unmodified.

### Lower-level building blocks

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

### Content elements: DataProcessor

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

### Content elements or any other record: ViewHelper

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

### Files / images: ViewHelper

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

### Files / images: watermark settings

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

## Credits

AI Label was created by Achim Fritz and is maintained by
[b13 GmbH](https://b13.com/?utm_source=readme&utm_medium=referral&utm_campaign=ai-label), Stuttgart, Germany.

[Find more TYPO3 extensions we have developed](https://b13.com/typo3-extensions?utm_source=readme&utm_medium=referral&utm_campaign=ai-label)
that help us deliver value in client projects. As part of our work, we focus on
testing and best practices to ensure long-term performance, reliability, and
results in all our code.
