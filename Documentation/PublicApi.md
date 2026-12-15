# Public API for Extensions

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

## Registering Your Own Tables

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

## Extending the Overview Module's Record List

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

## Reacting to Processed File Invalidation

`ProcessedFileInvalidator` (see "baked" mode in [Marking Images](MarkingImages.md)) dispatches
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
