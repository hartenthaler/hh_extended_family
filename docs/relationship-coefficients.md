# Individual coefficients of relationship (#352)

Status: implemented and functionally accepted by the maintainer after the
`komplex-erweitert.ged` checks and the manual synthetic-GEDCOM checklist.
Closure of #352 is authorised. The small partner-nephew values are explained by
their subgroup; the general 25-/12.5-% reference describes own full-sibling
descendants instead. Large performance tests, broader browser comparisons and
the additional accepted-edit scenario were not part of this acceptance.

The [original Claude handover](planning/relationship-coefficients-handover.md)
is preserved unchanged for traceability. This document records the reviewed
specification and takes precedence where the analysis corrects that handover.
The handover records maintainer approval of D-1 to D-3 on 21 December 2026;
this date is provenance from that document, not independently verified.

## Accepted product decisions

- **D-1:** Display Wright's normalised coefficient of relationship
  `r(x,y) = 2φ(x,y) / sqrt((1+F(x))(1+F(y)))`.
  `φ` is kinship; `F(x) = φ(father(x),mother(x))` and
  `φ(x,x) = (1+F(x))/2`. All are pedigree quantities, not measured DNA sharing.
- **D-2:** Neither `STAT CHALLENGED` nor `STAT DISPROVEN` establishes an eligible
  biological parent link. Explanations use only information visible to the viewer.
- **D-3:** When nonzero, the proband's `F` also appears in the summary, with an
  explanation of the parents' recorded common ancestry.
- Inspect ancestry beyond the displayed family and all display generation limits.
  Use accepted records only. Selected family parts must not change the result.
- Preserve family membership, counts, Degree, SOSA, DNA support and exports.
  Typical block coefficients remain generalisations; highlight individual deviations.
- Offer a separate administrator setting for calculation and display, enabled by
  default. It is independent of the biological-label option: all six combinations
  of the three display modes and label on/off must work. Disabled coefficients must not start their calculation;
  enabled labels can still use phase 1. Enabled coefficients remain visible even
  if biological labels are disabled. Neither option changes DNA-support settings.
  This maintainer clarification supersedes section 6 of the handover.
  Print shows text instead of interactive controls.

The administrator now chooses **always / only when different from the displayed
family-part value / never**. Always remains the default. The conditional option
compares the displayed numerical precision; it suppresses a matching personal
value only if the family-part reference is actually shown. When parameters are
hidden, no reference exists, or the association part has no general reference,
the two enabled modes are equivalent. Unavailable-result notices are retained.
The original saved setting `0` maps to always, `1` to never; `2` adds the
conditional mode. Never still disables calculation independently of blood labels.
The summary F is not compared with the family-part's general r.

## Corrections found during review

### A normalised value is not a guaranteed lower bound

The handover's sentence “Unrecorded ancestry can only increase this value” must
not be shown for `r`. Additional ancestry can increase an endpoint's `F` without
increasing the pair's `φ`; the denominator then grows and `r` decreases.

A small counterexample is included in `tests/pedigree-coefficients.php`.
The independent tabular reference gives unchanged `φ = 0.0625`, but `r` changes
from about 11.7851% to 11.4708% when an omitted parent link is restored.

Use this explanation instead:

> Calculated from the recorded biological parent links available to you.
> Additional or corrected ancestry can change this value.

Founders are assumed unrelated and non-inbred. One unknown parent contributes
zero kinship; the known parent still contributes. This is a modelling convention,
not evidence that the actual ancestors were unrelated. A completed calculation
means completed for the supplied graph, not a historically complete pedigree.
Never equate unavailable, ambiguous or interrupted computation with zero.

### Linear memory does not imply linear running time

The Meuwissen–Luo paper describes a linear-memory method, not a general linear-time
guarantee for arbitrary pedigrees. Do not promise this complexity or identify an
implementation as that algorithm without actually implementing and verifying it.

The first calculation kernel uses memoised kinship dependencies. It expands
only the pairs needed by a query and includes the endpoints' inbreeding in the
same recurrence. It is an independently testable baseline, not the completed
tree-wide performance solution. Pair storage can still grow quadratically.

### Explanations must not redefine the calculation

The numerical result does not depend on enumerating paths. Only branch pairs
whose intermediate individuals do not overlap form valid Wright paths.
“Nearest common ancestors” is a short display summary; it must not discard
additional valid contributions from more distant common ancestors reached by
other branches. Deduplicate identical branch pairs. Label a truncated list as
partial; never imply that its sum is the complete kinship coefficient.
The 64-path explanation limit must not truncate the numerical calculation.

### Parent roles and protected records

