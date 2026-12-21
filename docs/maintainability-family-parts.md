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
| `ExtendedFamilyPart.php` maintainability | F | Pending cloud analysis |
| Code lines (Qlty LOC) | 501 | Pending cloud analysis |
| File complexity | 184 | Pending cloud analysis |
| Duplication | 0% | Pending cloud analysis |
| Physical lines | 890 | 250 |
| Project maintainability | A | Pending cloud analysis |
| Project code smells | 85 | Pending cloud analysis |
| Project debt ratio | 4.94% | Pending cloud analysis |

The baseline reported that the maximum issue count of 500 was reached for
`ExtendedFamilySupport.php`. Project-wide findings are therefore not a complete
inventory. The targeted family-part metrics remain available. No thresholds,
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

No live-server, browser or load test is claimed. The snapshot comparisons are
small deterministic regression checks, not a new performance benchmark.
