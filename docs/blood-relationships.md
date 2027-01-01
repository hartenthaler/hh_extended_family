# Individual biological-relationship evidence

## Phase 1

The administrator option **Show established biological relationships** adds a
positive label to person boxes in compact and enriched views, including print,
and to linked people in the godparents/witnesses table. It is enabled by default
and independent of the existing special-label setting. Sex background colors,
family grouping, membership, summary totals, and exports remain unchanged.

A relationship is established from the available genealogical records when the
person and proband have a common biological ancestor, or one descends directly
from the other. The person themselves is included when testing ancestry, so
direct ancestry is covered. A shared descendant does not establish a biological
relationship between that descendant's parents.

The result is based on the recorded genealogy, not an independent verification
of its research sources. Missing PEDI means biological, following the module's
existing convention. Explicit adoptive, foster, Rada, challenged, disproven,
conflicting, and ambiguous assignments do not provide positive evidence.
Parent-specific pedigree/adoption evidence is evaluated separately for HUSB and
WIFE, independently of SEX. An adoption by one parent does not discard an
independently established biological link to the other. Different biological
parents for the same role are ambiguous and that role does not provide evidence.
No negative claim is made.

Only available individuals, names, family records, and child/parent link facts
can support a label. Protected parentage statements are not used to derive a
positive result. A failed, incomplete, or limited search simply yields no label.

