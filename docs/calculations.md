# Calculation services

`ExtendedFamily` assembles the configured family parts for each filter and exposes the existing result model. Calculations live in `src/Calculation`:

- `FamilyRecords` collects group entries and unique people/families while preserving their order and the partner-chain counting option.
- `DegreeGraph`, `DegreePaths`, `DegreeLabels`, and `DegreeCalculator` construct the graph, find routes, format/sort them, and attach Degree shells.
- `BiologicalFamilyLinks` and `SosaLabels` handle biological traversal and cached SOSA numbers.
- `LineageMembers`, `IndividualStatistics`, `LineageRowBuilder`, `LineageSummaryBuilder`, `LineageImplexCalculator`, and `LineageStatisticsBuilder` calculate direct-line generations and repeated pedigree positions.
- `SummaryStatisticsBuilder` calculates overall living/deceased, sex and date-range statistics.
- `FamilyRoleLoopGraph`, `FamilyRoleLoopSearch`, and `FamilyRoleLoopDetector` identify and describe reportable family role cycles.
- `SummaryBuilder` coordinates the summary calculations. `CalculationFactory` wires their dependencies.

The public collection and clippings-cart methods on `ExtendedFamily` remain available. Stateful SOSA caching remains shared between filter results. Every filter is built independently; the unreachable experimental clone branch has been removed.

Tests: `php tests/calculations.php <webtrees-with-vendor>`. The refactoring was additionally compared with the former implementation across 60 complete filter results, including different family-part selections, partner-chain counting, and SOSA settings. Degree paths exclude shortcut detours; role-loop identifiers are independent of starting node and direction.

Collection creation/conversion and string/enum sex values are normalized through `WebtreesCompatibility` for webtrees 2.2 and 2.3. Access decisions remain with the existing webtrees methods.

Record selection tests: `php tests/family-records.php <webtrees-with-vendor>`. These cover duplicate records, encounter order, partner-chain inclusion, association exclusion, family fallbacks, and incomplete lists under both collection APIs.

## Summary presentation

The summary partial delegates display preparation to `Presentation/LineageTablePresenter` (row order, columns, generation span), `Presentation/SummaryValueFormatter` (numbers, relationship labels, and privacy-aware record links), and `Presentation/SummaryTextPresenter` (ordered narrative sentences). The calculation services continue to provide the underlying statistics. The shared partial is used by both the tab and print views; translated messages and HTML layout remain unchanged.

Presentation tests: `php tests/summary-presentation.php <webtrees-with-vendor>`. A comparison with the former partial checked 576 combinations of statistics, Degree/timeline visibility, partner-chain counting, empty parts, direct-line branches, and selected columns under each supported webtrees API, with byte-identical HTML output.
