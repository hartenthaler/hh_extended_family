# Individual coefficients of relationship (#352)

Status: concept for implementation. Decisions D-1 to D-3 were confirmed by the maintainer on 21 December 2026.

## 1. Goal

For every person who carries the label **Biologically related** / **Also biologically related**, the module computes the pedigree-based coefficient of relationship between the proband and that person. The value takes into account every biological path between the two, including pedigree collapse and inbreeding of common ancestors. The calculation uses the whole tree, not only the people displayed in the extended family.

The value is a statement about the recorded genealogy. It stays separate from DNA support (`DnaSupport`) and from measured DNA sharing.

## 2. Terms and formulas

| Symbol | Name (EN / DE) | Meaning |
|---|---|---|
| `F(x)` | inbreeding coefficient / Inzuchtkoeffizient | probability that the two genes of `x` at a locus are identical by descent; `F(x) = φ(father(x), mother(x))`, 0 if a parent is unknown |
| `φ(x,y)` | kinship coefficient / Verwandtschaftsgrad nach Malécot | probability that a gene drawn at random from `x` and one from `y` are identical by descent; `φ(x,x) = ½ (1 + F(x))` |
| `r(x,y)` | coefficient of relationship (Wright) / Verwandtschaftskoeffizient | `r = 2 φ(x,y) / √((1 + F(x)) (1 + F(y)))` |

Wright's path formula, equivalent to the recursion in section 5:

`φ(x,y) = Σ over all paths x … A … y of (½)^(n+1) · (1 + F(A))`

where `A` is a common ancestor, `n` the number of parent–child steps of the path, and the two branches of a path meet only in `A`.

**(D-1) Displayed value: `r` (Wright).** It is the quantity behind the existing block values (parents 0.5, siblings 0.5, cousins 0.125), and it never exceeds 1. Without inbreeding `r = 2φ`.

The value has a mouse-over (the same content on keyboard focus and tap) with:

- `r` with its name, "Coefficient of relationship (Wright)"
- `φ` (kinship coefficient), `F(proband)` and `F(person)`, each with a one-line explanation
- the nearest common ancestors, each with the distances to proband and person and the number of paths (at most 5 lines; the dialog in section 5.3 has the complete list)
- notes where they apply: challenged or disproven links left out, incomplete calculation, ambiguous parentage
- the sentence: "Calculated from the recorded biological parent links. Unrecorded ancestry can only increase this value."
- a note that GeneWeb shows the kinship coefficient φ, which is half of r when nobody is inbred

## 3. Data basis

### 3.1 Scope

- All individuals and families of the current tree, accepted data only. Pending changes are ignored.
- The calculation is independent of the selected family parts, filters and generation limits of the extended family.

### 3.2 Biological parent links

A parent counts for a child only if the link is biological **for that parent**:

- `FAMC` without `PEDI` or with `PEDI BIRTH`, as today.
- `STAT DISPROVEN`: never counted, in any mode.
- **(D-2)** `STAT CHALLENGED`: not counted, consistent with the phase-1 label. The mouse-over and dialog note that a challenged link was left out when one exists on an ancestor line of either person.
- `PEDI ADOPTED`, `FOSTER`, `RADA`, `SEALING`, `OTHER` and unknown values: not counted.
- Parent-specific statements are evaluated per parent: `_FREL`/`_MREL`, and `ADOP` with `ADOP HUSB`/`WIFE`/`BOTH`. Example: a step-father adoption with `_FREL Adopted` / `_MREL Natural` keeps the mother as a biological parent. Today `ChildParentage::resolve()` returns one type per child-family link and yields `unspecified` in this case. The coefficient needs a per-parent resolver (`resolveFather()`, `resolveMother()` or `resolve(): array{father:string,mother:string}`) that reuses the same rules. Phase 1 (`VisibleBiologicalParents`) should switch to it as well, so the label and the coefficient use the same parents.
- Roles come from `HUSB`/`WIFE`, independent of `SEX`.
- A child may have at most one biological father role and one biological mother role in total. If several families provide different biological parents for the same role, that child's parent links in that role are treated as ambiguous: they are not used, and every result that would depend on them is marked incomplete.