Resolve HUSB and WIFE roles independently of sex. A single-parent adoption must
not discard a separately established biological link to the other parent.
Explicit `_FREL`/`_MREL` values and family-scoped ADOP statements need a shared,
conservative resolver. Do not infer birth for the other parent solely from an
ADOP HUSB/WIFE statement when the remaining assignment is unspecified.

More than one distinct eligible parent for one role is ambiguous, not a choice
of the first family and not an additional genetic parent. Duplicate references
to the same parent are deduplicated. An ambiguous role makes dependent results
incomplete; no precise percentage is presented. Cycles invalidate the affected
individuals and descendants, while unrelated acyclic components remain usable.

Previously, `VisibleBiologicalParents` excluded whole families when a single-parent
adoption produced mixed parentage. It now delegates to `BiologicalParentResolver`,
using `ChildParentage::resolveRoles()` for evidence per parent. Phase-1 labels,
DNA ancestry paths and coefficients share that source. `ParentChildRelation`
continues to describe visible relationships for display labels, with its own
purpose; a displayable adoption label is not itself biological evidence.
Unaccepted fact/record additions are ignored; accepted facts pending deletion
remain part of the accepted pedigree until approval.

### Privacy, index and caching

Initial integration uses request-local state per tree, viewer and proband.
There is no cross-user persistent cache in the first implementation. In
particular, an access-level-only key is unsafe for relationship-limited and
user-specific privacy. Hidden records, facts, names and parent roles cannot
influence coefficients, warnings, common-ancestor counts or paths.

Bulk GEDCOM/link reads can identify candidates; they cannot replace webtrees
permission checks. Do not scan/load every individual merely to prepare one page.
Begin with the union of the displayed endpoints' accessible ancestor closures,
without an arbitrary generation cap. Evaluate a persistent whole-tree index only
after profiling and proving viewer isolation and invalidation on accepted edits,
imports, record deletion, tree settings, user permissions and module settings.
The change table alone is not yet a verified complete invalidation stamp.

## Calculation contract and resource bounds

The numerical kernel accepts an already authorised parent graph, not GEDCOM or
database records. Declared unknown parents are `null`; referenced people must
exist in that graph. It returns a typed result with either `r`, `φ`, both `F`
values, or a reason for no value. It does not expose UI strings or hidden data.

Topological indexing is independent of birth dates and source order. The
memoised dependencies are evaluated iteratively, so a deep pedigree does not
require a deep PHP call stack. Per-instance limits cover memoised pairs,
elapsed calculation time and additional PHP memory. Never publish a partial sum
as a complete coefficient. Repeated boxes share a single request service.

The handover's 10-second index build and 2,000,000 PHP memo pairs are proposals,
not accepted production defaults: PHP array overhead makes pair counts alone an
insufficient memory bound. Final budgets require measurements under #216 and
#339, following the [test guide](testing.md). No large benchmark is needed during this planning/foundation step.
The kernel's provisional defaults are 100,000 memo/stack pairs, one second of
accumulated active calculation time and 16 MiB additional PHP allocations.
Time spent elsewhere rendering events or places does not consume that budget.
The lazy authorised ancestor closure uses at most 10,000 people, two seconds
and 32 MiB additional allocations; incomplete frontier nodes propagate an
unavailable state only to dependent results. The explanation is separately
bounded by 64 displayed paths, 8,192 work items, a queue of 2,048, 0.25 seconds
and 16 MiB. All stages stop when PHP's configured memory limit has less than
16 MiB headroom. There is no generation-depth limit for numerical ancestry.
These are conservative development defaults to review after server testing.

## Presentation specification

Use a locale-aware percentage with three significant digits, and a visible
threshold below 0.001%. The hover/focus explanation names `r`, `φ`, both `F`
values, modelling assumptions and the distinction from DNA confirmation.
Click/tap opens visible common ancestors, distances, individual paths,
contributions and relevant data-quality notes on demand (up to 64 paths).
Unlike the initial handover proposal, path enumeration is not performed for
every badge merely to populate its tooltip. The summary's F link explains the
paths between the proband's parents. Print contains the values as plain text.

When both options are enabled, a complete coefficient supplies the positive
biological-label finding. An interrupted or unavailable computation falls back
to the existing positive-evidence search. With coefficients disabled, phase 1
continues independently; with labels disabled, coefficients still appear.
An absent label never states that someone is unrelated. The DNA-icon option
is independent; it now shares the more precise per-parent ancestry resolver.

## Implementation sequence and acceptance

1. Preserve and review the handover; build the bounded numerical kernel and
   independent small reference cases. No interface or label behaviour change yet.
