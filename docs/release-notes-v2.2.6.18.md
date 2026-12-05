# Extended Family 2.2.6.18

This release adds family details on demand and a clearer view of genealogical
and DNA-supported connections within the extended family.

- **Family details:** An information icon beside family references opens a dialog
  listing the family's visible events, dates, places, and children. Children's
  dates follow the existing birth/baptism settings; places follow the configured
  display options. Administrators can disable the feature (#317).
- **Genealogical and DNA-supported connections:** Optional person-level labels
  identify biological relationships found in the available genealogy, including
  exceptions to a family group's general label. Tree members can inspect
  documented autosomal DNA matches through helix icons and an explanation of the
  connecting paths. The current light, medium, or dark support level is highlighted
  in bold. DNA data is read directly from GEDCOM, including Markdown segment tables;
  dna4webtrees does not need to be installed. Support levels are qualitative and
  do not represent probabilities or proof of identity. webtrees privacy rules
  apply throughout (#165).
- **Partner network:** Clearer wording describes branches and their lengths as
  counts of persons. When several branches share the maximum length, all of their
  endpoints are listed (#347). Thanks to TheDutchJewel for the wording proposal.
- **Sortable association table:** All columns in the godparents and witnesses
  table can now be sorted in either direction, including via the keyboard (#346).
- **Translations:** Updated French and Dutch translations, with thanks to
  Fa10175 and TheDutchJewel. The biological-grandchildren heading is translated
  consistently across the supported languages, with corrections for Catalan,
  Hindi, and Vietnamese.
- **Compatibility:** Improved compatibility with webtrees 2.3 family calculations
  and partner networks.
