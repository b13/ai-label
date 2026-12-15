# AI Label for TYPO3

AI Label marks content in TYPO3 as created or modified by AI, keeps track of who
reviewed it, and shows a marker to your visitors. Editors set the AI origin and
the review on pages, content elements, and images; the extension renders the
marker on the website and resets the review whenever flagged content changes.

## Compatibility

TYPO3 v13.4 and v14.3+.

## Contents

| Chapter | What It Covers |
|---|---|
| [Introduction](Introduction.md) | What the extension does, requirements |
| [EU AI Act](EuAiAct.md) | Article 50, what the law asks for, and how the extension maps onto it |
| [Editors and Backend](EditorsAndBackend.md) | The AI Metadata tab, the review, markers in the backend, how it works internally |
| [Frontend Integration](FrontendIntegration.md) | Including the TypoScript, the `AiLabel` partial, own icons and markup, DataProcessor and ViewHelpers |
| [Marking Images](MarkingImages.md) | The `overlay` and `baked` image markers, watermark settings, flushing processed images |
| [Public API for Extensions](PublicApi.md) | `AiLabelApi`, registering your own tables, events |
| [Upgrading](Upgrading.md) | Flushing processed images once, projects with manual `AiLabel` calls |

## Where to Start

**Want to know what the law requires?** Read [EU AI Act](EuAiAct.md). The
extension provides the tooling; it cannot make you compliant on its own.

**Setting it up for the first time?** Read
[Frontend Integration](FrontendIntegration.md). Listing the site set as a
dependency does not pull in its TypoScript; you have to import it as well.

**Building your own AI extension?** Read
[Public API for Extensions](PublicApi.md) to flag records from your code.
