# JPKCom Gutenberg Image Block Alt-Attribute – Developer Reference

## Plugin Overview

SEO helper that keeps the `alt` attribute of rendered `core/image` blocks in sync with the attachment's stored alt text. On every front-end render it reads `_wp_attachment_image_alt` for the image's attachment ID and rewrites the `alt="…"` in the block HTML.

- **Text Domain:** `jpkcom-gutenberg-img-alt`, `Domain Path: /languages` — both added in 1.1.0, because the abilities brought the first translatable strings this plugin ever had
- **Min PHP:** 8.3 | **Min WP:** 7.0
- **Network:** not network-only (no `Network:` header)

---

## Architecture

```
Main file (jpkcom-gutenberg-img-alt.php)
├── declare(strict_types=1)
├── Plugin header
├── JPKCOM_GUTENBERG_IMG_ALT_VERSION constant
├── init @ priority 5: boot JPKComGitPluginUpdater
└── render_block_core/image filter (priority 10, 2 args):
    attrs.isDecorative set → unchanged (WordPress 7.2, since 1.3.0)
    attrs.id → get_post_meta(_wp_attachment_image_alt)
    → string, not empty → WP_HTML_Tag_Processor sets alt on the first <img>
```

The callback is typed `( string $block_content, array $block ): string`. The attachment id is cast to `int`.

### Decorative images (since 1.3.0)

WordPress 7.2's "Mark as decorative" stores `"isDecorative":true` in the block comment and saves `alt=""` and `role="none"`. The attribute has no HTML source, so `$block['attrs']['isDecorative']` is reliable; switching it off removes it. The filter returns such a block unchanged. Everything else with an empty alt still gets the attachment's text: before 7.2 an empty alt could not be told apart from a forgotten one, and filling it is the purpose of the plugin. The ability works on attachments, not on blocks, so it does not know about the mark; its description says so.

### Why the HTML Tag Processor and not a regular expression (since 1.2.0)

Up to 1.1.0 the replacer was `/(<img[^>]+alt=")[^"]*("[^>]*>)/`. It worked on core's own markup and
failed on anything else, silently: the greedy `[^>]+` ran on to the **last** `alt="` and overwrote
`data-alt` instead of `alt`; a `>` inside another attribute value, a single-quoted or bare `alt`, or an
upper-case `ALT` meant no match at all; an `<img` inside a comment or attribute value was taken for the
real one; and an image without `alt` could never get one. `WP_HTML_Tag_Processor` parses like a browser
and avoids all of that, and `set_attribute()` writes the value literally with its own escaping (it
also escapes an `&` that already looks like an entity, which `esc_attr()` did not). Only the first
`<img>` is changed — `core/image` renders exactly one. `tests/test-alt-replacement.php` holds a case for
each of these; the old regex fails 9 of the 16 cases that call the replacer.

---

## Constants

| Constant | Value | Purpose |
|----------|-------|---------|
| `JPKCOM_GUTENBERG_IMG_ALT_VERSION` | matches the header `Version:` | Plugin version (sync with header/README/phpdoc.xml) |

---

## File Structure

```
jpkcom-gutenberg-img-alt/
├── jpkcom-gutenberg-img-alt.php  ← Main: header, constant, render_block filter, updater bootstrap
├── includes/
│   ├── abilities.php             ← Abilities API: list-images-missing-alt
│   └── class-plugin-updater.php  ← GitHub auto-updater (namespace: JPKComGutenbergImgAltGitUpdate)
├── tests/
│   ├── bootstrap-html-api.php    ← Loads core's real WP_HTML_Tag_Processor (see "Tests")
│   └── test-*.php                ← Run by CI, excluded from the release ZIP
├── .github/workflows/ci.yml      ← Lint, guards, tests (PRs + pushes to main)
├── .github/workflows/release.yml ← Build ZIP, manifest, PHPDoc, deploy to gh-pages (on tag push)
├── phpdoc.xml                    ← phpDocumentor config
├── README.md                     ← Public readme (source for the WP plugin modal)
├── CLAUDE.md                     ← This file
├── LICENSE                       ← GPL-2.0-or-later
└── .gitignore
```

---

## Plugin Updater

