# Practical test baseline (#194)

The aim is a usable regression baseline, not complete coverage. Production
relationship/privacy code is exercised through real core APIs with fictional
records. A running webtrees installation is still needed for final integration
and user acceptance. Passing fixture tests is not a claim that every route,
theme, translation or optional-module combination works.

## Common runner

Development prerequisites: PHP **8.3+** CLI and GNU gettext (`msgfmt`). This is
the runner's requirement, not a change to the module's runtime requirements.
Core runs also require PDO SQLite and a **separate webtrees distribution with
its vendor dependencies**. Use an unpacked official release or the project's
prepared development checkout, not a production installation. No site setup,
GEDCOM import, credentials or genealogy database is needed. The suites initialize
their own core services and, where required, an in-memory SQLite database.

```text
php scripts/test.php
php scripts/test.php --profile=core --core=/path/to/webtrees
php scripts/test.php --profile=core --core=/path/to/webtrees --suite=family-part-preferences
php scripts/test.php --help
```

If needed, enable SQLite with `php -d extension=pdo_sqlite scripts/test.php ...`.
Use `--msgfmt=/path/to/msgfmt` when gettext is not on PATH. Windows paths may be
quoted and may contain spaces. Repeat `--suite` for several focused core suites.

| Profile | Included checks | Required environment |
| --- | --- | --- |
| `quick` (default) | PHP/PHTML syntax; suite inventory; literal translation extraction; every PO's header/format and byte-identical fresh MO compilation; standalone pedigree-coefficient calculations | PHP + gettext |
| `core` | Quick checks, all 25 registered core suites (or explicitly selected ones), translation loader for the supplied core | Above + webtrees/vendor + SQLite |
| Browser checks | Existing scripts listed below; run explicitly when relevant | Node.js, Playwright and its matching Chromium; core assets/rendered fixtures as indicated; `pdfinfo` for PDF test |
| Live acceptance | Normal application routes and permission contexts | Maintainer's test installation |

Each PHP suite runs in a separate process because fixtures use global registries,
synthetic classes and static caches. A failed suite does not prevent the remaining
suites running. A timeout is a failure, never a pass or a silently skipped test.
The default limit is 60 seconds **per child process**; change with `--timeout`.

The runner does not regenerate or modify tracked catalogs or configure the core.
Output is stored under ignored `build/test-results/<timestamp>-<pid>/`, or the
explicit `--output` directory. `results.json` contains the profile, PHP/platform,
core path, timings and pass/fail results; individual logs contain diagnostics.
Exit codes: **0** all requested checks passed, **1** a check failed, **2** invalid
options/missing core prerequisites. Missing gettext is a failed dependency check.
Logs can contain synthetic fixture output; inspect any manually attached output
from a real site before publishing it.

## Coverage inventory

`tests/suites.json` is the runner's authoritative inventory. A PHP script added
to `tests/` must be classified there; the quick profile detects unregistered or
missing suites. The optional GOV-provider contract needs a real external provider
and CFT test fixture path; it is deliberately not included in the default core run.

| Area | Core suites | What remains manual/external |
| --- | --- | --- |
| Privacy and links | `privacy`, `family-status-links`, `tooltip-text`, `privacy-notices` | Actual site roles, tree privacy preferences, optional integrations |
| Family membership and configuration | `calculations`, `family-records`, `family-part-traversal`, `family-part-preferences` | Admin form, immediate/AJAX loading, temporary user selections |
| Parentage and relationship status | `relationship-status`, `disproven-parentage`, `sealing-links`, `rada-labels`, `family-role-loop-labels` | Maintainer's complex GEDCOM cases and ambiguous real data |
| Biological/DNA connections and coefficients | `blood-relationships`, `relationship-coefficients`, `coefficient-synthetic-fixture`, `dna-support`; standalone `pedigree-coefficients` | Real match-note formats, large pedigrees and qualitative explanations |
| Associates and partner networks | `associations`, `association-table`, `partner-network-branches`, `partner-summaries` | Keyboard/pointer use and rendered table sorting |
| Summary, places and details | `generation-timeline`, `summary-presentation`, `gov-places`, `family-events` | External GOV4Webtrees/Vesta, themes, country/place hierarchies |
| Translation handling | `extractable-translations`, `translations`, `partner-summaries`, all catalogs | Linguistic review by native speakers; full UI coverage |

The default PHP fixtures cover webtrees 2.2 and 2.3.0-dev APIs. Run the core
profile once against **each prepared core** for compatibility-sensitive changes;
record the actual core version/commit. The local development baseline was checked
on Windows with PHP 8.4.21; that does not establish support for all PHP/OS versions.
The quick GitHub workflow selects PHP 8.3 and 8.4 on Linux and pins its actions.
It does **not** download a core or certify application/browser compatibility.

