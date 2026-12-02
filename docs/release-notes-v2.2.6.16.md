# Extended Family 2.2.6.16

This release thoroughly overhauls the module’s translations and how they are maintained and loaded. All 15 language catalogs have been synchronized with the current source texts, checked, and rebuilt. The maintainer has successfully tested all supported translation languages on a test server.

Unconfirmed automatic translation suggestions are now excluded from the displayed interface. Missing or unconfirmed translations use the normal webtrees fallback, typically English, instead of showing an unrelated translation. This applies to both webtrees 2.2 and 2.3.

The translation template now covers the module’s messages directly, including family summaries and their plural forms, relationship labels, and settings. Existing translations have been retained, and historical entries are preserved for reference. Contributors can edit the current PO files with Poedit or a UTF-8 text editor; only the edited PO file needs to be returned.

This release also includes the updated Dutch translation from TheDutchJewel (#334), Spanish translation from Pedro Flores (#336), and French translation from Fa10175 (#338). The catalog-cleanup work tracked in #329 is complete.

## Thank you to all translators

Many thanks to everyone who has contributed translations:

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

Further contributions are very welcome! Some languages still contain missing or unconfirmed translations. Please help complete and review them using the current `resources/lang/<language>.po` file. You can submit an updated PO by pull request or email; you do not need to generate the MO file yourself. See [the translation instructions](https://github.com/hartenthaler/hh_extended_family/blob/main/docs/translations.md).
