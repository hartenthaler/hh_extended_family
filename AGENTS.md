# Working guidelines

## Translation strings must be extractable by Poedit

- Write every module-owned source message as a string literal directly inside
  `I18N::translate()`, `I18N::translateContext()`, or `I18N::plural()`.
  Contexts and both singular/plural source forms must also be literals.
- Do not pass variables, array entries, constants, concatenations, or conditional
  expressions as source messages. Select between complete translation calls
  instead. For shared selection logic, use callbacks containing explicit calls;
  do not store English source strings in lookup tables.
- Do not add reflection, custom extraction rules, or duplicate marker-only lists
  to compensate for source messages that ordinary Poedit/xgettext cannot find.
- Dynamic keys with a finite set of supported values must be translated through
  explicit calls in a `match` or equivalent branch. Return genuinely unknown
  values unchanged rather than using them as dynamic translation keys.
- `MoreI18N` is the existing forwarding adapter for webtrees core translations.
  Its implementation necessarily forwards arguments; callers must still use
  literal messages and must not hide module-owned texts behind that adapter.
- Keep existing English messages, contexts, placeholders, and plural pairs
  unchanged during structural refactoring, so existing translations stay usable.
- After changes, run `php tests/extractable-translations.php`, regenerate the
  template/catalogs with `scripts/update-translations.php`, and validate the
  catalogs and affected PHP/PHTML files. Compile MO files without `--use-fuzzy`.