### 3.3 Privacy

The result may only depend on data the current viewer may see.

- Visibility is evaluated with the same rules as `VisibleBiologicalParents`: hidden individuals, hidden families, hidden or confidential `FAMC`/`ADOP` facts and hidden names provide no link. A path through a hidden person or link does not exist for that viewer.
- The detail view lists only visible common ancestors and paths.
- Index and cache are built per tree and access level (visitor, member, editor, manager). If the tree restricts members by relationship (`RELATIONSHIP_PRIVACY`) or uses user-specific restrictions, visibility depends on the user: then the index is built per user or not cached across requests. The implementer checks which webtrees settings make visibility user-specific and documents the choice.

### 3.4 Incomplete data

- Persons without recorded parents are treated as founders with `F = 0`.
- Additional recorded ancestors can only add paths. The value is therefore a lower bound relative to the true pedigree. The tooltip says: "Calculated from the recorded biological parent links. Unrecorded ancestry can only increase this value."
- Cycles in the parent graph (data errors) are detected. Individuals in a cycle and all their descendants receive no value; the dialog names the cycle as the reason.

## 4. Relation to the phase-1 label

- When the calculation completes: `r > 0` shows the label, `r = 0` shows none. The coefficient becomes the single source of the label.
- When a budget is exhausted (section 5.4): the phase-1 search decides the label as today, and no value is shown. The dialog says that the calculation is incomplete.
- No text ever states that someone is unrelated.

## 5. Algorithm

The value is computed recursively. Paths are only enumerated for the explanation in the dialog.

### 5.1 Tree-wide parent index (per tree and access level)

1. Read all `FAMC` links with `PEDI`/`STAT`, `ADOP` facts, and `HUSB`/`WIFE`/`CHIL` with `_FREL`/`_MREL` in bulk queries. Do not load every record as a webtrees object one by one.
2. Resolve biological father and mother per individual (section 3.2) and apply visibility (section 3.3).
3. Topological order (Kahn) with a rank per individual: parents always before children. Detect cycles.
4. Compute `F(x)` for all individuals in topological order with an established linear-time method from animal breeding (Meuwissen & Luo 1992, or Sargolzaei, Iwaisaki & Colleau 2005). GeneWeb uses comparably efficient methods developed with Didier Rémy (INRIA). The implementer cites the chosen method in the code.
5. Store parents, rank and `F` compactly (integer ids instead of XREF strings) in the webtrees cache.

**Cache key:** tree id, access level (or user), index format version and a data stamp that changes with every accepted change and every GEDCOM import. The implementer determines a reliable stamp from the `change` table and the import state and documents it.

### 5.2 Kinship between proband and person

Recursive with memoisation, restricted to the ancestors of both persons:

```
φ(a, a) = ½ (1 + F(a))
φ(a, b) = ½ (φ(a, father(b)) + φ(a, mother(b)))   if rank(b) ≥ rank(a) and a ≠ b
φ(a, b) = φ(b, a)                                  otherwise
missing parent contributes 0
```

The memo is kept per proband and page view, so all displayed persons share the proband's ancestor part. Floating point (IEEE double) is sufficient. Equality tests on results use a tolerance.

### 5.3 Explanation (dialog)

- Common ancestors that are not themselves reached only through another common ancestor on both branches ("nearest common ancestors"), each with distances to proband and person, number of paths and their contribution `(½)^(n+1) (1 + F(A))`.
- At most 64 paths are listed, as in the DNA dialog; the dialog states when the list is cut. The sum of the listed contributions equals `φ` only if the list is complete; otherwise the dialog says so.

### 5.4 Budgets

Budgets protect page load and memory. Proposed values, to be confirmed with measurements under #194:

