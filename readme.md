# 🌳 **webtrees** module for Extended Family (hh_extended_family)

![Latest Release](https://img.shields.io/github/v/release/hartenthaler/hh_extended_family)
![Downloads](https://img.shields.io/github/downloads/hartenthaler/hh_extended_family/total?label=downloads)
[![License: GPL v3](https://img.shields.io/badge/License-GPL%20v3-blue.svg)](http://www.gnu.org/licenses/gpl-3.0)

![webtrees major version](https://img.shields.io/badge/webtrees-v2.3.x-green)
![webtrees major version](https://img.shields.io/badge/webtrees-v2.2.x-green)

[![Maintainability](https://api.codeclimate.com/v1/badges/0f3951ce4532e3837215/maintainability)](https://codeclimate.com/github/hartenthaler/hh_extended_family/maintainability)

This [webtrees](https://www.webtrees.net) custom module adds an **Extended family** tab to the individual page.
It shows the core and extended family of a selected person and lets site administrators decide which relationship groups are visible, in which order they are shown, and how much detail is displayed.

A German module description is available in the [webtrees manual at genealogy.net](https://wiki.genealogy.net/Webtrees_Handbuch/Anleitung_f%C3%BCr_Webmaster/Erweiterungsmodule/Gro%C3%9Ffamilie).

<a name="Contents"></a>
## 📚 Contents

This Readme contains the following main sections

* [Purpose](#Purpose)
* [Scope](#Scope)
* [Family parts](#Family)
* [Main features](#Features)
* [Configuration](#Configuration)
* [Architecture](#Architecture)
* [Screenshots](#Screenshots)
* [Requirements](#Requirements)
* [Installation](#Installation)
* [Upgrade](#Upgrade)
* [Translation](#Translation)
* [Credits](#Credits)
* [Support](#Support)
* [License](#License)

<a name="Purpose"></a>
## 🎯 Purpose

The standard webtrees individual page focuses on a person's direct family context.
This module adds a broader relationship view that helps users understand the wider family network around a proband.

It is based on the [Inuit kinship system](https://en.wikipedia.org/wiki/Kinship_terminology), which distinguishes the nuclear family from collateral relatives such as uncles, aunts, cousins, nephews, and nieces.

<a name="Scope"></a>
## 🔎 Scope

The **Extended family** tab presents a person's wider family network, covering biological and social relationships, adoptive and foster families, stepfamilies, in-laws, former partnerships, partner networks, godparents, and witnesses.

An extensive summary brings together family counts, statistical tables, relationship distances, and visual overviews across generations.

Disproven parent–child assignments do not establish family membership. Affected
people can still appear through another relationship. Visible disproven assignments
involving displayed people are explained in the summary, or separately when the
summary is disabled. [Child-family assignments](docs/child-family-links.md).

Administrators can configure the scope, order, appearance, and level of detail. Within the enabled options, users can adapt the family parts and filters for the person they are viewing.

<a name="Family"></a>
## 👥 Family parts

The default presentation order is based on the generation shift relative to the proband.
The special family part for godparents, witnesses, and other linked persons is generation-independent and is placed at the end.

* great-grandparents: generation +3
* grandparents: generation +2
* grandaunts and granduncles: generation +2
* uncles and aunts: generation +1
* uncles and aunts by marriage: generation +1
* parents: generation +1
* ex-partners of parents: generation +1 (possible overlap with stepparents)
* parents-in-law: generation +1
* co-parents-in-law: generation 0
* partners and partner networks: generation 0
* siblings: generation 0
* siblings-in-law: generation 0
* co-siblings-in-law: generation 0
* cousins: generation 0
* children: generation -1
* children-in-law: generation -1
* nephews and nieces: generation -1
* grandnephews and grandnieces: generation -2
* grandchildren: generation -2
* grandchildren-in-law: generation -2
* great-grandchildren: generation -3
* great-grandchildren-in-law: generation -3
* godparents, witnesses, and other linked persons: all generations

Every family part can be enabled, disabled, and reordered in the webtrees control panel.
For the quick selection by degree in the control panel, the family part "godparents and witnesses" is treated as degree 9 because linked persons can be very remote from the proband.

The family part "godparents and witnesses" also searches configured proprietary name tags in
individual and family events.
The initial list is `_GODP`, `_WITN`, `_WITNESS`, `_SPON`, and `_SPONSOR`.
It has its own counters, including sex/gender counts, but its entries are not included in the total number of extended-family members.
General generation and typical relationship-coefficient badges are not shown for this family part because linked people can belong to any generation. Individual calculated coefficients can still appear for biologically related people.

<a name="Features"></a>
## 💡 Main features

Family headings describe the documented relationship status, its course, and visible shared-child assignments for each family connection. Missing marriage or child records do not imply an unmarried or childless couple. The agreed rules, case matrix, and privacy requirements are documented in [Relationship status](docs/relationship-status.md) (German).

An information icon beside a family reference opens its visible events and children in a dialog, including event dates and places and children's birth dates. The existing baptism fallback setting also applies to the children's dates. See [Family details](docs/family-details.md).

Optional person labels identify biological relationships established from the available genealogical records, including exceptions to generalized family-part headings. For tree members, graded helix icons additionally identify DNA-supported connections based on documented autosomal matches, including matches between other people whose possible paths pass through the proband. Details explain the matches and paths. GEDCOM data in the dna4webtrees/Gramps forms can be used without installing dna4webtrees. See [Biological-relationship evidence](docs/blood-relationships.md) for the qualitative scale, permissions, and search limits.

Optional individual [coefficients of relationship](docs/relationship-coefficients.md) account for recorded biological ancestry, multiple connections and inbreeding. Click a value to inspect the explanation and common-ancestor paths. The proband's nonzero inbreeding coefficient also appears in the summary. These are pedigree calculations, separate from measured DNA sharing.

The module supports

* configurable family parts and display order
* separate administrator control for family parts available to users and family parts rendered by default
* optional per-individual user selection of family parts in the tab
* compact and enriched layouts
* optional thumbnail, birth, and death information with configurable thumbnail size
* optional labels with generation shift and coefficient of relationship
* optional labels for special situations, such as adopted child, foster child, triplet, stillborn, infant death, challenged linkage, Levirate, and Sororate
* optional SOSA labels for the proband and biological ancestors
* relationship grouping that distinguishes biological, social, and step relationships where the underlying GEDCOM data provides this information
* optional summary counts
* optional summary statistics for selected direct-line generations, including ancestor/descendant rows, biological counts, generation length, lifespan, oldest persons, and detected ancestor/descendant implex
* a generation timeline in the summary statistics, with gray overall birth/death ranges and blue median ranges; enabled by default and switchable by the administrator
* optional handling of partner networks
* optional family part for former partners of biological, step, and social/adoptive parents; the relationship chronology is checked against the proband's birth or the beginning of the parent role
* optional family part for godparents, witnesses, and other linked persons from `ASSO`, `_ASSO`, and configured proprietary event tags
* sortable columns in the godparents and witnesses table
* optional print/PDF button that opens a print-optimized view for the currently selected filter
* optional "copy to clippings cart" action with support for huhwt-cce or the module's internal fallback action
* optional mouseover information for each shown person's relationship path to the proband
* configurable tab loading, either on first click by Ajax or directly with the individual page
* configurable handling of empty family parts
* full or shortened display name of the proband
* configurable place-name format in event boxes, including full place names, city-only display, and city plus ISO country code
* optional display of the latest occupation and residence for each person
* configurable event-place sources: GEDCOM `PLAC`, the shared-place hierarchy at the event date, and the current shared-place hierarchy

Special labels are derived from GEDCOM patterns such as

* `1 BIRT / 2 _ASSO @I123@ / 3 RELA triplet`
* `1 ASSO @I123@ / 2 RELA triplet`
* `1 BIRT / 2 AGE STILLBORN`
* `1 DEAT / 2 AGE INFANT`
* `1 FAMC @F123@ / 2 STAT CHALLENGED`

The labels `Levirate` and `Sororate` are derived from the computed family context when partners of the same person are same-sex siblings.

<a name="Configuration"></a>
## ⚙️ Configuration

### Administrator settings

Administrators can configure the module in the webtrees control panel under the individual-page tab modules.

Administrators define the available features and default presentation. The most important settings are

* which family parts users may select and which are shown by default
* the order of the family parts
* whether user filter options are available
* whether empty family parts are hidden or shown
* whether summary counts are displayed
* whether extended summary statistics are displayed
* whether partner networks count toward totals
* whether the compact or enriched design is used
* which thumbnail size is used in the enriched design
* whether labels, SOSA numbers, and relationship parameters are displayed
* whether established biological relationships with the proband are marked on individual people
* whether individual coefficients appear always, only when different from a visible family-part reference, or never;
  without a reference label both enabled modes display the value. This is independent of biological labels and DNA icons;
  “never” also stops the calculation, and “always” is the default
* whether DNA-supported connections are shown with helix icons, independently of the genealogical labels
* whether relationship-path mouseover information is available for shown people
* whether a dated CHR/BAPM event is used as a colored fallback when a birth date is missing, and which event has priority
* how place names are displayed in event boxes
* whether latest occupation and latest residence are displayed
* whether family headings offer a dialog with family events and children (enabled by default)
* which `PLAC`/`_LOC` place sources and hierarchy format are used in event boxes
* whether the Print/PDF button is available
* whether the Extended family tab is loaded immediately with the individual page or later when it is opened
* whether the clippings cart action is available
* whether the clippings cart button uses huhwt-cce or the internal Extended Family action

For family parts, administrators configure two related choices:

* **available to users**: the family parts that can be selected in the tab
* **shown by default**: the family parts that are rendered when no user-specific selection is active

By default, the Extended family tab is loaded later when the user opens it.
This keeps the initial individual page request faster, but the user waits for the extended-family calculation when opening the tab.
Administrators can disable this behavior if they prefer the tab content to be calculated immediately with the individual page.

If the clippings cart button is enabled and
[huhwt-cce](https://github.com/huhwt/huhwt-cce) is available, administrators can choose between the recommended huhwt-cce action and the internal Extended Family action.
If huhwt-cce is not available, the module uses its internal action and shows a warning in the control panel.

### User choices in the tab

Users can adapt the displayed family for the current individual, within the options enabled by the administrator:

* select which of the available family parts are shown
* filter relatives by sex/gender category and living/deceased status, when the filter controls are enabled
* reset the family-part selection to the administrator's defaults

The per-individual family-part selector in the tab stores the selection only in the current webtrees session.
This means a user can temporarily choose different family parts for one individual without changing module defaults.
If the administrator later changes the default selection, an already active user-specific selection remains active until the user resets it to the default or the session ends.
Family parts that are no longer available to users cannot be shown through an older user-specific selection.

If the Print/PDF button is enabled, users can open a print-optimized page for the currently selected filter variant.
The browser's print dialog can then be used to print the report or save it as a PDF.
The report requests landscape orientation. If the preview is portrait, choose Landscape in the browser or printer settings where available. The available options depend on the browser and print destination.

If the clippings cart action is enabled, users can copy the currently selected filter variant to the cart for further processing. The internal action uses the standard webtrees clippings cart.

<a name="Architecture"></a>
## 🧭 Architecture

Person-level relationship distances use the [WikiTree Degree concept](https://www.wikitree.com/wiki/Help:Degrees): parents, children, partners, and siblings are each one Degree away. Optional gold-colored Degree labels show each person's shortcut-free paths in a tooltip. The summary can additionally show Degree shells from Degree 0 (the proband) onward, with linked people grouped by path. This Degree table is placed directly below the direct-line table and both captions are visually separated from the following content. These display options do not change which people belong to the extended family. If additional partner-network people are configured not to count as members, their Degree labels remain visible in the partner networks but they are excluded from the Degree shells, loop detection, and clippings-cart export. Technical details are documented in `docs/architecture.md`.

The module is implemented as a webtrees custom tab module.
The calculation logic is separated from the presentation layer: `ExtendedFamilyTabModule` integrates with webtrees, `ExtendedFamily` builds the computed family view, and family-part classes under `src/Factory/ExtendedFamilyParts/` derive the individual relationship groups.

More details are documented in [docs/architecture.md](docs/architecture.md). The Degree, SOSA, and summary calculation services are described in [docs/calculations.md](docs/calculations.md).

The [test guide](docs/testing.md) documents the automated checks, their limits,
and the short manual checklist used before releases. Run `php scripts/test.php`
for the quick checks; the guide explains testing with an isolated webtrees core.

<a name="Screenshots"></a>
## 🖼 Screenshots

Compact tab design

<p align="center"><img src="docs/images/screenshot.png" alt="Screenshot of compact extended family tab" align="center" width="80%"></p>

Enriched design with photo, birth information, and death information

<p align="center"><img src="docs/images/screenshot_full.png" alt="Screenshot of enriched extended family tab" align="center" width="85%"></p>

Partner network view

<p align="center"><img src="docs/images/screenshot_partner_chain.png" alt="Screenshot showing partner network" align="center" width="85%"></p>

Control panel settings

<p align="center"><img src="docs/images/screenshot_control_panel.png" alt="Screenshot of control panel settings" align="center" width="85%"></p>

<a name="Requirements"></a>
## 📌 Requirements

This module requires **webtrees** version 2.2.6 or 2.3.
It has the same system requirements as [webtrees](https://github.com/fisharebest/webtrees#system-requirements).

To use the functions related to the clippings cart,
it is recommended to install the custom module
[clippings cart enhanced](https://github.com/huhwt/huhwt-cce).

The current module version is tested with **webtrees** 2.2.6 and 2.3,
all available themes, and all other custom modules.

The last version of this module for **webtrees** 2.0 is 2.0.16.58.

<a name="Installation"></a>
## 📥 Installation

Install and use [Custom Module Manager](https://github.com/Jefferson49/CustomModuleManager) for an easy and convenient installation of **webtrees** custom modules.
+ Open the Custom Module Manager view in **webtrees**
+ scroll to "Extended Family", and click on the "Install Module" button.

**Manual installation**:
1. Make a database backup.
1. Download the [latest release](https://github.com/Hartenthaler/hh_extended_family/releases/latest).
1. Unzip the package into the `webtrees/modules_v4` directory of your web server.
1. Rename the folder to `hh_extended_family`.
1. Login to **webtrees** as administrator.
1. Go to <span class="pointer">Control Panel / Modules / Individual page / Tabs</span>.
1. Enable the module named **Extended family**.
1. Save the module settings.

<a name="Upgrade"></a>
## ⬆️ Upgrade

To update the module, replace the `hh_extended_family` files with the files from the latest release.

<a name="Translation"></a>
## 🌍 Translation

You can help translate this module.
The current translation template is `resources/lang/default.pot`. Language-specific
translations are editable UTF-8 plain-text files in `resources/lang/*.po`.
You can use Poedit or a text editor such as Notepad. Translate the current
`msgid` into `msgstr`; `#| msgid` is only a comment showing an earlier text.
Entries marked `fuzzy` are unconfirmed suggestions: review them and remove the
`fuzzy` flag only when the translation is correct. Keep placeholders such as
`%s`, `%d`, and `%1$s` intact.

The module loads compiled `*.mo` files only. Maintainers generate these binary
files with GNU gettext, excluding fuzzy and empty translations so webtrees can
use its normal fallback. Contributors only need to send the edited PO file.
See [the translation workflow](docs/translations.md) for synchronization,
compilation, testing, and the translator handoff.

Updated translations can be contributed by pull request or by e-mail.
They will be included in a future release of the module.

There are currently translations for

* Catalan by [@bernatbanyuls](https://github.com/bernatbanyuls)
* Chinese Simplified and Chinese Traditional by [@olor](https://github.com/olor) (=iyoua)
* Czech by [@jpretired](https://github.com/jpretired)
* Dutch by [@TheDutchJewel](https://github.com/TheDutchJewel)
* French by [@PalmyreSG1](https://github.com/PalmyreSG1), [Fa10175](https://github.com/fa10175), and [@geugeu1](https://github.com/geugeu1)
* German by [@Hartenthaler](https://github.com/Hartenthaler)
* Hindi by [@mrqd9](https://github.com/mrqd9)
* Norwegian Bokmål by [@eyolf](https://github.com/eyolf)
* Russian by [@aurbo](https://github.com/aurbo)
* Slovak by [@ro-la](https://github.com/ro-la)
* Spanish by [@yako1984](https://github.com/yako1984), [@bernatbanyuls](https://github.com/bernatbanyuls), and [Pedro Flores](https://github.com/PedroFlores199)
* Swedish by Simon Wahlstedt
* Ukrainian by [@z-yurets](https://github.com/z-yurets)
* Vietnamese by [@ngohuuthuan](https://github.com/ngohuuthuan)

<a name="Credits"></a>
## 🙏 Credits

Special thanks go to the developers whose earlier work inspired and shaped this module.

* Vytautas Krivickas / vytux.com and Nigel Osborne / kiwtrees.net for the historical foundations of this extended-family tab module and especially for the idea and implementation trail behind the cousins family part.
* OpenAI Codex for many rounds of code analysis, implementation support, refactoring, documentation work, and release preparation.
* JetBrains PhpStorm for long-time support during earlier development phases of this module.

<a name="Support"></a>
## ❓ Support

* <span style="font-weight: bold;">Issues: </span>You can report errors by creating an issue in this GitHub repository.
* <span style="font-weight: bold;">Feature requests: </span>You can suggest improvements by creating an issue in this GitHub repository.
* <span style="font-weight: bold;">Forum: </span>General webtrees support can be found in the [webtrees forum](https://www.webtrees.net/).

<a name="License"></a>
## 📄 License

This module uses GPL-3.0-or-later as a license.

* Copyright (C) 2026 Hermann Hartenthaler
* Derived from **webtrees** - Copyright 2026 webtrees development team.

This program is free software: you can redistribute it and/or modify it
under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
