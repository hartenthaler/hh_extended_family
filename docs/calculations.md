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