**Family updates (updater 1.5.0).** WordPress only runs the code of active plugins, so the updater copy inside an inactive JPKCom plugin never runs and that plugin was never offered an update. Since 1.5.0 every copy registers in a shared registry (`$GLOBALS['jpkcom_git_updater_registry']`); the copy with the highest `UPDATER_VERSION` is elected leader (ties: the first registered) and serves every installed JPKCom plugin, active or inactive. A plugin counts as JPKCom when its Plugin URI is `https://github.com/JPKCom/<slug>` and it sits in the canonical `<slug>/<slug>.php` layout. The leader provides the update rows with icons, "View details" and the SHA-256 gate (`upgrader_pre_download` at priority `PHP_INT_MAX - 100`, which also hashes a package an earlier filter supplied instead of trusting it). All other 1.5+ copies stay passive; a plugin whose pre-1.5 copy is loaded keeps serving itself and the leader leaves it alone.
- Package URLs are removed before the update transient is stored (`pre_set_site_transient_update_plugins`) and re-injected on read. A request in which no 1.5+ copy is loaded therefore finds an empty package and core refuses the update ("Update package not available") instead of installing an unverified ZIP.
- Version-control checkouts (`.git`, `.svn`, `.hg`, `.bzr` as a directory **or a file** - in a Git worktree or submodule `.git` is a file; since updater 1.5.1, like WordPress 7.2's automatic updater; only the plugin's own directory, not its parents; core's `automatic_updates_is_vcs_checkout` filter applies) and renamed folders (e.g. `<slug>-main`) are told about a new release but never get a package (core shows "Automatic update is unavailable for this plugin", and the gate refuses an update through a stale row with core's `no_package` error): an update would wipe the working tree, or unpack into `<slug>/` and orphan the active plugin.
- Installs without a plugin name (`wp plugin install <url>`, the details modal) are claimed by the asset's file name `<slug>.zip`, as in 1.4, so every URL GitHub serves for a release asset (`releases/latest/download/`, any case, `www.`, `http`, a query string) must match the manifest checksum.
- Manifests are fetched while rendering update data only for users with `update_plugins`, in cron and in WP-CLI; an interactive request fetches at most 5 uncached manifests, and a host breaker (`jpk_git_update_host_fail`, 15 min) stops further reads after a transport error, a 429/5xx or a fetch slower than 3 s. Installs, updates and the details modal always may fetch. The manifest cache (`jpk_git_update_<md5(slug)>`, shared with older copies) lives 24–30 h, spread per plugin.
- Multisite: at least one JPKCom plugin with updater 1.5+ must be network-active or active on the main site. A plugin that is active only on a subsite cannot serve updates (nothing is offered; nothing unverified is installed).
- Covered by `tests/test-updater-family.php`, identical in every JPKCom plugin (173 checks, red against 1.4.0; the three Git-worktree checks are red against 1.5.0). Measured live on WordPress 7.1.3, single site and multisite.

- **Namespace:** `JPKComGutenbergImgAltGitUpdate\JPKComGitPluginUpdater`
- **Manifest URL:** `https://jpkcom.github.io/jpkcom-gutenberg-img-alt/plugin_jpkcom-gutenberg-img-alt.json`
- Shared JPKCom updater (downstream copy of the upstream `jpkcom-post-filter` updater; do not edit per-plugin). SHA256 verification, `wp_safe_remote_get()`, URL validation, race-condition lock, 24 h cache, timing-safe `hash_equals()`. Checksum verification is **mandatory**: a missing or unfetchable `checksum_sha256` aborts the update instead of installing unverified code. The verified temp file is returned from `upgrader_pre_download`, so WordPress installs exactly the bytes that were hashed (no second download). Failed manifest fetches are negatively cached for 1 h.
- Hooks: `plugins_api`, `site_transient_update_plugins`, `pre_set_site_transient_update_plugins` (priority `PHP_INT_MAX`), `upgrader_process_complete`, `deleted_plugin`, `upgrader_pre_download` (priority `PHP_INT_MAX - 100`).

---

## Release Workflow

**Actions are pinned to commit SHAs.** Every `uses:` line in `.github/workflows/` references a 40-character commit SHA instead of a tag (`@v4`), with the version as a trailing comment. A tag is a movable pointer and can be repointed; a SHA cannot. Since the release workflow builds the plugin ZIP **and** the SHA256 checksum the auto-updater trusts, a compromised action would ship a tampered ZIP together with a matching checksum — the checksum secures the transport, the pinning secures the build. `.github/dependabot.yml` keeps the pins current weekly in one combined PR; when updating, always change the SHA *and* the version comment together.

**CI** (`.github/workflows/ci.yml`) runs on every pull request *and* on every push to `main` — a required status check only covers pull requests, so a direct push with bypass rights would otherwise skip the checks entirely. It runs `php -l` over all PHP files; flags invalid named arguments to internal PHP functions (catches `sprintf(format:, values:)` → `ArgumentCountError`, which `php -l` does not see); validates the YAML of every `.github` file; asserts every action is pinned to a 40-character commit SHA; and executes `tests/test-*.php` where present.

