# Family details

An information icon beside a family link in a group heading opens the shared
webtrees dialog. The family link itself still opens the family page. Details are
loaded only when requested and always refer to that particular family record.

The dialog shows the family's visible events, including repeated marriages and
divorces, custom events, and events without dates. Dates and places use the
module's existing place display settings, including the administrator's PLAC
abbreviation preference. Religious marriage types (RELIGIOUS or RELI), including
those attached to generic family events, use the webtrees marriage translation.
Record-maintenance information is not
a family event. The family reference appears once, at the top, linking to the
full family page.

A second section lists the family's children with links and birth dates. The
existing administrator option to use a baptism date when a birth date is missing
also applies here. It is disabled by default; when enabled, the configured CHR or
BAPM priority is respected. The event label identifies a baptism fallback.

Administrators can disable **Show family details in family headings**; this new
option is enabled by default. No icon appears for a family without visible events
or children. The icon is omitted from printed output.

All lists use webtrees access checks, including protected events, child links,
names, and relationship settings. Opening a saved dialog URL repeats the module,
proband, and family checks. Name-only access does not reveal children's dates.
Details remain outside the person boxes and do not change relationship statuses.

## Validation

Run `php tests/family-events.php <webtrees-root> <fixture.json>` with PDO SQLite
enabled. The script uses an isolated in-memory database for preferences, never an
installed tree database. It covers event selection, family-heading integration,
children, baptism settings, and direct-request access checks. Run against both
supported webtrees APIs.

With Playwright installed, run
`node tests/family-events.cjs <webtrees-root> <fixture.json>` for the shared core
AJAX modal, deferred loading, family switching, keyboard access, close controls,
focus restoration, and print visibility. Assets come from the specified webtrees
installation; requests use fixture responses without a running webtrees server.