2. Resolve biological parents per role, including ambiguity, visibility,
   challenged/disproven links and adoption. Reuse it for phase 1 and coefficients;
   verify targeted fixtures on webtrees 2.2 and 2.3.0-dev.
3. Build the request-local ancestor graph and result service. Add budget/fallback
   states, repeat-result reuse and restricted-user tests. Validate the actual
   `komplex-erweitert.ged` references rather than copying expected numbers blindly.
4. Add the option, person badge, explanation dialog, summary `F`, accessible
   controls, print text and literal extractable translations.
5. Compare ordinary and complex pedigrees with an independent tabular algorithm;
   inspect Vesta and GeneWeb implementations before making product comparisons.
   The handover's Vesta commit and GeneWeb claims remain comparison leads until
   checked. Document intentional differences in STAT and parentage policy.
6. Measure realistic page loads and memory; then decide whether a specialised
   linear-memory inbreeding method or persistent indexing is justified. Final
   acceptance includes these performance checks and the maintainer's server test.

Steps 1–4 are implemented, and the maintainer's GEDCOM/server checklist is accepted.
Run `php tests/pedigree-coefficients.php` without
a webtrees installation or database. It checks reference relationships and an
independent small tabular matrix, endpoint inbreeding, source-order independence,
cycles/descendants, ambiguity, unknown references and the three work limits.
The small integration check is
`php -d extension=pdo_sqlite tests/relationship-coefficients.php <webtrees-root>`.
It uses only synthetic records and an isolated in-memory settings database:
per-parent adoption, hidden facts, pending additions, ambiguity, all six
administrator-option combinations, actual badge/modal rendering, summary F,
path contributions and a disabled endpoint. Run against webtrees 2.2 and
2.3.0-dev. The maintainer separately tested the complex GEDCOM and the manual
synthetic checklist successfully. No large load test was run; further comparisons
and measurements in steps 5–6 remain follow-up work under #216/#339 rather
than a claim of completed benchmarks. The additional
[manual and automated synthetic cases](relationship-coefficient-test-cases.md)
include a small importable GEDCOM and expected values. In particular, they
separate own nephews from nephews belonging to a partner's sibling line.

The maintainer also reports Vesta's “Uncorrected CoR” as 0.2% for the tested
couple, consistent at display precision with this module's 0.195%. This is a
limited observed comparison, not evidence that the two definitions always agree.
See the test-status document for provenance and remaining acceptance checks.

## Proposed DNA comparison (#366)

The maintainer proposes comparing a displayed proband–person DNA match with the
genealogy, potentially using a traffic light. This is tracked separately in
[#366](https://github.com/hartenthaler/hh_extended_family/issues/366).
Do not equate normalised `r` with a vendor's measured DNA percentage or cM total.
An expected value alone does not provide a relationship-specific distribution.
Multiple ancestry paths, inbreeding and reporting of fully identical regions
matter. Segment notes may list only selected segments, not a complete total;
overlaps, reciprocal reports and duplicate kits must not be added blindly.

Begin with separately labelled pedigree and measured values, units and sources.
A future model may indicate compatibility or a reason to review, but must also
offer “not assessable”. Do not classify incomplete evidence or unsupported
complex ancestry as red/green. Shared-cM reference ranges cannot simply be
applied to pedigree collapse or endogamy; the reference data, licence, scope and
thresholds require their own review. No traffic-light heuristic is shipped here.

Reference cases from the handover remain part of the acceptance plan:
first/full/half/double-cousin relationships; inbred endpoints and common ancestors;
X119–X127 (`φ=0.21875`, `r≈41.1765%`); X119–X117 (`φ=0.28125`,
`r≈54.5705%`); X119–X121; X119–X129; E3/E4 STAT cases; A4–A5
single-parent adoption; foster/Rada/sealing exclusions; ambiguous roles; cycles;
protected facts/names/ancestors; repeated appearances; resource exhaustion.
These are the handover's reference expectations. The maintainer reports the
complex fixture and the synthetic checklist as correct; this does not assert
that every theoretical comparison or resource-exhaustion scenario was manually
executed. See the test-status document for the precise scope of acceptance.

## Sources

- [Wright's normalised relationship and kinship definitions](https://en.wikipedia.org/wiki/Coefficient_of_relationship).
- [Meuwissen & Luo (1992), Computing inbreeding coefficients in large populations](https://doi.org/10.1186/1297-9686-24-4-305).
- [Sargolzaei, Iwaisaki & Colleau (2005), A fast algorithm for computing inbreeding coefficients in large populations](https://pubmed.ncbi.nlm.nih.gov/16191041/).

The numerical baseline implements the documented kinship recurrence; it does not
claim to implement either of the latter two specialised algorithms.