**Dependabot auto-merge** (`.github/workflows/dependabot-auto-merge.yml`) merges only `semver-patch` and `semver-minor`, and only PRs from `dependabot[bot]` in this repo — never from forks. Major updates get a comment and stay manual. Two repo settings are prerequisites, otherwise this is useless or outright dangerous: "Allow auto-merge" must be enabled, and branch protection must list `CI / Lint & Guards` as a **required status check** — without it `gh pr merge --auto` merges *immediately*, since there is nothing left to wait for. Together with `cooldown: default-days: 7` no action release is adopted during its first week.

Triggered by **pushing a `v*` tag**; the workflow creates the GitHub release automatically. Pipeline: setup PHP/Python/Pandoc/GraphViz → README metadata → slug-named ZIP → SHA256 → upload ZIP + `.sha256` → `plugin_<slug>.json` manifest → PHPDoc → deploy to `gh-pages`.

---

## Abilities API (since 1.1.0)

`includes/abilities.php` registers one read-only ability, `jpkcom-gutenberg-img-alt/list-images-missing-alt`,
in its own `jpkcom-media` category — **not** the `jpkcom-content` category the three content plugins
share, because this reports an editorial gap in the media library rather than published content, and
it is gated differently.

### Why this question and not "which images have no alt text"

The filter overwrites a rendered block's `alt` with the **attachment's** alt text, which makes the
attachment the single source of truth: setting it once fixes every block using that image, with no
post to re-save. What the mechanism cannot do is invent an alt where the attachment has none. That
residual gap is what the ability reports — a question this plugin is uniquely placed to answer.

### The one thing that must not drift

`jpkcom_gutenberg_img_alt_would_inject()` has to give the same answer as the injection itself, and
the injection is THREE gates, not one:

```php
$alt = get_post_meta( ... );                                // unserialises the row
if ( is_string( $alt ) && ! empty( $alt ) ) { ... }        // the filter
if ( '' === trim( $alt ) ) return $unchanged;              // the replacer
```

Three consequences a reasonable-looking check gets wrong:

- **An alt of the single character `0` is empty to PHP**, so nothing is injected. A check for
  `$alt !== ''` calls that image supplied.
- **An alt of only spaces** passes `! empty()` and is then stopped by the trim. A check mirroring
  only the first gate calls that image supplied too.
- **A serialised array or object** (written by code, never by the media modal) is a non-empty raw
  `meta_value`, but `get_post_meta()` returns it unserialised and the `is_string()` gate skips it.
  Before 1.2.0 the filter cast it and injected the literal word `Array`. A check on the raw row calls
  that image supplied; the predicate therefore runs `maybe_unserialize()` first and reports it as
  `not_text`.

