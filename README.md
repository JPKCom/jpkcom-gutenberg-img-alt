# JPKCom Gutenberg Image Block Alt-Attribute

**Plugin Name:** JPKCom Gutenberg Image Block Alt-Attribute  
**Plugin URI:** https://github.com/JPKCom/jpkcom-gutenberg-img-alt  
**Description:** SEO-friendly, dynamic updates for image block alt-attribute texts.  
**Version:** 1.2.4  
**Author:** Jean Pierre Kolb <jpk@jpkc.com>  
**Author URI:** https://www.jpkc.com  
**Contributors:** JPKCom  
**Tags:** Gutenberg, SEO, Image, Block  
**Requires at least:** 7.0  
**Tested up to:** 7.2  
**Requires PHP:** 8.3  
**Stable tag:** 1.2.4  
**License:** GPL-2.0-or-later  
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html  
**Update URI:** https://github.com/JPKCom/jpkcom-gutenberg-img-alt

SEO-friendly, dynamic updates for image block alt-attribute texts.


## Description

SEO-friendly, dynamic updates for image block alt-attribute texts.

The plugin takes the alt text of every Image block from the media library when the page is rendered. Changing the alt text there changes it in all posts that use the image; an alt text entered in the block itself is replaced. If the media library has no alt text, the block stays as it is.

A block in which the image is **marked as decorative** (WordPress 7.2, option *Mark as decorative* in the block settings) keeps its empty alt attribute. An image that only has an empty alt text in the block, without that mark, still receives the text of the media library.


### Documentation

