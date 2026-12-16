# Upgrading

## Upgrading: Flush the Processed Images Once

Images that were already rendered *before* they were flagged - or before
`imageMarker` was switched to `baked` - can carry a leftover FAL record that
keeps them from ever being processed again, so they stay unmarked no matter what
is changed afterwards. This was fixed in the version that introduced this note;
existing installations need one run to clear the records they already have:

```bash
vendor/bin/typo3 ailabel:flushWatermarks
```

Only relevant for the `baked` image marker mode. The command is safe to run at
any time - it flushes the processed variants of AI-flagged files and nothing
else, and they are regenerated on the next render.

## Upgrading an Existing Project with Manual `AiLabel` Calls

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