| Budget | Proposed value | Effect when reached |
|---|---|---|
| Index build time per request (cache miss) | 10 s | no values on this request, label from phase 1 |
| Memoised pairs per page view | 2,000,000 | remaining persons without value |
| Listed paths per dialog | 64 | list cut, noted in the dialog |

Reaching a budget is reported as an incomplete calculation and never as unrelatedness.

## 6. Display

- Badge tooltip and dialog: `r` as a percentage via `I18N::percentage()`, with three significant digits (for example 12.5 %, 41.2 %, 0.0488 %). Values below 0.001 % show "< 0.001 %".
- The block heading and its typical value remain unchanged. If a person's value differs from the block's typical value (for example double first cousins 25 % in the cousins block), the value is emphasised in the box.
- **(D-3)** Summary: if `F(proband) > 0`, the summary shows the proband's inbreeding coefficient with a link to the explanation (parents and their common ancestors).
- Print view: value as text, no dialog.
- Administrator option: "Show coefficients of relationship", default on, effective only when the labels are enabled.

## 7. Comparison with Vesta Extended Relationships

The module `vesta_extended_relationships` (commit `aca66ae`, 5 Dec 2026) serves as a cross-check:

- The chart "Pedigree collapse" (`ExtendedPedigreeChartModule`, kind `collapse`) shows the CoI per ancestor. `Path::coi()` enumerates paths and uses `(½)^(n1+n2+1) · (1 + F(A))`; paths whose intermediate persons overlap are skipped. This matches `F` in section 2.
- The relationship chart in mode 3 shows the "Uncorrected CoR" `Σ (½)^n`, without `(1 + F(A))` and without normalisation by `F(x)`, `F(y)`. It equals `2φ` only when nobody involved is inbred.
- Vesta follows only the first birth family of a person (missing `PEDI` = birth) and does not evaluate `STAT`.

Expected differences, documented in the tests: `STAT DISPROVEN`/`CHALLENGED` links (Vesta counts them), several birth families, and inbred endpoints or common ancestors (X119 – X127: Vesta 43.75 %, here 41.18 %). Path enumeration as in Vesta grows exponentially with pedigree collapse; this module uses it only for the explanation (section 5.3).

## 8. Tests

Fixture `komplex-erweitert.ged` (version 19 Dec 2026). Expected values computed with the rules above:

| Proband – person | φ | r | Note |
|---|---|---|---|
| X116 – X117 | 0.0625 | 12.5 % | first cousins |
| F(X119) | – | 6.25 % | child of first cousins |
| F(X127) | – | 6.25 % | X116 and X121 are first cousins |
| X119 – X127 | 0.21875 | 41.18 % | half-sibling and cousin; both inbred; Vesta uncorrected CoR 43.75 % |
| X119 – X117 | 0.28125 | 54.57 % | mother of an inbred child |
| X119 – X121 | 0.15625 | 30.32 % | adoptive mother counts only as aunt |
| X119 – X129 | 0.125 | 24.25 % | great-grandfather on two lines |
| E3 – E7 | 0 | – | `STAT DISPROVEN`, no label |
| E4 – E7 | 0 | – | `STAT CHALLENGED` (D-2), no label |
| E3 – E5 | 0.25 | 50 % | `STAT PROVEN` |
| A4 – A5 | 0.125 | 25 % | half-siblings through the mother; step-father adoption |
| B6 – B3, C4 – C3, D3 – D8, F3 – F2 | 0 | – | foster, rada, sealing, step-mother adoption |

Synthetic cases in addition:

- full siblings 50 %, half-siblings 25 %, double first cousins 25 %, parent–child 50 %, uncle–nephew 25 %
- parent-specific adoption with `_FREL`/`_MREL` and with `ADOP HUSB` only
- two different biological fathers for one child (ambiguous, incomplete)
- cycle in the parent graph
- hidden `FAMC`, confidential `ADOP`, hidden common ancestor: path disappears for visitors, remains for managers
- cache invalidation after an accepted edit
- performance: generated tree with 100,000 individuals, 30 generations and repeated pedigree collapse; measure index build and page view on webtrees 2.2 and 2.3