**API Documentation:** Complete PHPDoc-generated API documentation is available at:
[https://jpkcom.github.io/jpkcom-gutenberg-img-alt/docs/](https://jpkcom.github.io/jpkcom-gutenberg-img-alt/docs/)


## Installation

1. In your admin panel, go to 'Plugins' > and click the 'Add New' button.
2. Click Upload Plugin and 'Choose File', then select the Plugin's .zip file. Click 'Install Now'.
3. Click 'Activate' to use the plugin right away.


## Changelog

### 1.3.0 (unreleased)
* Fixed: an image marked as decorative in the Image block (new in WordPress 7.2) received the alt text of the media library anyway, against the editor's choice. Such an image now keeps its empty alt attribute. Images with an empty alt text but without the mark, and all images saved before WordPress 7.2, behave as before
* Fixed: the ability `jpkcom-gutenberg-img-alt/list-images-missing-alt` did not list images whose alt text consists only of tabs or line breaks, which an import can leave behind. The plugin inserts nothing for them, so they belong in the list. In return, an alt text that is only a non-breaking or zero-width space, or a `0` followed by a space, is no longer listed, because the plugin does insert it
* Changed: the description of the ability mentions decorative images
* Fixed: every JPKCom plugin looked up the address of the update server on every page view. That normally takes milliseconds, but while the name service (DNS) of the server did not answer, each plugin delayed every page by up to ten seconds. The lookup now only happens when updates are actually requested (updater 1.5.2)
* Fixed: after a failed request to the update server, "View details" and a clicked update of a JPKCom plugin were refused for up to an hour with a message about a failed security verification, and `wp plugin update <plugin>` answered "already updated". All three now ask the server again, and say that the update information is not available if that is the reason; `wp plugin update <plugin>` then ends with an error (exit code 1) instead of success. The checksum check of every package is unchanged
* Added: "Check again" on the Updates screen now also asks for new versions of the JPKCom plugins. Until now a new release could take up to 30 hours to appear there

### 1.2.4
* Added: on WordPress 7.2 the ability declares the capability it needs (`upload_files`, or what the `jpkcom_gutenberg_img_alt_ability_capability` filter returns) as `required_capabilities`. WordPress checks it before the permission check of the ability, which stays as it is, and the abilities list over REST with `has_required_capabilities=true` shows each user only the abilities they may run. Nothing changes on WordPress 7.0 and 7.1
* Fixed: a JPKCom plugin installed as a Git worktree or submodule, where `.git` is a file rather than a folder, is now recognised as a version-control checkout and is no longer offered the release package, which would have replaced the working tree. WordPress 7.2's own automatic updater checks the same way (updater 1.5.1)
* Changed: `Tested up to` raised to WordPress 7.2 (tested against 7.2-RC6), and tested with WP-CLI 3.0.1

### 1.2.3
* Added: updates for inactive JPKCom plugins. WordPress never runs the code of a deactivated plugin, so its own updater never ran and it was never offered an update. Every JPKCom plugin now ships updater 1.5.0; one copy answers for all installed JPKCom plugins, active or not, with the update row, the icon and "View details". The SHA-256 check applies to an inactive plugin exactly as to an active one. On multisite, at least one JPKCom plugin must be network-active or active on the main site
* Security: the stored list of plugin updates no longer contains JPKCom download URLs; they are added back only while a JPKCom updater is loaded, so a request without one cannot install an unverified package. The checksum check now also verifies a package another plugin supplied instead of accepting it, and recognises every GitHub address of a release file
* Changed: plugins installed as a Git (or other version-control) checkout or in a renamed folder are told about a new release but never updated automatically, because an update would delete the checkout or the renamed folder. Update information is fetched only for users who can update plugins, in WordPress's update cron and in WP-CLI, never for anonymous visitors

### 1.2.2
* Added: a plugin icon. The update manifest now points WordPress to the JPKCom logo, so the Updates screen (Dashboard → Updates) shows it next to this plugin instead of the generic pattern wordpress.org generates from the slug

### 1.2.1
* Security: the plugin header now carries `Update URI: https://github.com/JPKCom/jpkcom-gutenberg-img-alt`. Without it, WordPress also asks wordpress.org for updates under this plugin's slug, so a same-named plugin published there with a higher version would be offered as an update of this one. With the header, wordpress.org answers nothing for this plugin and updates come only from this repository
* Changed: the updater keeps its manifest cache, its failure marker and its fetch lock in site transients. On multisite the network now fetches the manifest once instead of once per site; on a single site nothing changes. The old per-site entries expire on their own within a day
* Changed: the release workflow downloads phpDocumentor from a fixed GitHub release and verifies its SHA-256 before running it, instead of executing whatever phpdoc.org serves that day. No effect on the shipped plugin
* CI: `shivammathur/setup-php` pinned to 2.40.0

### 1.2.0
* Changed: the alt text is now set with WordPress' HTML Tag Processor (`WP_HTML_Tag_Processor`) instead of a regular expression. The expression only handled the exact markup core produces and failed silently on anything else: it could overwrite a `data-alt` attribute instead of `alt`, found nothing when another attribute contained a `>` or when `alt` was single-quoted, bare or upper-case, and could pick up an `<img` inside a comment or an attribute value. The Tag Processor parses the block like a browser does and avoids all of these
* Changed: an image block whose `<img>` has no `alt` attribute at all now receives one. Previously only an existing attribute could be rewritten
* Changed: only the first `<img>` of a block is changed — a core Image block renders exactly one
* Changed: the filter hooks `render_block_core/image` instead of the generic `render_block`, so it no longer runs for every other block on the page
* Fixed: an alt text that literally contains an entity such as `&amp;` is now escaped completely and shown as typed; `esc_attr()` left such sequences alone
* Fixed: an alt text stored as an array or object — possible only when code writes `_wp_attachment_image_alt` directly, never through the media library — was cast to a string and injected as the literal word `Array`, together with a PHP warning. The filter now injects only text values and leaves the block unchanged otherwise
* Changed: the ability `jpkcom-gutenberg-img-alt/list-images-missing-alt` reports such images too, with the new `reason` value `not_text`. It reads the stored value the way `get_post_meta()` does, so an image is never reported as fine when the plugin has nothing usable to inject for it
* Tests: the replacement tests now run against WordPress' real HTML Tag Processor — CI checks out the HTML API from WordPress 7.1.2, pinned to its commit — and cover each markup case above. The agreement check between the ability and the injection now also covers serialised arrays, objects, integers, booleans and `null`, serialised strings, and text that only looks serialised

### 1.1.0
* Added: a read-only WordPress Ability, `jpkcom-gutenberg-img-alt/list-images-missing-alt`, so an AI assistant, an MCP client or REST automation can ask which images this plugin has nothing to inject for. That is a more useful question than "which images have no alt text": because the plugin takes the alt text from the **attachment** at render time, setting it once fixes every block that uses that image — no post has to be re-saved and no block markup has to be touched
* Added: three values that look set in the media library but are not are reported and named rather than counted as fine. A single `0` is treated as empty by PHP and therefore skipped by the injection; alt text consisting only of spaces is skipped as well; and an image that never had alt text saved is a third, distinct case. Each is reported with a `reason`, so it is clear whether the field is empty or filled with something that does not work
* Added: the ability requires the `upload_files` capability — deliberately stricter than the sibling JPKCom plugins, which publish content the site already shows to visitors. This one enumerates the media library, so subscribers are excluded. It can be switched off entirely with `define( 'JPKCOM_GUTENBERG_IMG_ALT_ABILITIES', false )` or narrowed further through a filter
* Added: `Text Domain` and `Domain Path` headers, plus a translation template. The plugin had no translatable text at all before this release
* Changed: WordPress 7.0 is now the minimum

### 1.0.9
* CI: the release manifest declared `"network": true` for this plugin. The generator fell back to `true` when the plugin header carries no `Network:` line — which is the case here and is WordPress' own default for *not* network-only, so the fallback was inverted. The manifest now says `false`. This is metadata hygiene rather than a functional fix: WordPress derives network-only status from the plugin header via `is_network_only_plugin()`, not from the update manifest, and the bundled updater already defaulted to `false` on its own. A release is needed for it to take effect because the manifest is only regenerated on a tag push
* CI: the lint and guard workflow now also runs on pushes to `main`. The required status check only ever applied to pull requests, so a direct push with bypass rights skipped every check

### 1.0.8
* Fixed: alt text containing `$1`, `${1}`, `$2` or `\1` corrupted the rendered image tag. Those sequences are backreferences inside a `preg_replace()` replacement string, so ordinary editorial text — a price, a version number — was substituted with part of the matched `<img>` tag instead of being inserted literally. In the `$2` case the tag was closed early and the remainder leaked onto the page as visible text. The replacement now runs through `preg_replace_callback()`, which never interpolates. Thanks to [@yoldaolmak](https://github.com/yoldaolmak) (Kemal Kaya) for finding and fixing this
* Changed: an alt text consisting only of whitespace no longer overwrites the alt attribute already present in the markup
* Added: `tests/test-alt-replacement.php` regression tests for the replacement helper (group references kept literal, attribute escaping, whitespace-only input, images without an alt attribute, multiple images per block)
* Hardening: the new replacement helper is guarded with `function_exists()` so a duplicate plugin copy cannot trigger a redeclare fatal

### 1.0.7
* Changed: `Tested up to` raised to WordPress 7.1
* Changed: the bundled updater's runtime floor now matches the plugin's own minimum. It bailed out below WordPress 6.8 while the plugin header has required 6.9 for several releases, so the check could never fire on a supported installation
* CI: the release manifest's fallback values for `requires` and `tested` now say 6.9 and 7.1. They only apply when the README metadata cannot be read, but a stale fallback would have published a minimum the plugin no longer supports

### 1.0.6
* Added: plugin banners (`assets/banner-1544x500.avif`, `assets/banner-772x250.avif`) — a plain `#3c4955` surface with no lettering. The update manifest already advertised these two URLs, but nothing was published under them, so the plugin card in wp-admin had a broken banner

### 1.0.5
* CI: the release step no longer copies the staging directory into itself, so the ZIP has no empty `jpkcom-gutenberg-img-alt/jpkcom-gutenberg-img-alt/` folder
* CI: bumped the pinned GitHub Actions (checkout v7.0.1, setup-python v7.0.0, action-gh-release v3.0.2, fetch-metadata v3.1.0), still pinned to full commit SHAs
* CI: the release ZIP now excludes the development-only `tests/` and `tools/` directories
* CI: security and regression tests now run on every pull request, where a plugin has them

### 1.0.4
* Security: update packages are now verified *before* installation — the verified file is handed to WordPress instead of being downloaded a second time, so the bytes that were checked are the bytes that get installed
* Security: a missing or unfetchable SHA-256 checksum now aborts the update instead of installing unverified code (previously it silently skipped verification)
* Security: pinned every GitHub Action to a full commit SHA and added Dependabot with a 7-day cooldown, so a moved tag can no longer change the release build
* Security: tightened which download the updater claims, so sibling plugins cannot match each other's package
* Fixed: `sprintf()` calls in the updater bound named arguments to a variadic parameter, which raises `ArgumentCountError` on PHP 8.3
* Fixed: the "View Details" modal could fail with a `TypeError` when the manifest omitted `requires_plugins`
* Performance: a failed manifest fetch is now cached for an hour instead of being retried on every admin request
* Added: CI workflow on every pull request (PHP lint, named-argument check, YAML validation, action-pinning guard)

### 1.0.3
* Docs: linked the published PHPDoc API documentation

### 1.0.2
* Added secure self-hosted plugin updates via GitHub with SHA256 checksum verification
* Added an automated release workflow (builds the ZIP, generates the manifest and deploys to gh-pages on tag push)
* Raised the minimum WordPress version to 6.9 and "Tested up to" to WordPress 7.0
* Switched license metadata to the SPDX identifier `GPL-2.0-or-later` with the HTTPS license URI
* Added PHPDoc-generated API documentation, built and deployed to gh-pages on release
* Hardening: enabled `declare(strict_types=1)` and added precise closure parameter/return types

### 1.0.1
* Replacement bugfix

### 1.0.0
* Initial Release
