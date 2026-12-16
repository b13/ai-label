# AI Label for TYPO3—Mark AI Content for the EU AI Act

> 📖 **Full documentation:** [b13.com/typo3-extensions/ai-label/documentation](https://b13.com/typo3-extensions/ai-label/documentation?utm_source=readme&utm_medium=referral&utm_campaign=ai-label)

Mark content in TYPO3 as created or modified by AI, keep track of who checked
it, and show a marker to your visitors - so your website meets the disclosure
rules of the EU AI Act.

Since 2 August 2026, the EU AI Act requires websites to tell their visitors when
certain content was made or altered by AI. This extension gives your editors a
simple way to record that, and takes care of showing the notice on the website.

This extension provides the tooling; it cannot make you compliant on its own.
Whether a given piece of content falls under Article 50, and whether your review
process meets the standard the law expects, remains your decision. This document
is not legal advice.

## Compatibility

TYPO3 v13.4 and v14.3+.

## Installation

```bash
composer require b13/ai-label
```

Then include the TypoScript in your site package, as described in
[Frontend Integration](Documentation/FrontendIntegration.md): listing the site
set `b13/ai-label` as a dependency alone does not pull in its TypoScript.

## Documentation

Read it [on b13.com](https://b13.com/typo3-extensions/ai-label/documentation?utm_source=readme&utm_medium=referral&utm_campaign=ai-label),
or start at [Documentation/Index.md](Documentation/Index.md) in this repository.

| Chapter | What It Covers |
|---|---|
| [Introduction](Documentation/Introduction.md) | What the extension does, requirements |
| [EU AI Act](Documentation/EuAiAct.md) | Article 50 and how the extension maps onto it |
| [Editors and Backend](Documentation/EditorsAndBackend.md) | The AI Metadata tab, the review, backend markers |
| [Frontend Integration](Documentation/FrontendIntegration.md) | TypoScript, the `AiLabel` partial, DataProcessor and ViewHelpers |
| [Marking Images](Documentation/MarkingImages.md) | `overlay` and `baked` image markers |
| [Public API for Extensions](Documentation/PublicApi.md) | `AiLabelApi`, your own tables, events |
| [Upgrading](Documentation/Upgrading.md) | Flushing processed images, manual `AiLabel` calls |

## Credits

AI Label was created by Achim Fritz and is maintained by
[b13 GmbH](https://b13.com/?utm_source=readme&utm_medium=referral&utm_campaign=ai-label), Stuttgart, Germany.

[Find more TYPO3 extensions we have developed](https://b13.com/typo3-extensions?utm_source=readme&utm_medium=referral&utm_campaign=ai-label)
that help us deliver value in client projects. As part of our work, we focus on
testing and best practices to ensure long-term performance, reliability, and
results in all our code.
