# Child-family assignments (#360, #361)

PEDI and STAT labels belong to the family in which a person is displayed. The
module reads the visible FAMC fact for that family. It never borrows a label from
another family if the displayed assignment is absent or protected. Without a
family context, the first accessible child family remains the fallback.

The general proband label row above the parents/siblings blocks has no specific
family context. It therefore shows only person-level labels (such as twin or age
at death) and the existing separate SOSA label, never PEDI or STAT from an arbitrary
parent family. Family-specific notices remain in the summary and contextual entries.

When viewing the child, parent entries carry the visible STAT of the proband's
assignment to that particular family. Thus a challenged assignment is labelled
on both sides when navigating between child and parents. The status is not
borrowed from another origin family or applied to stepparents from another union.

A visible `FAMC:STAT DISPROVEN` excludes that assignment from biological and
social family navigation. This applies in both directions and to derived family
parts, direct-line calculations, SOSA, Degree paths and family-role loops. Such a
link also does not establish shared parenthood in family-status headings. PEDI
values are compared without regard to case; absent PEDI follows the convention
of biological parentage. `CHALLENGED` remains a genealogical assignment and keeps
its label. The stricter existing rules for positively established biological/DNA
evidence remain unchanged: a challenged link is not secure evidence.

The exclusion applies to the assignment, never to the person globally. A child
remains present as the proband or through another valid relationship. The core's
fact-visibility rules apply before interpreting STAT. A hidden statement is not
used to change membership or to disclose the rejection; ordinary core navigation
and the existing birth fallback remain in force.

## Summary

If an affected child or parent is displayed, a separate sentence identifies the
disproven child-family assignment. This also covers a child excluded from the
family parts while its parent is present, and displayed association/network
people who are not counted in the total. If neither side is present, no sentence
is added. The same child-family assignment appears only once per filtered view.

The notice does not add members, alter totals or assert that the people cannot
be related in another way. Persons, families, names and the FAMC/STAT fact must
pass the existing webtrees access checks. Protected names use the existing masked,
slug-free link behavior. A protected record or assignment supplies no notice.

The notice is independent of the administrator's normal summary setting. With
the summary enabled it is one of its sentences; with the summary disabled it
appears as a separate information box. It remains visible when only the proband
is left, in both the tab and print view, without enabling statistics or other
summary content.

## Relationship labels in family-role loops

Role-loop edges retain their parent-to-child direction and the visible relationship
type. Adoption, foster and Rada assignments receive specific labels in both
directions. Missing or biological assignments keep the ordinary parent/child label.
This changes the description of an existing edge, not loop detection or membership.

Visible per-parent `_FREL`/`_MREL` values and adoption events with `ADOP HUSB`,
`WIFE` or `BOTH` are evaluated for the particular parent and family. A single-parent
adoption must not label the other parent as adoptive. Conflicting or unavailable
specific evidence falls back to the generic label. Protected facts or records are
not used for more precise labels; DISPROVEN edges remain excluded.

## Sealing

`PEDI SEALING` identifies a religious family assignment, not biological parentage
or adoption. The direct parents part lists **Sealing parents**; the direct children
part lists **Children linked by sealing**. Both retain the core's Sealing label.
These people remain displayed members, but the sealing-only assignment supplies
no further siblings, grandparents, ancestors, descendants, in-laws, SOSA, Degree
or role-loop descent edges. The general biological/social parent-navigation helper
deliberately excludes sealing parents; only the direct parents part requests them.
Independent
birth/adoption/foster/Rada assignments continue to work normally. Hidden statements
retain the existing core-visibility fallback.

This concerns `PEDI SEALING`. A sealing ordinance recorded as an event does not
cancel a separate `PEDI BIRTH` assignment. See the
[GEDCOM pedigree values](https://gedcom.io/specifications/FamilySearchGEDCOMv7.pdf)
and the [Church's explanation of sealing children to parents](https://www.churchofjesuschrist.org/study/manual/general-handbook/27-temple-ordinances-for-the-living?lang=eng).

## Rada parents and milk siblings

For a visible Rada assignment, the social-parent entries show the core's Rada
label. The person in the family's visible maternal (`WIFE`) role is labelled
**Wet nurse** when her parent-specific relationship is Rada. This is contextual:
she does not receive that label when viewing her biological child's family.

Social-sibling entries identify **Milk brother**, **Milk sister** or **Milk sibling**
when the documented maternal relationships are Rada/birth or Rada/Rada in the same
family. The biological child's view also includes the family's Rada children as
social milk siblings. An adoptive or foster child is not automatically a milk
sibling. Parent-specific adoption statements and protected facts/records prevent
unjustified precision; where only the family-level Rada assignment is established,
the generic Rada label remains. The ordinary special-label setting controls display.

## Focused local checks

`php tests/disproven-parentage.php /path/to/webtrees-with-vendor` uses fictional
records and the existing small core-backed fixture harness without accessing a
database. It checks exclusion in both directions, challenged/lowercase/hidden
statements, independent membership, summary deduplication and Degree/DNA paths.
Run against webtrees 2.2 and 2.3.0-dev. Server rendering is checked separately by
the maintainer with the test GEDCOM; these checks do not claim a browser or load test.

`php tests/family-role-loop-labels.php /path/to/webtrees-with-vendor` checks graph
metadata and both label directions for adoption/foster/Rada, one-parent adoption,
per-parent fields, family scoping and privacy, plus an actual detected loop.

`php tests/sealing-links.php /path/to/webtrees-with-vendor` checks the separate
child group and verifies that the religious assignment is not used as a
genealogical or in-law path.
