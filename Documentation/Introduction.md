# Introduction

Mark content in TYPO3 as created or modified by AI, keep track of who checked
it, and show a marker to your visitors - so your website meets the disclosure
rules of the EU AI Act.

## What Does It Do?

Since 2 August 2026, the EU AI Act requires websites to tell their visitors when
certain content was made or altered by AI. This extension gives your editors a
simple way to record that, and takes care of showing the notice on the website.

**For visitors**, a flagged content element automatically shows a small AI marker
on the published page until it has been reviewed - no template work needed. The icons, wording and
position can all be replaced with your own. Optionally, flagged **images** can
carry the marker themselves, either as a layer drawn over the image or burned
into its pixels so it survives being downloaded - see [Marking Images](MarkingImages.md).

## Requirements

- Extension key: `ai_label`
- Composer package: `b13/ai-label`
- PHP namespace: `B13\AiLabel`
- Compatible with TYPO3 v13.4 and v14.3+
