# saola/admin v0.1.0-alpha.18

- A failed mail test is now reported to the application log with the mail server's reply; a message cancelled before sending logs a warning. The browser still receives only the generic notice.

Validation: 115 tests, 1186 assertions.

# saola/admin v0.1.0-alpha.17

- Enable `saola-admin.settings.mail_enabled` to expose Email configuration under System settings. Pick the Laravel environment configuration, SMTP over TLS or STARTTLS, or logging. SMTP passwords are encrypted at rest and masked in the settings editor. Administrators with system settings write access can send a test email using the saved configuration.
- Classic now uses the same media library picker with a clickable thumbnail and image preview for website and admin branding.
- Existing hosts with their own `mail` group can keep it by leaving the package setting disabled. Hosts using published Admin assets should republish the frontend sources, sync Admin language keys, and rebuild the Admin bundle.

# saola/admin v0.1.0-alpha.16

- Settings form: a localized text, textarea or URL field with no value of its own in the selected content language is left empty and shows the borrowed text as a greyed placeholder, with a hint that it is not set for this language. Before, the borrowed text was prefilled as the value and looked saved. Editor fields gain `inherited`.
- New field flag `localeFallback` (default `true`). With `false`, a language without its own value gets the field default instead of the default language's text. Branding `logo_text` uses it, so an unset language shows its own website name rather than another language's logo text.

Requires `saola/core` ^2.12. Validation: 112 tests, 1150 assertions; `tsc`, theme build tests (9). Gehihi and Lam Son settings/site suites green.

# saola/admin v0.1.0-alpha.15

- Branding (renamed "Logo & identity") gains `logo_text` (per language, empty means the website name) and `show_logo_text`, public like the other branding fields, so the logo image and the text beside it are set in one group. Applications that registered their own logo-text group can move its values into branding and drop it.
- SEO labels: OG title and description are labelled as homepage sharing fields; the OG image as the default sharing image for every page.
- Material settings page: groups are a vertical pill menu beside the form (Velzon `nav-pills`), a scrolling pill row below 992px. The resource list status tabs keep `.sa-admin-settings-tabs`.

Requires `saola/core` ^2.12. Validation: 111 tests, 1140 assertions; `composer validate --strict`. Gehihi and Lam Son: full suites green (917 tests each) and the Material settings page checked in the browser at desktop and 375px.

# saola/admin v0.1.0-alpha.14

`PublicSettings` becomes the default `__site` provider: every settings group with `public` fields, public fields only, resolved per content locale. Cached per version in the worker and in the Laravel cache, so a page costs one cache read and no queries. `DatabaseSettingsStore::update()` dispatches `SettingsUpdated`; saving a group with public fields bumps the version on every worker. `php artisan saola:site-refresh` does the same after seeds or manual DB edits. Disable with `saola-admin.settings.site_provider = false` when the application provides its own `SiteProvider`. `Pwa` reads the same cached source.

Requires `saola/core` ^2.12. Validation: 111 tests, 1138 assertions against saola/core 2.12.0 from Packagist; `composer validate --strict`, `composer audit`.

# saola/admin v0.1.0-alpha.13

The dictionary route is named `system.language.dictionary` and defaults to `GET /system/languages/{scope}/{locale}`. Applications with a published config can set `saola-admin.language.dictionary.prefix` to `system/languages` to adopt the new URL. Laravel callers should generate dictionary URLs using the new route name. The dictionary keeps its existing authorization and ETag behavior.

# saola/admin v0.1.0-alpha.12

- New Website settings group `pwa`: enable switch, name/short name/description (per language), theme and background colors, display mode, start URL and 192/512/maskable icons. Empty fields fall back to website name, description and favicon.
- The package serves `/manifest.webmanifest` and `/sw.js` from those settings (404 while PWA is off). Hosts add `{!! \Saola\Admin\Pwa::headTags() !!}` to `<head>`. The worker only makes the app installable; it does not cache offline.
- Validation: 107 PHP tests, 1,117 assertions. Gehihi integration: routes registered; layout tag verified with PWA off.

# saola/admin v0.1.0-alpha.11

