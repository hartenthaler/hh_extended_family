# Translation workflow

## For translators

The maintainer supplies an up-to-date language-specific PO file. It is UTF-8
plain text and can be edited with Notepad; Poedit is also suitable. The MO file
is binary and does not need to be edited or supplied by the translator.

- Translate the current `msgid` into `msgstr`. Never change the `msgid`.
- `#:` contains source locations; `#| msgid` is a previous source text, not an
  additional translation request.
- `#, fuzzy` marks an unconfirmed suggestion, which may be unrelated to the
  current English text. Correct and confirm it before removing `fuzzy`. Keep
  other flags, such as `php-format`, on the line.
- Fill in all numbered `msgstr[...]` entries for plural messages, respecting
  the language's plural forms and any `msgctxt` (translation context).
- Preserve placeholders (`%s`, `%d`, `%1$s`, etc.), HTML, and quoted-string
  escaping. Save as UTF-8. Leave unknown translations empty or fuzzy.

For example, `#| msgid "no blood relationship"` above `msgid "Show relationship"`
is an earlier automatic match and does not mean that both texts should share a
translation. Only the current `msgid` is the target of this entry.

Return the edited PO file to the maintainer. A missing or unconfirmed translation
uses the normal webtrees fallback, typically the English source text.

## For maintainers

Run with PHP and GNU gettext installed:

```text
php scripts/update-translations.php
```

An optional first argument specifies the gettext binary directory, for example
`"C:/Program Files/msys2/ucrt64/bin"` on Windows. The script:

1. Extracts direct calls from PHP/PHTML sources. The `MoreI18N::xlate` helpers
   deliberately reuse core translations and are not added as module messages. This includes
   `Private`, `Brother`, `Sister`, `Sibling`, and the `%1$s–%2$s` date-range format;
   leave these to the webtrees catalogs instead of asking module translators to repeat them.
2. Extracts summary messages and their singular/plural pairs directly from
   literal translation calls; no reflection or special template generation is needed.
3. Synchronizes every PO with the template using `--no-fuzzy-matching` so new
   texts do not silently acquire unrelated suggestions. Existing fuzzy entries
   remain available for review.
4. Removes obsolete entries from active catalogs. Original catalogs from the
   #329 cleanup are preserved under `docs/translation-archive/`. Before later
   cleanups, retain any newly obsolete translations in that archive as well.
5. Checks formats and compiles every MO **without `--use-fuzzy`**.

Do not distribute a changed PO with a stale MO. Both webtrees 2.2 and 2.3 load
only MO files through this module. If a compiled catalog is absent, the module
returns no translation overrides for that language; it never falls back to PO.
If reading or parsing fails, for example while an updater replaces a catalog,
the same fallback keeps the page available. The next request retries the file;
the failure is not cached.

The source list intentionally excludes tests, scripts, and archived catalogs.
Keep source messages literal in translation calls, including both plural forms
and contexts. Select between calls rather than selecting English strings first.
See `AGENTS.md` for the coding rule and run `php tests/extractable-translations.php`.

## Regression checks

Use the actual parser sources for each supported webtrees API:

```text
php tests/translations.php modern /path/to/webtrees/app /path/to/msgfmt
php tests/translations.php legacy /path/to/localization/src /path/to/msgfmt
```

The legacy test uses `fisharebest/localization`, as required by webtrees 2.2;
the 2.2.6 dependency is version 1.17.0. The modern test uses the webtrees 2.3
`I18N/Translation.php` and `Enums/ByteOrder.php` sources. No database or running
webtrees instance is needed. The test extracts the production loader method
into a temporary fixture and checks confirmed/fuzzy/empty entries, contexts,
plurals, missing/corrupt/truncated MO files, recovery after replacement, aliases,
and all real catalogs. Catalog hashes
printed by both runs should match. These are loader checks, not browser tests.

For partner and partner-chain summaries, also run:

```text
php tests/partner-summaries.php /path/to/webtrees-with-vendor
```

This renders singular, plural and mixed-gender combinations, branched chains,
and filter variants in every supported translation language. It checks composed
sentences for English fallback fragments and unexpanded placeholders, including
the reported German example. These automated checks do not replace a linguistic
review by the corresponding translators.

Run the standard module validation and `git diff --check` as well.
