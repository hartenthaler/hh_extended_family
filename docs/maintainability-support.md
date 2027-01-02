# Support-code refactoring (#283, final round)

## Responsibilities

`ExtendedFamilySupport` now contains shared filter, generation, sibling and family
status helpers plus the existing legacy status constants. Its 41 other methods
move to five focused internal classes:

| Class | Responsibility |
| --- | --- |
| `Presentation/RecordLinks` | Viewer-aware names, links, visible GEDCOM and optional Vesta relationship captions |
| `Presentation/PersonEvents` | Event/vital summaries, baptismal fallback, latest facts and request-local place options |
| `Presentation/PersonLabels` | Core relationship labels, family-specific linkage badges, multiple births, age and SOSA labels |
| `Settings/FamilyPartRegistry` | Canonical IDs, default order, generations, reference coefficients and administrative Degrees |
| `Internationalization/FamilyPartLabels` | Extractable family-part, group, coefficient and known-date-range wording |

The module's internal call sites and tests use the responsible classes directly;
the support class is not replaced by a large collection of forwarding wrappers.
The module's webtrees interfaces, routes and result models remain unchanged.

`eventSummary()` separates optional GOV markup from insertion into the core's
existing event HTML. Shared-place lookup uses guard clauses and retains an
already obtained historical result if the optional current hierarchy throws.
The former 122-arm group-name match is partitioned into six ordered, lazy
helpers. The original precedence, fallback values, source texts and contexts
are preserved. Biological full-sibling matching uses explicit guards instead
of one compound condition; the checks retain their original order.

Privacy decisions, name masking, slug-free links for masked spouses, fact/link
visibility, family-specific labels, ordering, cached request-local state and
optional-module failure handling are retained. No translation keys are added,
and the compiled catalogs remain unchanged.

## Measured Qlty comparison

The fresh baseline is commit `f7ff625c5a0948df248fa5f9d29925e100934afb`,
[build 01a2d2af](https://qlty.sh/gh/hartenthaler/projects/hh_extended_family/builds/01a2d2af-0923-726c-aa3a-4539bd7e5eff),
passed in 2m 25s using Qlty CLI 0.683.0. Its downloaded artifacts report
1,411 physical lines, 931 code lines, 61 functions and complexity 118 for the
support file, with two structural findings (file complexity and boolean logic).
The baseline reported a per-file php-codesniffer issue cap; lint totals must not
be interpreted as a complete inventory. No rule, threshold or exclusion was
changed for this refactoring.

The after-analysis is commit `78e7b79284c3aa5a1161969a35c92e6fdb8a588b`,
[build 01a2d3c5](https://qlty.sh/gh/hartenthaler/projects/hh_extended_family/builds/01a2d3c5-89eb-7031-82d2-7503ac810e4d),
passed in 1m 40s using the same Qlty CLI 0.683.0. GitHub reports **No blocking
issues**. Both measurements use downloaded artifacts, not estimates.

| Support file metric | Before | After |
| --- | --- | --- |
| Physical lines | 1,411 | 406 |
| Qlty code lines | 931 | 212 |
| Functions | 61 | 20 |
| Complexity | 118 | 46 |
| Structural/duplication findings across support and extracted files | 2 | 0 |

| Extracted file | Qlty code lines | Functions | Complexity | Structural/duplication findings |
| --- | --- | --- | --- | --- |
| RecordLinks.php | 153 | 12 | 28 | 0 |
| PersonEvents.php | 242 | 13 | 37 | 0 |
| PersonLabels.php | 131 | 11 | 11 | 0 |
| FamilyPartRegistry.php | 127 | 3 | 0 | 0 |
| FamilyPartLabels.php | 402 | 11 | 0 | 0 |

The largest file complexity among all six components is now 46 rather than 118.
Combined complexity is **122 rather than 118**: explicit formatting guards and
ordered label dispatch introduce small decision steps; this is not a reduction
in total measured decisions. Combined code lines rise from 931 to 1,267 with
clearer boundaries, imports and formatting within 120 characters. No forwarding
class, dynamic translation table or extraction workaround hides the moved code.
The outcome is smaller responsibilities and simpler local control flow, not a
claimed performance improvement.

The PR build reports changed-file results; its project-wide issue count must not
be compared with the full baseline's global count. The previously visible file
grade was F. No unmeasured after-letter-grade or updated main project total is
claimed here. Later documentation/catalog-reference-only commits do not change
the measured production code.

## Focused validation and limits

- The existing family-event, preference, translated partner-summary and tooltip
  suites pass on prepared webtrees 2.2.6 and 2.3.0-dev cores. These cover names,
  links, badges, fact privacy, formatted output and moved registry consumers.
- The exported family-event/dialog data matches the saved baseline exactly on
  both cores. A local comparison against the original class also verifies 994
  strict registry, filter and translated-label results per core (English, German,
  Dutch, all known group labels, unknown fallbacks and date-range contexts).
- The focused GOV/place suite passes on both cores without external requests.
- The quick runner passes syntax, extraction and catalog checks; all 980 literal
  translation calls remain extractable and compiled catalog bytes are unchanged.
- No full core-suite sweep, browser run, live-server test, load test or new GEDCOM
  acceptance test was performed for this round.

## Completion boundary

This is the last planned round in #283. Further controller/view simplification,
including `ExtendedFamilyTabModule.php`, grouped reference-person headings and
the remaining GOV hotspot, is deferred to concrete future work. Closing the
issue does not assert that every file is A or every cosmetic warning is fixed.
The previously recorded K01-CHIL-only test mismatch was resolved separately
while consolidating the practical test baseline in #194.