- Shared `App.Admin.notify(message, kind)` toast feedback replaces transient content banners in Settings, CRUD, media, languages and shell for Classic and Material.
- Success/info notices expire after six seconds and pause while hovered or focused; warnings/errors remain dismissible. Duplicate results replace each other, retained form state does not announce twice, and leaving the shell clears notifications.
- Field validation remains next to its input with focus and accessibility links intact. Saving admin appearance carries its success notice through the shell reload.
- Validation: package PHP suite, 9 theme/runtime tests and TypeScript; Gehihi integration builds web/admin and passes 74 UI tests, including 8 feedback tests and local browser checks for fixed-position toasts without layout shifts.

# saola/admin v0.1.0-alpha.10

- Separate admin branding settings support normal, dark and compact logos, optional text beside the logo, and custom brand text with website fallbacks.
- Website settings include company/legal details, support contacts and website information. Admin branding remains private and uses system settings permissions.
- Classic and Material keep the logo text toggle and content together and refresh branding after saving.
- Validation: 106 PHP tests, 1,098 assertions, 9 theme build tests and TypeScript checks.

# saola/admin v0.1.0-alpha.9

- Public website media can opt into filesystem URLs with `media.public_disks`; uploads on those disks use public visibility so web servers/CDNs serve the bytes directly.
- `media.kind_directories` allows separate image, video, audio and document folders. Existing private disks and legacy content routes retain their behavior.
- Validation: 104 tests, 1,071 assertions, including direct static URLs, folder selection and unchanged trash/restore links. Gehihi integration checks branding/SEO URLs and migration from legacy storage.

# saola/admin v0.1.0-alpha.8

- CRUD routes declared through the System builder carry explicit READ/CREATE/UPDATE operations. Dynamic bulk/state endpoints retain per-record DELETE/RESTORE/FORCE_DELETE checks in ResourceStore.
- Includes fixes since alpha.7 for list reload URLs, Material page headings/breadcrumbs/content, the website header link, empty lists and narrow tables.
- Validation: 103 tests, 1,064 assertions. Requires the existing core ^2.5 API; Gehihi integration is checked against core 2.7 and compiler 3.0.

# saola/admin v0.1.0-alpha.7

Breaking: admin UI is registered as arrays, modules hold no UI classes. See docs/RESOURCES.md and docs/ADMIN_REGISTRY_PLAN.md.