For this consolidation, quick completed with 45 successful checks and each core
profile completed with 72, against the prepared 2.2.6 and 2.3.0-dev cores. Missing
gettext and an invalid core path were also checked for nonzero failure exits.
Two stale fixtures were corrected: CHIL without reciprocal FAMC does not prove
biological parentage, and the alternative-DNA-path case now uses one valid
parental family rather than competing parental assignments. The contradiction
case states the conflicting per-parent evidence explicitly. Production behavior
was not changed to make these tests pass. No browser or live load test was run
as part of this consolidation.

## Optional browser regression checks

Existing scripts exercise synthetic HTML, production CSS/JS and core assets,
not an installed application's full request/session workflow. Use their header
commands; record the exact Node, Playwright and browser versions. Do not equate
a screenshot or successful fixture with a live server test.

- `association-table.cjs`: first render `association-table.php <core> <output.html>`;
  checks sorting and keyboard interaction.
- `family-events.cjs`: first run `family-events.php <core> <output.json>`;
  checks the details dialog and interactions.
- `dna-support.cjs`: first run `dna-support.php <core> <output.json>`;
  checks DNA details and support-level presentation.
- `degree-label-layout.cjs` and `person-badge-layout.cjs`: accept an explicit
  Playwright module path and browser executable; check narrow/RTL/badge layouts.
- `print-page-size.cjs`: `node --test tests/print-page-size.cjs`; needs Playwright,
  Chromium and Poppler's `pdfinfo` on PATH. `CHROMIUM_PATH` selects the browser.
  Native print-dialog/printer behavior remains manual (including #233).

These are opt-in regression tools, not part of quick CI. Browser dependencies
are neither installed automatically nor used by the PHP runner.

## Before a release

1. Run quick checks, then core checks on the two prepared supported cores. Keep
   the JSON/logs and record module/core commits, PHP version, date and tester.
   Investigate failures; do not lower assertions or exclude a failing suite just
   to get a green result. Historical refactoring snapshots are comparison evidence,
   not a substitute for repeatable assertions.
2. On the test server, open an ordinary and a complex person as a visitor and a
   member/admin. Verify confidential records, names and facts are not exposed.
3. Check tab loading (immediate/deferred), a filter, the family-part selector,
   one changed/reset administrator setting and a family-details dialog.
4. For touched features, check blood/DNA/coefficient labels, cart/export, print
   preview and one narrow-screen/keyboard/RTL or dark-theme case as relevant.
   Use German/English and one recently changed translation, not every combination.
5. Record what passed and what was not checked in the release/issue. Native
   translation review, provider availability and live site behavior are separate
   acceptance evidence. The maintainer performs final server acceptance.

## Performance: keep a modest, explicit protocol

The runner's durations measure **test execution**, not page-load performance.
This baseline supplies no measured page-load budget and no automatic performance
gate. Larger benchmarks and optimization belong to #216, #226, #339 and #236,
with relevant acceptance evidence recorded there. They do not block closing #194.

For a performance-sensitive change, use one small and one dense test-server
neighborhood first. Compare the same proband/settings/role with the module
disabled, immediate loading and deferred loading. Record initial-page TTFB and
visible/usable content time, then tab click-to-ready and a filter/dialog action.
Deferred loading must report both the initial saving and the later loading cost.
Check that expected relatives and controls are present, not merely that a spinner
has disappeared. Include failures/timeouts rather than dropping them.

Record module/core commits, browser/PHP/database versions, dataset/proband size,
machine, cache policy and optional integrations. Start with one warm-up and three
measured warm runs (report every value and median, **not p95 from three samples**).
Only call a run cold when the caches actually reset are specified. Repeat or
investigate noisy differences. Database/query/memory diagnostics can explain a
slow page but do not replace browser timings. Larger datasets, controlled runners,
statistically useful distributions and regression budgets remain follow-up work.

## Maintenance and completion boundary

For a behavior change, add or update the smallest observable regression case;
keep extraction and native-language grammar concerns distinct. Update this guide
and the suite inventory when prerequisites or coverage change. Keep test records
fictional and external providers stubbed unless a test explicitly documents the
integration. Avoid turning this baseline into a requirement for exhaustive tests
on small reversible changes.

#194 closes with this reproducible PHP baseline, quick CI definition, corrected
stale fixtures, inventory and release/performance checklists. Automated core
environment provisioning, installed-route browser tests, scheduled large-tree
benchmarks, coverage percentages and a full PHP/browser matrix are **not claimed
complete**; they can be added when a concrete change warrants them.
