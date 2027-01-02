# Family-part restructuring (#283)

## Scope

Priority 1 from #283 separates the shared base class by responsibility without
changing the protected helper API used by concrete family parts. Five cohesive
traits retain dispatch on the original family-part object; partnership date
selection is a separate service. The traits are not alternative parentage models.
See [architecture](architecture.md#extendedfamilypart).

The complex functions are simplified as well: half-sibling discovery separates
source-family traversal from candidate selection; great-grandparent branches
share a route table and one reference-person assembly routine; life/sex filtering
uses a separate predicate while retaining sparse entry keys and group order.

Unchanged behavior includes PEDI/STAT interpretation, missing-PEDI defaults,
direct sealing links, strict/relaxed stepparents, visibility decisions, private
relationship placeholders, labels, family/reference-person identities and counts.
Existing subclass overrides still apply. No new translations are required.

## Qlty comparison

The previous cloud result was several weeks old. A fresh baseline analysis was
therefore requested for `7431a9b8ed6ab2302f18d83a9f9b6feaa01211c2`:
[baseline build](https://qlty.sh/gh/hartenthaler/projects/hh_extended_family/builds/01a29ab0-83aa-748d-b14b-103e8204d91a),
passed in 2m 30s using Qlty CLI 0.682.1.

| Metric | Baseline | After restructuring |
| --- | --- | --- |
| Code lines (Qlty LOC) in the base file | 501 | 101 |
| Base-file complexity | 184 | 6 |
| Base-file functions counted by Qlty | 46 | 12 |
| Physical lines in the base file | 904 | 250 |
| Structure findings, including the extracted code | 5 | 0 |
| Combined production-code complexity | 184 | 119 |

The [after build](https://qlty.sh/gh/hartenthaler/projects/hh_extended_family/builds/01a29ab8-1112-77ed-a9d6-39d1b0394bc4)
passed in 1m 21s for `bfc68051d998a51baa009af8982799d4b28fb25d` on
[draft PR #369](https://github.com/hartenthaler/hh_extended_family/pull/369),
using the same Qlty CLI 0.682.1. The downloaded build artifacts, not estimates
from file length, supply these metrics.

| Extracted file | Qlty LOC | Complexity | Structure/duplication findings |
| --- | --- | --- | --- |
| `TraversesParentFamilies.php` | 78 | 12 | 0 |
| `FindsSiblings.php` | 55 | 22 | 0 |
| `FindsStepparents.php` | 63 | 23 | 0 |
| `BuildsAncestorBranches.php` | 82 | 17 | 0 |
| `BuildsFamilyPartGroups.php` | 152 | 32 | 0 |
| `PartnershipChronology.php` | 38 | 7 | 0 |

The five removed findings were file complexity, nesting depth 5, and function
complexities 25 (half siblings), 33 (great-grandparent branches), and 18 (filter).
No structure/duplication finding appears in any new production file or the new
test. Total production LOC increases from 501 to 569 due to explicit component
boundaries and helper methods, while combined complexity falls by about 35%.

The base file's previous letter grade was F. The PR build reports findings and
raw metrics; main-branch grades and project totals require a separate main
analysis. The PR table above is supplemented by the confirmed main results below.
The refreshed main baseline is A, 85 code smells and 4.94% debt, rather than the
older result recorded in #283.

The maintainer subsequently confirmed a successful live-server test and approved
the merge. [PR #369](https://github.com/hartenthaler/hh_extended_family/pull/369)
was merged as `f28782d0bb311cde01da5e1e61cb030eb42b4c6c`.

### Confirmed main result and round completion

After the merge and the pending GOV privacy-notice changes,
[the main build](https://qlty.sh/gh/hartenthaler/projects/hh_extended_family/builds/01a29b93-dd7a-73cf-8d21-37c0d3347206)
passed in 2m 34s for `3393446cd334218da74c1f7d7d89dbeeddc601db`.
Qlty's main dashboard now confirms the letter grades, not just the PR metrics:

| Metric | Baseline main | Final measured main |
| --- | --- | --- |
| `ExtendedFamilyPart.php` maintainability | F | A |
| All six extracted production components | Not separate files | A each |
| Project maintainability | A | A |
| Project code smells | 85 | 81 |
| Technical debt ratio | 4.94% | 3.77% |
| Duplication | 0.6% | 0.6% |
| Complexity / KLOC | 214 | 209 |
| Security | A, no open issues | A, no open issues |

All five original family-part structure findings are absent from this full main
analysis, and the production metrics match the PR build. The net project count
drops by four because the separately committed GOV contract test introduces one
`boolean-logic` finding (`Complex binary expression`) in `tests/privacy-notices.php`.
That test-expression cleanup remains a follow-up; it is not hidden or counted as
an eliminated issue. Existing cosmetic naming/comment/85-character lint warnings
were not pursued.

This round is complete: code merged, successful maintainer server test recorded,
GOV changes committed/pushed in Extended Family, Contextual Family Tree and Legal
Notice, and the final main analysis verified. Subsequent changes to this report
are documentation only and do not alter the measured production code.
At that point [issue #283](https://github.com/hartenthaler/hh_extended_family/issues/283)
remained open for the support class. The later [final support-code round](maintainability-support.md)
records its restructuring, fresh comparison and the agreed completion boundary;
remaining controller/view work is deferred rather than blocking closure indefinitely.

The baseline reported that php-codesniffer exceeded its per-file issue limit of
500 in `ExtendedFamilySupport.php` and dropped that file's php-codesniffer results.
That plugin's project-wide lint inventory is therefore incomplete; the targeted
family-part metrics and Qlty structure results remain available. No thresholds,
lint rules or exclusions were changed to improve the result; 85-character line
warnings were not pursued. Edited code stays within 120 characters.

## Targeted validation

- `tests/family-part-traversal.php`: real core navigation with fictional records;
  direct assertions for parent order, social/sealing separation, full/half siblings,
  strict/relaxed stepparents and date handling. Full group/entry snapshots compare
  72 combinations (six family parts, guest/admin, two step concepts, three filters)
  against the pre-refactoring implementation on each supported core.
- Existing privacy, disproven-parentage and sealing checks pass under webtrees
  2.2.6 and 2.3.0-dev. PHP syntax, whitespace and literal translation extraction pass.
- `tests/relationship-status.php` stops at `K01-CHIL-only` with the actual result
  `["parents","",["unspecified"]]`. This exact failure is reproducible on unchanged
  `7431a9b` under both cores and is not introduced by the restructuring. Later
  assertions in that script were not reached; this is not reported as a passing
  complete relationship-status suite.

The maintainer's successful live-server test is an additional acceptance result;
no automated browser sweep or load test is claimed. The snapshot comparisons
are small deterministic regression checks, not a new performance benchmark.