- `Saola\Admin\Admin::menu/group/list/form()` from a module's `ModuleServiceProvider::menus()`; checked at boot. Fields carry `type`, `rules` (Laravel, server + browser), `messages`; options/save/prepare/query are `[Service::class, 'method']`; writes go through the module's core service, so repository events fire.
- `Saola\Admin\Http\AdminController` (extends core's `AdminController`): `routes($m)` declares the CRUD routes on the module's own route group. `admin:install` points `App\Http\Controllers\AdminController` at it; `admin:doctor` checks.
- `->menu()->list()->form()` on a route-builder module (macros, needs core with `Router::macro()` and the `routes()` alias of `group()`): key = route name without the context, nested modules give dotted keys (`products.categories`) and the nearest ancestor with a menu becomes its sidebar group. `AdminRegistry::routeKey()` maps a route name to its key.
- List/form data travels only with the page URL (SSR + `@await` JSON); `/_api` takes writes only (no GET). `AdminRegistry::toArray()` removed; client rules/messages are filtered (`clientRules()`/`clientMessages()`).
- Removed: `Pages\*` (except `ResourceDocument`), `Users\*`, `PageController`, `ResourceController`, `HostScreenController`, `admin:make:resource|screen` and stubs, routes `/{prefix}/{page}` and `/{prefix}/_api/resources/*`, config `panel.pages|icons|discover`, `users.*`, `generator.*`.
- Requires saola/core ^2.5 (`Http\Controllers\AdminController`, `Router::macro()`).

# saola/admin v0.1.0-alpha.6

- Pages are discovered: every instantiable `Page`/`Resource` under `app/Modules/*/{Resources,Pages}` registers itself; `panel.pages`/`panel.icons` become optional. Menu data lives on the class (`NavigablePage::navigation()`: icon, order, hidden).
- `Resource::abilityPrefix()` authorizes `{prefix}.view|create|update|delete|restore` without a Policy (a registered Policy still wins).
- `ModulePage::module()` lets `HostScreenController` find a screen's Page; `pageKeys()` is now optional.
- Project views: custom inputs (`views/inputs/{template}`), list cells (`views/columns/{renderer}`) and a whole Resource screen (`views/resources/{key}`), SSR + hydrate + CSR.
- Generators `admin:make:resource Module/Name` (fields from the table) and `admin:make:screen Module/slug`, overridable stubs, `saola-admin.generator` prefixes.
- Republish theme sources (`admin:publish`): `components/input.sao`, `components/manager.sao` and `pages/resource.sao` changed in both themes.

# saola/admin v0.1.0-alpha.5

- Users: base `Saola\Admin\Users\UserResource` (name, email, password, trash). A host extends it, adds its own columns and registers the subclass in `panel.pages` with `users.enabled=false`; see docs/USERS.md.

# saola/admin v0.1.0-alpha.4

- Theme view names follow the source path: `admin.themes.<theme>.*` (was `admin.<theme>.*`); host sao.config.json must use the `admin.themes.*` keys and `admin/themes/<theme>` Blade directories. Shared screens stay in `pages/`; `modules/` is for host screens (`panel.host_modules`).
- Inputs: one file per type in `components/inputs/`; `components/input.sao` only lists the kinds and includes `inputs/{template}` (fallback `text`).
- Placeholders: settings fields accept `placeholderKey`; defaults, languages, media and search now carry placeholders (vi/en).
- Table edges align with the card's 16px gutter.
- Languages: optional country and currency per locale (migration `add_locale_country_currency`); settings store sanitizes `richtext` values.

# saola/admin v0.1.0-alpha.3

Settings: new write-only `secret` field type (encrypted with APP_KEY, masked on every read, never public or localized; blank keeps the stored value).

# saola/admin v0.1.0-alpha.2

Host-screen mechanism (`panel.host_modules`, `HostScreenController`), one-table permission `matrix` input (`Resource::fieldMatrix`), `.sao` themes in script-first layout, `admin` prefix as the default panel path. Requires `@saolabs/client` v1.4.0 (adds `App.Admin`); v1.3.0 is not enough.

Install this release with `composer require saola/admin:0.1.0-alpha.2`, compiler `^3.0`, client GitHub tag `v1.4.0` and builder GitHub tag `v1.2.0`. Existing publications keep their customized files through the source publisher. Run publication dry-run, migrate, language sync and rebuild explicitly. The alpha.1 and previously unreleased sections below are historical scope notes; their source additions are included in alpha.2.

# saola/admin v0.1.0-alpha.1

First installable alpha: source ownership/publishing, admin shell and read-only Resource renderer, DB translations with JSON preview/draft/publish, schema-based Settings editor and scoped host User directory. User create/update/password, role/grant UI, translation UI/AI, upload and audit are not part of this alpha. Panel and user directory are disabled by default.

## Coordinated dependencies

| Component | Minimum tested version / distribution |
| --- | --- |
| PHP | 8.3; CI also runs 8.5 |
| Laravel / Testbench | 12 / 10 and 13 / 11 |
| saola/core | 2.4.0, Composer/Packagist |
| saola/compiler | 3.0.0 for compiling .sao, Composer/Packagist |
| @saolabs/client | GitHub tag v1.3.0, includes built dist |
| @saolabs/builder | GitHub tag v1.2.0 |
| Database validation | SQLite; MySQL/Postgres concurrency not certified |

Compiler 3 is a deliberate major: bare __() in .sao now emits text()/Helper.text() for key-to-text DB catalogs. Existing templates using Laravel translation files must use trans()/choice() explicitly. Laravel __() outside .sao is unchanged. Do not mix older core/compiler/client with the alpha's compiled views.

## Install

After Packagist indexes this repository and tag:

```bash
composer require saola/admin:0.1.0-alpha.1
composer require --dev saola/compiler:^3.0
```

Before the initial Packagist submission, consumers can use the same public GitHub tag via a VCS repository:

```bash
composer config repositories.saola-admin vcs https://github.com/saolabs/admin.git
composer require saola/admin:0.1.0-alpha.1
```

Frontend tool versions are pinned to GitHub release tags for this coordinated alpha; this does not claim an npm registry publication. The workbench package.json is private. See [installation](docs/INSTALLATION.md) for frontend dependencies, host document, guard/Gate, scopes, source publishing, migration/sync and build. Installing or publishing source does not grant an operator, alter host auth, rename old DB tables or automatically migrate/synchronize data.

## Release verification

The PHP suite uses the package's own Composer dependencies and a committed host fixture. Laravel 12 and 13 are checked independently. CI adds the PHP 8.3/8.5 matrix, installed frontend package build, live disposable SQLite HTTP and extracted Composer ZIP inventory/idempotent source publication. The ecosystem client suite additionally covers actual SSR/hydrate/CSR, form/language/navigation guards and private projections.

No test credentials or database are installed into a consumer. Theme support consists of stable layout/slots/tokens and isolated assets; theme management will be a separate package. Production auth/scope integration, mobile/theme overrides and MySQL/Postgres concurrency remain host/release validation work before a stable admin release.

## Unreleased — language management

Source after alpha.1 adds the language management page, locale metadata and DB defaults for UI/fallback/content, actor-bound JSON download/upload preview/draft/publish and separate capabilities. Requires the additive locale-management migration, frontend publish/build and language seed sync. This is not included in the alpha.1 Packagist tag and no replacement tag has been published. See [language management and upgrade](docs/LANGUAGE_MANAGEMENT.md).

## Unreleased — settings groups and media library

Source after alpha.1 includes Website/System settings subgroups and one shared set of operational settings. A reusable media library/picker provides upload, search/type filters, metadata revision checks, recoverable trash and selection for branding/SEO. Requires the media migration, host Gates, source publish/build and language sync. Media bytes live on a Laravel filesystem disk, outside frontend source; public UUID URLs remain stable across metadata changes, trash and panel disablement. No new release tag or Packagist publication was performed. See [media integration](docs/MEDIA_LIBRARY.md).

Source theme update (unreleased): UI now lives in admin/themes/{theme}/, with Classic retained and Material using supplied distribution assets. See docs/THEMES.md for manifests, context selection, independent CSS and ownership-preserving source migration. This does not change an existing release tag.


## Unreleased — reusable inputs and interface consistency

The package now includes Classic/Material under `resources/saola/admin/themes/{name}`, shared view controllers, declarative Resource list/form definitions and 26 input presets. Form sections/tabs, scoped relation options, array/JSON values, media selection and basic Markdown/HTML source editing use one implementation across themes. HTML source editing is not WYSIWYG; relation options are bounded, not remotely paginated.

Interface review corrected dropdown anchoring/arrows, removed redundant signed-in captions, compacted media/search/empty states and language toolbars, and added consistent feedback severity and Settings field-error focus/discard reset. See [UI contract](docs/UI_CONTRACT.md) and [Resource integration](docs/RESOURCES.md). These source changes do not publish a release or expand the capabilities of an existing tag.

## Unreleased — context package source builds (P4)

Composer metadata now exposes the context manifest and its type entry. The matching builder can build installed package sources with per-file project overrides, generated aliases/declarations, isolated theme assets and separate theme registry chunks. The matching core resolves generated CSS sources; admin exports the selected theme and trusted bundle URL classifications through request-scoped shared data. `admin:doctor` supports this source mode without requiring a source publication. Existing managed publications continue until deliberately migrated. See [installation](docs/INSTALLATION.md).

Requires the coordinated P1/P4 client, core and builder sources; no release tag was changed. The client source fixtures were updated to register the P3 `App.Admin` namespace and constructor correctly.

## Unreleased — canonical app source migration

The `_shared/app` re-export tree has been removed from runtime source. Manifest renames and publisher ownership checks migrate old publications into `app/`, aborting on local changes or custom bootstrap imports of removed paths. Templates consume `App.Admin`; client fixtures now import canonical source. Gehihi was migrated through the publisher, retaining its bootstrap, with the matching local client archive installed for factory support. Registry tags have not been updated; run the host's installed-client runtime check before accepting a build.