Generalized block headings and their typical percentages remain unchanged. A
positive finding in a family part generally described as non-blood-related is
marked **Also biologically related**. Its tooltip says: “This person is also
biologically related to the proband. This additional connection is based on the
recorded family relationships.” The wording identifies an additional biological
connection without referring to an unclear “exception” or general heading (#354).
This is a person-level finding, regardless of which relationship caused the
person to appear in that block. No percentages are calculated in phase 1.

### DNA support: agreed scope

The DNA variant displays a helix icon alongside the genealogical label. The
maintainer has specified the following scope:

- A documented visible autosomal match is required; the proband need not be
  tested when a match between other test people has a genealogical path through
  the proband. A test entry alone is not a match.
- DNA display is restricted to members of the current tree and higher access
  levels. An authenticated visitor is still a visitor. All underlying facts and
  people must also be available under the ordinary webtrees access settings.
- Evaluate documented autosomal matches with the proband and matches between
  other people with a biological path through the proband. Matching people may
  be outside the displayed family. Only people on paths through the proband
  receive icons; alternative paths are still considered when assessing ambiguity.
- Use a double-helix icon with a few discrete brightness levels describing the
  qualitative degree of support, not a numerical identification probability;
  hover, keyboard focus, or click provides further information. Preserve readable
  contrast and offer textual information in addition to brightness.

The [dna4webtrees](https://github.com/thobgg/dna4webtrees) data conventions store tests as
`EVEN / TYPE DNA Test` and matches as `ASSO / RELA DNA` with segment information,
or `FACT / TYPE DNA Match / _ASSO`. Test entries, haplogroups, and match evidence
are distinct. Its `DnaReader` reads both outgoing and incoming matches and its
`Inheritance/Evidence` supports selected parent-child connections from matches;
the latter explicitly distinguishes support from proof and rejects ambiguous
multiple ancestry in its current rules. Extended Family reads the GEDCOM itself;
dna4webtrees does not have to be installed. The reader accepts positive numeric
DNA Match facts with a linked individual, and ASSO/RELA DNA entries with positive
autosomal segment rows (chromosomes 1–22) in CSV, TSV, or GenWiki Markdown notes.
German and English table headers identify chromosome, start, end and cM/size
columns, so intervening RSID columns and trailing SNP counts are supported.
Tables without headers retain the chromosome/start/end/cM column order.
Visible shared NOTE records are supported as well as inline notes. X-only
segments, generic DNA mentions, and haplogroup entries do not establish an
autosomal match. Matches need not be recorded in both directions. Repeated kits,
duplicate facts and reciprocal records for the same endpoint count once.

The original scope was approved on 5 December 2026; the treatment of paths
through an untested proband and the brightness scale were subsequently revised.
Y-DNA, mtDNA,
haplogroup-only entries, and potential connections between people without a
documented match do not contribute to this first DNA implementation.

Retain alternative valid biological paths through common
ancestors, not arbitrary graph connections through partners or shared children.
Do not treat several possible paths for one match as several independent matches.
Duplicate imports, repeat tests, related match endpoints, and overlapping paths
can be correlated. More paths alone must not automatically increase support or
be added as probabilities of correct identification. An explicit DNA match does
not itself establish which intermediate ancestors explain it.

In the details, show the available match endpoints, evidence type, path and
common ancestors, distance to each endpoint, distinct match count, alternative
paths, and the reason for the displayed support level. Avoid numerical confidence
percentages without a validated statistical model. Label the result as DNA
support for a recorded genealogical connection, not proof of every person's
identity. The user-facing term is **DNA-supported connection** (German:
**DNA-gestützte Verbindung**). Hidden evidence must not affect icons, strengths,
totals, or details. No percentage or calibrated statistical confidence is claimed.

#### Brightness rules

The three levels use helix opacity 0.65, 0.82, and 1; text and controls retain
normal contrast. The accessible label and dialog name the level in words.

1. **Light:** the person occurs on at least one valid path for a documented match.
   This also applies when that match has alternative paths bypassing the person,
   or the person is more than three parent-child steps from both endpoints on a path.
2. **Medium:** a possible path places the person at most three steps from a test
   person, but another found path bypasses that person.
3. **Dark:** at least one match has the person on every found path and every such
   occurrence is at most three parent-child steps from at least one test person.
   This is qualitative support, not a calculated probability or proof. Unknown
   relationships may still provide alternatives even if none are recorded.

Grouping is a conservative heuristic using available genealogy, not proof of
statistical independence. Unrecorded pedigree collapse remains possible. Several
paths for one match never count as several matches. When path enumeration is
incomplete, the level still describes the paths found and the dialog warns that
additional paths or matches may be missing. Missing paths or matches never imply
that someone is unrelated. The algorithm does not validate cM ranges against a
specific relationship or independently assess the quality of the reported match.

The dialog explains the actual assessment with the number of matches involving
the person, qualifying matches and qualifying groups. It states why the level
applies and identifies alternative paths, distance from both endpoints, or an
incomplete ancestry search where relevant. These counts use only visible evidence.

`DnaSupport` analyses visible same-tree match pairs once per viewer/proband
instance and reuses the result across boxes and filters. Only displayed people
receive icons; match endpoints and connector people may be outside the displayed
family. The detail action independently checks membership, module settings,
record permissions and whether the requested person is displayed by the module.
It loads the details only on demand. Print output uses descriptive text instead
of an interactive icon. Administrators control the genealogical labels and DNA
helix icons separately. Until a separate DNA preference is saved, the former
shared label setting remains effective for DNA to preserve existing choices.

The following work limits bound CPU, database work and memory: at most 2,000
candidate records, 200 direct match people, 2,000 distinct match pairs, 12 ancestor generations, 4,000
shared parent lookups, 20,000 ancestor paths, 16 paths per ancestor per endpoint,
4,096 queued paths, 256 connections per match and 4,096 connections in total.
The dialog lists at most 64 paths. Reaching a bound is reported as an incomplete
analysis, never as evidence of unrelatedness. This is separate from the existing
bounded yes/no genealogical-label search. Page-load impact must also be assessed
on a running installation under the performance work in #216/#339; see the
[test guide](testing.md#performance-keep-a-modest-explicit-protocol).

When a boundary is reached, the dialog names its type and configured value, for
example the generation depth or number of matches. It explains that the found
connections remain visible but further matches or ancestry paths may be missing.
Only reached boundaries are listed, not counts or details of unavailable records.

Run `php -d extension=pdo_sqlite tests/dna-support.php <webtrees-root> <fixture.json>`
with SQLite enabled, then `node tests/dna-support.cjs <webtrees-root> <fixture.json>`
with Playwright available. Tests exercise direct GEDCOM data without dna4webtrees,
both supported core versions, membership and fact privacy, incoming and duplicate
matches, alternative paths, related endpoints, out-of-family test people,
brightness, keyboard/modal behavior, narrow screens and print.

## Performance and validation

`BloodRelationships` searches both ancestor graphs breadth-first. It reuses
positive/absent-proof results and parent lookups across displayed occurrences
and precomputed filters within one Extended Family instance. There is no global
cache shared between viewers. Disabled labels do not create the search service.

To bound work on very large or malformed pedigrees, searches use at most 128 new
parent lookups and 2,048 node visits per person, and share a 1,000-parent-lookup
budget per instance. A budget-exhausted result is not a statement of unrelatedness.
No maximum genealogical generation is asserted as a complete ancestry search.

Run `php tests/blood-relationships.php <webtrees-root>` against webtrees 2.2 and
2.3. Tests use synthetic records and core fact-permission behavior. They cover
direct and collateral links, half siblings, shared-descendant false positives,
adoption/social and disputed links, privacy, cycles, bounds, exception labels,
administrator visibility, and both box designs. Browser/page-load benchmarking
against a running installation remains follow-up work in #216/#339; the
[test baseline](testing.md) does not claim measured page-load budgets.

## Phase 2

Issue #352 tracks individual coefficients of relationship, including the formula,
multiple ancestry paths, incomplete data, and performance. A pedigree-based
coefficient must remain distinct from explicit DNA confirmation and measured
DNA sharing.

The reviewed [coefficient specification](relationship-coefficients.md) records
the approved formula, per-parent evidence rules, implementation sequence and
corrections to the original handover. The independent administrator option
controls both calculation and display; it does not depend on these labels or
the DNA-icon option. Both functions use the same per-parent evidence resolver.
The interface and the manual complex/synthetic checklist have been accepted by
the maintainer. Additional performance measurements remain separate follow-up work.
