# EU AI Act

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
  override the `AiLabel` partial (see [Frontend Integration](FrontendIntegration.md)).
- **Human review does not remove the duty for images, audio and video, and the
  extension does not make that distinction for you.** The exception in Article
  50(4) covers text only, but the partial decides per *record*, with no CType
  check - so a reviewed, flagged image element renders no marker either. Where
  that duty applies, mark the file itself ([Marking Images](MarkingImages.md),
  which is flag-only and ignores the review), leave those records unreviewed, or
  override the partial to skip the review condition for the CTypes concerned.

This extension provides the tooling; it cannot make you compliant on its own.
Whether a given piece of content falls under Article 50, and whether your review
process meets the standard the law expects, remains your decision. This document
is not legal advice.
