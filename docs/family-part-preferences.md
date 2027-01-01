# Saved family-part configuration (#215)

`ExtendedFamilySupport::listFamilyParts()` defines the currently available IDs
and their default order. `Settings/FamilyPartPreferences` reconciles saved module
preferences with that registry whenever family parts are loaded, including the
administrator form. The save path also normalizes the submitted order and only
writes switches for currently defined parts.

- Current parts retain their relative custom order and their saved `status-*`
  (enabled by default) and `select-*` (available for personal selection) values.
- Unknown, empty and duplicate order entries are removed. A missing part is inserted
  after its nearest existing predecessor in the default order; if none exists,
  before its nearest existing successor. Existing parts are not reordered.
- The normalized order is saved. Obsolete `status-*` and `select-*` keys are deleted,
  including orphan keys whose part was not mentioned in the saved order.
- Unrelated settings and settings belonging to other modules are retained.
  Updates and deletions use the installed core's query builder in one transaction.
- Subsequent reads do not write settings when nothing has changed. New parts keep
  the previous default behavior: enabled and selectable unless configured otherwise.
  Previously disabled parts remain disabled.

## Renaming an internal ID

Prefer stable internal IDs when changing user-facing labels. For a real ID rename,
add an explicit `old_id => current_id` entry to
`FamilyPartPreferences::RENAMED_PARTS`. The map is currently empty: no historical
rename is guessed or introduced by this change.

The alias preserves its order position and both saved switches, then removes the
old keys. If the current ID is also present, its position and explicitly saved
switches take precedence. An old ID must be removed from the current registry;
its replacement must exist there. Retain the alias for installations upgrading
directly from older releases. Map older aliases directly to the current ID rather
than creating alias chains. Deleting a part without an alias intentionally drops
its old settings; if that ID is later reused, it receives the ordinary defaults.

## Targeted checks

Run against either webtrees 2.2 or 2.3.0-dev with PDO SQLite enabled:

```text
php -d extension=pdo_sqlite tests/family-part-preferences.php /path/to/webtrees
```

The test uses the real core preference APIs and an isolated in-memory database.
It checks malformed/custom orders, replacement with the same number of parts,
explicit aliases and collisions, removal of persisted orphan switches, the
rendered selection, administrator saves, defaults, module isolation and repeated
loads without database writes. It also runs the shared targeted privacy/heading
fixture. No installed tree or genealogy database is accessed.