Reporting an image as fine when the mechanism has nothing to inject for it is the one answer this
ability must never give, **because it is the answer that stops someone looking.**
`tests/test-abilities.php` executes both the predicate and the real replacer over sixteen awkward values
(raw rows go through a port of core's `is_serialized()`/`maybe_unserialize()` first) and compares them;
mutating the predicate to `$alt !== ''` reddens the `0` and whitespace cases, dropping the unserialise
reddens the five serialised non-text cases.
Verified at runtime for 1.1.0, by running the then `render_block` filter over a real `core/image`
block for each fixture and comparing what it did with what the ability said: zero disagreements.
Not repeated for 1.2.0's `render_block_core/image` hook; the gates the predicate mirrors are unchanged
and the test executes the real replacer.

> Firing `render_block` in a test needs **three** arguments — core's own duotone callback is registered
> there and requires the `WP_Block` instance. Two arguments fatal there and prove nothing.

### The SQL, and why it is SQL

The `not_text` branch mirrors `is_serialized()` (strict) for every type token except `s`. The token
is compared with `ASCII()`, not inside the `REGEXP`: `meta_value` has a case-insensitive collation,
so `'^[bid]'` would also match `I:42;`, which is text to PHP. `REGEXP BINARY` would fix that on
MariaDB but is an error on MySQL 8 (ICU). Checked against MariaDB 11.8 with the PHP rule over 21
values, zero disagreements; not run on MySQL. Known residue: the collation still makes `[0-9.E+-]`
accept a lowercase `e`, so an alt typed as e.g. `d:1e5;` would be listed although it injects.
The equality checks go through `LENGTH()` and
`HEX()` (since 1.3.0), because the collation also takes a non-breaking or zero-width space for an empty string and `0 ` for `0`.
The residue errs towards reporting, never towards a false all-clear.

SQL's `TRIM()` strips only spaces, PHP's `trim()` also tab, LF, CR, NUL and vertical tab. The value therefore runs through five nested `REPLACE()` before `TRIM()` (since 1.3.0; before, an alt of only tabs was not listed although nothing is injected for it). `REGEXP_REPLACE()` would be shorter but does not exist on MySQL 5.7. The characters are string literals and not `CHAR(9)`: that is a binary string, and MySQL 8 refuses a binary operand in `REGEXP`. `count` and `list` share the condition. `tests/test-list-query.php` runs the real statement on SQLite against the predicate; also compared with the PHP rule on MariaDB 11.8, not run on MySQL.

One statement rather than walking the library in PHP: the predicate needs `TRIM()`, which no
`meta_query` comparison expresses, and a page-by-page PHP filter would make `total` a guess. Scope is
`post_type = attachment`, an image MIME type, and status `inherit` or `publish` — trashed and private
uploads are nobody's publishing gap.

### Exposure

Default capability **`upload_files`**, not `read`. The content plugins publish what the site already
shows visitors; this walks the media library, where file names and unattached uploads are editorial
internals. `JPKCOM_GUTENBERG_IMG_ALT_ABILITIES = false` in `wp-config.php` suppresses registration;
`jpkcom_gutenberg_img_alt_ability_capability` and `jpkcom_gutenberg_img_alt_ability_meta` narrow it
further. Measured: anonymous and subscriber denied, author and admin allowed.

**`required_capabilities` (WordPress 7.2, since 1.2.4).** The registration loop also declares the capability as `required_capabilities`: `jpkcom_gutenberg_img_alt_ability_required_capabilities()` returns `[ jpkcom_gutenberg_img_alt_ability_capability_name() ]`, the same filtered value the permission callback checks. Core checks each declared capability with `current_user_can()` before the permission callback, which stays; on a missing one `wp_ability_permission_result` receives `false`. The REST list and `wp_get_abilities()` accept `has_required_capabilities=true` and then return only what the current user may run, and every REST item carries a `required_capabilities` field.

- **Read once, at registration.** The registry initialises at the earliest during `init`, so a filter callback added in a plugin file or a theme's `functions.php` counts. One added later still reaches the permission callback and can narrow the capability there, but it cannot loosen it below the declared one, because core checks both.
- **Only on 7.2.** Gated on `method_exists( 'WP_Ability', 'get_required_capabilities' )`. On 7.0 and 7.1 `WP_Ability` reports the unknown property through `_doing_it_wrong()` (measured on 7.0.3 and 7.1.5: the notice comes, the ability still registers), so nothing is declared there.
- **A blank capability declares nothing.** Core throws on a list that holds an empty or whitespace-only string, and the whole registration would fail; the permission callback still refuses everyone in that case.
- Tests: `tests/test-required-capabilities.php` runs in three processes (no `WP_Ability`, the 7.1 shape, the 7.2 shape) and asserts, for every filter value, that the declared list is exactly the capability the permission check asks `current_user_can()` for. Red against 1.2.3. Measured on 7.2-RC6 with a subscriber, contributor, author and administrator: the `has_required_capabilities` list, the REST list and the set the plugin's own permission callback allows were identical for every role; on 7.0.3 the plugin registers without `_doing_it_wrong()`.

> **The Abilities API messages stay English, in every language.** They are read by MCP clients and
> agents, and their wording is the feature. All 33 catalogue entries are untranslated on purpose —
> do not read an empty `msgstr` here as a backlog.

## Security Checklist

- `declare(strict_types=1)` in every PHP file
- Typed `render_block_core/image` callback; attachment id cast to `int`
- Only string meta values are injected (`is_string()`), never a cast array or object
- Alt text set through `WP_HTML_Tag_Processor::set_attribute()`, which escapes it and never
  interprets it — no regular expression touches the markup
- Updater: SHA256 verification + URL validation (audited separately)

---

## Tests

`tests/test-*.php` are plain PHP scripts without WordPress. The replacer needs core's real
`WP_HTML_Tag_Processor`, which `tests/bootstrap-html-api.php` loads from:

- **CI:** `.wp/wp-includes`, a sparse checkout of `WordPress/WordPress` pinned to the commit of the
  7.1.2 tag (`ci.yml`, step "Fetch the WordPress HTML API"). Bump that SHA *and* its comment together.
- **Locally:** `WP_INCLUDES_DIR=/path/to/wordpress/wp-includes php tests/test-alt-replacement.php`.

Without either the bootstrap **fails** the run instead of skipping it. It stubs only what the processor
calls for an `alt` and makes the misuse paths throw (`_doing_it_wrong()`, `esc_url()`). Run against
WordPress 7.0, 7.0.4, 7.1 and 7.1.2: all green. 7.0's `utf8.php` needs `_wp_can_use_pcre_u()` while
loading, so the bootstrap provides it.

---

## Release Checklist

1. Bump version in: header `Version:` + `Stable tag:`, `JPKCOM_GUTENBERG_IMG_ALT_VERSION`, `README.md`, `phpdoc.xml`
2. Add a `### x.y.z` block to `## Changelog` in `README.md`
3. Commit, tag `vx.y.z`, push the tag → the workflow builds and publishes everything
