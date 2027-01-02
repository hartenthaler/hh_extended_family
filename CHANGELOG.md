# Change Log

This file records user-visible changes for the **Extended family** module.
The section **After the latest release / Nach dem letzten Release** is a working log for changes that are already merged but not yet released.
It should be reviewed and converted into meaningful GitHub release notes before publishing a new release.
User-visible translation updates must be mentioned in both the changelog and the release notes; purely internal catalog maintenance may be summarized briefly.

## After the latest release / Nach dem letzten Release

- Separate shared support code into focused record-link, event, person-label,
  family-part registry and translation helpers, retaining displayed results and
  webtrees privacy rules (#283).

- Document the practical test baseline and release checks, add a shared PHP test
  runner and quick CI, and refresh outdated regression fixtures (#194).

- Keep saved family-part settings compatible with module updates: preserve custom
  ordering, add new parts and remove obsolete parts and their switches (#215).

- Separate parent and grandparent labels from sibling-group descriptions so
  standalone relationship terms are not inserted into sentences (#375).

- Keep the dedicated Print/PDF report's landscape preference when other modules
  supply ordinary page-size rules, without changing the orientation of other pages
  (#233, #372). Confirmation in the affected print environment is pending.

- Refine Dutch module terminology; thanks to TheDutchJewel (#370).

- Use the common GOV service identity and link its privacy notice to CompGen's privacy policy.

- Restructure shared family-part calculations into focused navigation, chronology
  and group-building components while preserving relationship and privacy rules (#283).

- Complete the Dutch and French translations, with thanks to TheDutchJewel (#367)
  and Fa10175 (#368).
- Clarify French DNA-support explanations, coefficient terminology and special
  family situations; retain GOV4Webtrees as a product name (#368).

## 2.2.6.21 - 2026-12-21

- Add optional individual coefficients of relationship, accounting for multiple
  biological paths and inbreeding, with a separate administrator option for
  always displaying them, displaying them only when different from a visible
  family-part reference, or never calculating/displaying them. Without a reference
  label, the conditional mode displays the value too. Use the same small green
  lettering as the biological-relationship badge. Show explanations and paths on demand,
  print the values, and explain the proband's nonzero inbreeding in the summary.
  Incomplete or ambiguous calculations do not produce a misleading percentage (#352).
  The maintainer accepted the functional complex/synthetic-GEDCOM checklist;
  large performance measurements remain separate follow-up work.
- Localise the typical relationship percentage in family-part headings, including
  the decimal separator and percent format.
- Resolve biological ancestry separately for each parent, retaining a documented
  biological connection to one parent when the other relationship is adoptive.

- Update Dutch relationship labels and translations, thanks to TheDutchJewel (#363, #365).
- Offer optional historical and current GOV hierarchies for person and family
  event details, using GOV4Webtrees and visible GOV identifiers.
  Report the configured GOV service to hh_legal_notice when a compatible provider
  is enabled, including the actual server-side data transfer.
- Match the size of last-residence and last-occupation details to birth and death,
  and identify the partner in parents-in-law group headings as their child.
- Include documented DNA matches between other people when a possible biological
  path passes through the proband, and emphasize close unambiguous paths.

## 2.2.6.20 - 2026-12-19

- Update the Dutch translation, thanks to TheDutchJewel (#359).

- Apply the full person-box layout to sex X, keeping thumbnails and labels inside
  the box in normal and compact views.

- List sealing parents and children in separate groups; do not derive further
  genealogical or in-law paths from religious sealing.

- Identify Rada mothers as wet nurses and relevant siblings as milk siblings,
  including the reciprocal view from a biological child in the same family.

- Identify adoption, foster and Rada relationships on family-role-loop edges in
  both directions, including visible parent-specific adoption assignments.

- Exclude visible disproven parent–child assignments from family navigation and
  relationship calculations while retaining people connected in another way.
  Explain relevant disproven assignments in the summary, or separately when it is
  disabled, respecting privacy (#361).

- Use the displayed family for child pedigree and linkage-status labels when a person
  has several parent families, instead of reusing labels from the first family.
  Show the matching linkage status on parent entries as well, and keep family-specific
  labels out of the general proband heading (#360).

## 2.2.6.19 - 2026-12-09

- Keep long translated person badges fully visible, including alongside SOSA labels,
  by wrapping complete badges and their text in narrow and compact boxes (#357).
- Decode formatted relationship names before tooltip output so soft-hyphen entities are not displayed literally (#355).
- Synchronize Dutch translation updates from TheDutchJewel (#353, #356) and French updates from Fa10175 (#358), including the clarified biological-relationship label.

- Clarify the person label as “Also biologically related” and simplify its tooltip, with updated German wording (#354).

- Add a separate administrator option for DNA helix icons and explain the special-situation labels with examples.

- Assess DNA support using proximity to at least one test person, allowing parents to benefit from distant matches; explain the actual match-group assessment in the details dialog.

- Keep pages available when a module translation file is incomplete or unreadable during an update, using the normal translation fallback.

## 2.2.6.18 - 2026-12-05

- Recognize DNA segment Markdown tables with German headers and additional RSID/SNP columns.
- Translate religious marriage types in family details using the webtrees terminology, including generic family events.
- List every equally long longest branch in the partner-network summary instead of selecting only the first endpoint.

- Translate the biological-grandchildren group heading in every supported language; correct the Catalan, Hindi, and Vietnamese entries.

- Add configurable person-level labels for biological relationships established from available genealogical records, including exceptions to generalized family-part headings. Tree members can also inspect DNA-supported connections through graded helix icons and a dialog explaining documented autosomal matches and genealogical paths, with the current support level highlighted in bold. Reads GEDCOM data without requiring dna4webtrees; access checks and bounded analysis apply throughout (#165). Individual coefficients are tracked separately in #352.

- Complete and review the French translation, including relationship statuses, generation timeline, and association roles; correct French plural rules and format placeholders; thanks to Fa10175 (#349).

- Complete the Dutch translation for the Godmother Confirmation association role; thanks to TheDutchJewel (#348).
- Add an optional information dialog beside family references with the family's visible events, dates, places, and children. Children's dates follow the existing birth/baptism settings; webtrees privacy rules apply throughout. Enabled by default and configurable by administrators (#317).

- Rename the displayed partner chains to partner network and describe network totals and branch lengths as counts of persons, avoiding the implication that all members are direct partners of the proband. Update the related labels, settings, documentation, and translation catalogs; thanks to TheDutchJewel for the wording suggestion (#347).

- Make all columns in the godparents and witnesses table sortable in both directions, with visible sort indicators and keyboard support (#346).

- Complete 27 Dutch translations for relationship statuses, generation timeline, headings, and association roles; thanks to TheDutchJewel (#345).

- Improve compatibility with webtrees 2.3 collection APIs and sex values in family calculations and partner chains.
- Restructure relationship-status, Degree, SOSA, summary, and association processing into focused services for easier maintenance (#283).

## 2.2.6.17 - 2026-12-03

- Introduce a consistent relationship-status display per family connection, distinguishing marriage, divorce, annulment, death, engagement, and explicitly non-marital partnerships. Preserve remarriages and separate family records, handle uncertain chronology, and describe documented shared-child assignments without assuming that missing records mean unmarried or childless (#240).
- Recognize visible death events without dates when identifying marriages ended by death. Keep status translations separate from webtrees event terminology and document the agreed case matrix.
- Show the appropriate family reference with relationship status throughout the family headings, including partners of siblings, partners of uncles and aunts, and children-in-law. Use a colon between status and family; accessible family links remain available without exposing protected names in URLs. Remove the special relationship badge from private children-in-law person boxes (#343).
- Add a generation timeline after the direct-line summary table: gray bars show overall birth/death ranges and blue bars show median ranges. Administrators can disable the diagram; the default is enabled (#279).
- Left-align the family-part selector instructions and remove inherited spacing above them (#275).
- Unify privacy handling across displays and output actions, following webtrees access rules and settings (#252).
- Complete and correct partner and partner-chain summary translations in 11 language catalogs, including plural forms, placeholders, and remaining English fragments (#344).
- Fix biological-parent and biological-child heading translations and clarify their Russian and Vietnamese wording. Add German translations for “Witness of Marriage”, “Landlord”, and “Godmother Confirmation”, including case and underscore variants. Synchronize translation catalogs and compiled files for the new features.
- Include updated Dutch translations by TheDutchJewel (#342, replacing #341).
- Fix Degree labels overlapping names in right-to-left layouts, including Hebrew (#340).

## 2.2.6.16 - 2026-12-02

- Made module translation messages directly discoverable by Poedit/xgettext, including summary plural pairs and dynamically selected labels. Added a coding rule and automated extraction check to prevent regressions.
- Load compiled MO catalogs exclusively under webtrees 2.2 and 2.3 so unconfirmed fuzzy suggestions cannot appear as incorrect translations. Missing translations use the normal fallback.
- Regenerated the translation template from current sources, including directly extractable summary calls, synchronized all 15 language catalogs without new fuzzy matching, and rebuilt their MO files (#329). Previous catalog contents remain available in the translation archive.
- Added contributor instructions for editing PO files and a repeatable synchronization and translation-loader test workflow.

- Updated French translations; thanks to Fa10175.
- Included updated Dutch translations by TheDutchJewel (#334) and Spanish translations by Pedro Flores (#336); the French update by Fa10175 is included via #338.
- Confirmed successful manual testing of all 15 translation languages on the maintainer’s test server. Automated loader checks passed with the original webtrees 2.2 and 2.3 parsers.
- Thanked all translators and invited further contributions to complete missing translations and review unconfirmed suggestions.

## 2.2.6.15 - 2026-09-28

- Added an administrator-controlled birth-date fallback in person boxes: when no dated `BIRT` event exists, a dated `CHR` or `BAPM` event can be shown, with configurable priority and a distinct visual marker.
- Grouped children of nephews and nieces by their sibling, stepsibling, or partners' sibling line, so direct and step lines are no longer mixed under one heading.
- Fixed missing person-level Degree labels for stepchildren of nephews and nieces and for the proband in partner-chain displays.
- Added optional latest occupation and residence details to person entries.
- Added configurable event-place sources for GEDCOM `PLAC`, the historical shared-place hierarchy at the event date, and the current shared-place hierarchy, with the existing place-format variants.
- Improved the spacing around summary-table captions so that each caption is clearly attached to its table and separated from the following content.
- Added compatibility support for webtrees 2.3 while retaining support for webtrees 2.2.6: access-level enums, hidden-fact privacy values, date calculations, translation loading, number formatting, and the settings/filter JavaScript now use compatible APIs.
- Updated Czech translations; thanks to Josef Prause.
- Kept additional partner-chain people out of Degree shells, family-role loop detection, and clippings-cart exports when they are configured not to count as members of the extended family, while retaining their Degree labels.
- Updated Dutch translations; thanks to TheDutchJewel.
- Added an optional family part for former partners of biological, step, and social/adoptive parents. Biological/social partnerships must end before the proband's birth; step-parent partnerships are compared with the beginning of the parent role. Relaxed/symmetrical step-parent mode also includes one additional partner level.
- Clarified the ex-partner summary wording and kept Degree labels anchored in the upper-right corner of enriched person boxes.

## 2.2.6.14 - 2026-07-13

- Updated Czech translations; thanks to Josef Prause.
- Added WikiTree-style person-level Degree distances, distinct optional Degree labels with relationship-labelled path tooltips, and an optional Degree-shell summary table with linked persons ordered by path and birth date.

## 2.2.6.13 - 2026-07-12

- Calculated the average number of biological children for the biological people in each direct-line generation and displayed it with one decimal place.
- Removed living/deceased percentages from the direct-line summary table.

## 2.2.6.12 - 2026-07-09

- Added configurable columns for the direct-line summary table, including a combined living/deceased column.
- Updated Dutch translations; thanks to TheDutchJewel.
- Updated Slovak translations for summary and Degree settings; thanks to Ladislav Rosival.
- Let administrators define which family parts users may choose and which of them are rendered by default.
- Let users choose the family parts for an individual directly in the Extended family tab without changing module defaults.

## 2.2.6.11 - 2026-07-08

- Moved family-part summary decision logic from the template into a presenter.
- Render partner chains as compact HTML/CSS node chains instead of plain text.
- Updated Czech translations; thanks to Josef Prause.
- Disabled unsafe translated strings with mismatched placeholders to avoid runtime errors.
- Detect family-role loops in the displayed extended family and show them as compact node chains in the summary.
- Ignore non-positive generation lengths when calculating average generation length for the summary.
- Show branched partner chains when the proband has multiple direct partners.
- Add a strict/sequential step-parent concept as the default, with the previous relaxed/symmetrical interpretation still available as an option.
- In strict step-parent mode, use divorce/annulment and partner death dates to identify partner families that ended before a later child was born.

## 2.2.6.10 - 2026-06-29

- Included the proband when calculating oldest direct-line people.
- Limited godparent/witness lookup to displayed extended-family people and their own partnership families.
- Fixed inconsistent capitalization in partner h5 headings.
- Updated Slovak translations; thanks to Ladislav Rosival.
- Respect hidden individual names when rendering partner lists and partner chains.

## Previous releases

For earlier versions, see the GitHub releases:

<https://github.com/hartenthaler/hh_extended_family/releases>
