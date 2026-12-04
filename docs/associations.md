# Association processing

`Godparents_witnesses` groups association entries, removes duplicates, applies the selected person filters, and calculates counters. Its constructor and family-part output remain unchanged.

The `src/Associations` services separate the preceding steps:

- `AssociationSeedRecords` collects unique origin individuals and candidate families in encounter order. Individuals precede families; a candidate family is included only when a spouse is one of the selected individuals. Partner-chain records are read from the supplied seed family parts. This selection intentionally differs from the general member collector.
- `AssociationGedcomParser` reads standard `ASSO`/`_ASSO` links and supported proprietary name tags from the supplied GEDCOM. It tracks event context, prefers `RELA` over `TYPE`, and excludes multiple-birth roles.
- `AssociationReference` carries the parsed value, role, event tag, and source tag without translating or resolving records.
- `AssociationEntryBuilder` obtains privacy-filtered GEDCOM through `ExtendedFamilySupport::visibleGedcom()`, resolves individual links, and creates `AssociatedPersonEntry` objects. Standard associations require a resolved person. Proprietary name tags retain their existing literal fallback when a link cannot be resolved.
- `AssociationLabels` uses webtrees labels for standard roles and event names. Supported custom roles keep literal, contextual module translation calls; unknown roles remain user data.

Record and fact visibility continue to follow webtrees. Display-side target visibility checks remain in the existing renderers. Unlinked names remain visible in the unfiltered table, but are omitted when filtering by sex or living/deceased status. Entry keys and encounter order are preserved by filtering; counters describe the retained entries.

Run `php tests/associations.php <webtrees-with-vendor>` for origin selection, parser context, role precedence, duplicate handling, filtering, counting, and privacy checks. The refactoring was additionally compared with the former implementation for 1,000 parsed origin records and 96 complete filter/privacy combinations under both webtrees 2.2 and 2.3. Existing privacy and translated-role tests exercise the extracted public services directly.
