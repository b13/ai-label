# Marking Images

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

![A text-and-media element in the frontend, "A Fresh Look for the Showroom": the image is flagged as AI generated in its file metadata, so the marker "AI generated" sits on its bottom right corner (image marker mode "overlay").](Images/frontend-image-overlay.png)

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
> ```bash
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
