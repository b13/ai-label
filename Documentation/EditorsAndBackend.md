# Editors and Backend

**For editors**, every page, content element and image gets a new "AI Metadata"
tab with two things to fill in:

- **AI origin** - was this content created by AI from scratch, modified by AI,
  or is no AI involved at all? Everyday helpers such as spell-checking or
  colour correction don't count.
- **Reviewed** - tick this once you have actually read the content and checked
  that it is correct. TYPO3 remembers who reviewed it and when.

Whenever a flagged record is edited again, the review is cleared automatically,
so changed content always gets a fresh pair of eyes before it counts as checked.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="Images/backend-ai-metadata-tab-dark.png">
  <img src="Images/backend-ai-metadata-tab.png" alt="The edit form of the content element &quot;Spring Opening Hours&quot; with the tab &quot;AI Metadata&quot; open: the select &quot;AI origin&quot; set to &quot;AI created&quot;, the toggle &quot;Reviewed&quot;, still off and marked &quot;Not reviewed&quot;, and the explanations of both fields.">
</picture>

**For everyone working in the backend**, flagged records are easy to spot: an
"AI" marker with the review status appears in the List module, the Filelist and
the Page module (for the page itself and for each content element). A dedicated
"AI Label" backend module lists every flagged record across the whole site, so
you can see at a glance what still needs reviewing.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="Images/backend-module-overview-dark.png">
  <img src="Images/backend-module-overview.png" alt="The backend module &quot;AI Label&quot;: counters for flagged, AI created, AI modified and not yet reviewed records, filters, and a table of every flagged page, content element and file with its AI origin and review status.">
</picture>

If a flagged file is later replaced or overwritten, editors get a reminder to
check whether the stored AI origin still fits - the old classification was made
for the old file, after all - and any existing review of that file is reset.

## How It Works Internally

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
