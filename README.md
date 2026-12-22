# LanaiCMS

Lanai Content Management System

## What's new in 3.4b

Since 3.3b, LanaiCMS has gained a module scanner, a ZIP installer and built-in support for search-friendly page URLs. You can run the core site without installing any optional packages.

**Upgrading from 3.3b?** Back up your files and database, preserve `config.inc.php` and your uploads, then follow the [3.4b upgrade steps](#installing-or-upgrading-to-34b). Run the database upgrade once through administration or the CLI, even if you don't plan to install SEO Manager.

### Changes for site administrators

- **Module discovery.** Open **Modules** to find trusted modules copied into `modules/`. The scanner reads metadata without running the module's PHP code. You can register a module or launch its own installer.
- **Package management.** Upload an original release ZIP to install or update an extension. Lanai checks its SHA-256 digest against the release catalog and checks dependencies. The upload page no longer lists available packages. **Manage installed packages** appears after installation and lets you disable or re-enable extensions without deleting their data.
- **Optional extensions.** SEO Manager and Shop ship separately from core. The eBay Connector requires Shop. See [package setup](#optional-packages-in-34b) for installation order and requirements.
- **Installation and upgrades.** The setup wizard verifies the site URL and file paths and protects an existing configuration. Full administrators can now run the 3.3b database upgrade from the settings screen or the command line.

### Changes for editors and visitors

- **Search and sharing.** Core handles page URLs, redirects, metadata, sitemaps and crawler rules. The optional [SEO Manager](#seo-manager) adds an editor assistant, site audits and Google Search Console integration. Existing public routes continue to work when the manager is disabled.
- **Image loading.** Media can generate 640 and 1280 pixel variants of eligible JPEG and PNG uploads. The Bootstrap theme prioritizes the first carousel image, loads later slides on demand and defers scripts.

### Changes for developers

- Added [PHP 8.3 checks](#php-83-checks) for syntax and runtime compatibility, plus regression tests for database metadata, the 3.4b upgrade, module discovery and package installation.
- Added a [release builder](tools/RELEASE.md) that can produce the core ZIP from a clean checkout. Building the separate extension ZIPs also requires their source files.

## Runtime requirements

- PHP 8.3 with the `mysqli`, `mbstring`, `xml`, and `gd` extensions enabled.
- MySQL or MariaDB, configured through the `mysqli` ADOdb driver.
- `short_open_tag` is not required and should remain disabled.
- Media and Explorer uploads require `fileinfo`; Explorer ZIP downloads require `zip`.

### PHP 8.3 checks

Run `bash tests/check-php83.sh` with PHP 8.3 CLI. Set `PHP_BIN` to select an alternate PHP executable. The script checks PHP syntax and runs the database-independent suites with full error reporting and short tags disabled. Tests also require PDO SQLite, DOM, SimpleXML, fileinfo and ZIP.

For the separate MySQL or MariaDB metadata regression, set `LANAI_TEST_DB`, `LANAI_TEST_USER` and, if needed, `LANAI_TEST_PASSWORD` for a local test database. Run `php tests/mysqli_metadata.php`. The database user must be able to create temporary tables.

## Module discovery

Module discovery is included in 3.4b. A fresh installation needs no separate discovery update.

### Add a module

1. Use only trusted code. Extract the module so its base file is modules/example/module.php. Copy any separate assets to their documented locations. Zip files sitting inside modules/ are not scanned.
2. Sign in as a full administrator. Open Modules or select Scan again. The page checks the top level of modules/ for new folders. It reads metadata without including candidate PHP files.
3. Choose Install module to register and enable a conventional module. A legacy module with setting/install.php offers Start installer instead. Follow its setup instructions. A legacy installer is responsible for registering itself. Its setup access lasts 30 minutes for the current administrator.
4. Open settings to finish any module-specific setup. Public modules can be linked from the menu using module.php?modname=example. Inspect the module's permissions and publication settings before adding a public link.

Built-in modules are excluded from discovery. Shop retains its existing setup screen. SEO Manager and the nested eBay Connector retain their package controls. Manage packages still verifies matching release ZIPs. A copied folder has no ZIP checksum verification. Placing PHP files on a web server is a trust decision even before registration. Discovery is not a sandbox.

### Optional demo

Extract Lanai-Hello-Module-Example.zip at the site root. Open Modules and click Install module beside Hello Lanai. The administrator-only confirmation page verifies that registration worked. The demo has no public page or custom tables. Use the existing Modules controls to disable it.

### Folder structure for developers

Use an identifier starting with a letter and containing only letters, numbers and underscores, up to 50 characters. Provide module.php and at least one of index.php, setting/index.php or setting/install.php. For public pages include language files for the site's supported locales. Protect administrative files against direct access. Require full administrator privileges and CSRF checks for state changes. Keep installation routines idempotent.

Optional modules/example/lanai.json

```json
{
  "id": "example",
  "name": "Example",
  "version": "1.0.0",
  "core": "3.4b",
  "requires": {},
  "setup": "Open settings to configure the module."
}
```

The ID must match the folder. For a dependency use a minimum version such as `"requires": {"shop":"8.5.0"}`. The scanner ignores arbitrary entry paths and settings links in metadata. Correct missing files, invalid metadata, symbolic links and dependency errors before rescanning. Generic registration adds the module to the existing registry. It does not generate database tables, sidebar entries or a public menu automatically.

## Optional packages in 3.4b

Use **Modules → Manage packages / Upload ZIP** as a full administrator. The PHP ZIP extension is required to upload packages. After installation, select **Manage installed packages** to open settings or enable and disable packages. Upload the original archive from the matching release. Back up files and the database first. Package installation replaces package files and preserves database records. Disabling hides functionality while retaining settings and content. On shared hosting, check PHP write access to modules and the destination asset directories.

SEO Manager and Shop install independently. For Shop, open its settings and select Install Shop or Upgrade Shop if prompted. Shop 8 adds eBay automation, separate website allocations for linked listings, promotions, reports and saved cart recovery alongside member order history, shipment tracking and returns. It supports manual payment, Interac e-Transfer, Stripe and PayPal, with optional Canadian shipping and tax calculations. Review stock and SMTP settings before enabling it under Shop → Orders. Install the optional eBay Connector after Shop. Open Shop and apply any requested table update before enabling imports. Disable the connector first if disabling Shop. Remove any public menu links to a disabled Shop.

## SEO Manager

After installing the optional package, full administrators can open **Site → SEO Manager** at `setting.php?modname=seo`. New installs include SEO storage. When upgrading from 3.3b, follow the [database upgrade steps](#installing-or-upgrading-to-34b). The upgrade creates the prefixed `seo_routes` table and adds nullable `conSeo`, `mtaSeo` and `mtaSeoHistory` columns to the prefixed content and meta tables. Existing pages work before this upgrade.

Set a homepage title, default description and homepage canonical URL. Open **Content → Edit → SEO** for individual page overrides. Blank fields use the page title, a plain-text excerpt and the configured site URL. The site-wide indexing switch overrides individual page preferences. Use noindex to discourage indexing and keep the page crawlable so crawlers can read the directive.

### Performance and Core Web Vitals

Open **SEO Manager → Core Web Vitals** and choose the homepage or a published Content page. **Open live check** opens an administrator-only overlay for that visit using the bundled [web-vitals 5.1.0 library](https://github.com/GoogleChrome/web-vitals/tree/v5.1.0). Use a current Chromium browser, wait for content to appear, then click or type on the page. Interaction to Next Paint needs an interaction. Unsupported or unobserved metrics may stay pending. The overlay sends no measurements to LanaiCMS or Google. Normal visitors do not load the measurement scripts.

For optional real-user results, enable the [Chrome UX Report API](https://developer.chrome.com/docs/crux/api), set `LANAI_CRUX_API_KEY` in the PHP service environment and enable PHP cURL. This separate API key is independent of Search Console OAuth. An administrator can request a public page or the entire origin, including other installations on the same host. Reports show 75th-percentile values over the returned 28-day window. Low-traffic pages may have no data. The [Core Web Vitals thresholds](https://web.dev/articles/defining-core-web-vitals-thresholds) apply to real visits. A single local visit is only a diagnostic.

- Deploy `assets/.htaccess` along with the static files. Apache can gzip CSS, JavaScript and SVG using mod_filter and mod_deflate. With mod_headers, static assets under `assets/` cache for one hour and fonts for seven days. Other servers need equivalent settings. Keep session-dependent HTML private. The Bootstrap theme uses external page styles, local WOFF2 fonts with TrueType fallback, and prioritizes the first carousel image.
- On Bootstrap sites with custom public modules using the legacy calendar, set `$cfg_public_calendar = true;` in `config.inc.php`. The admin calendar remains available.
- GD can generate 640px and 1280px variants for new JPEG and PNG media uploads when the source is wider and the result is smaller. Original files remain available. New editor insertions and Bootstrap carousel slides can use these variants. Existing article markup and external images are unchanged.
- Run `php modules/seo/tests/vitals_test.php` with GD enabled to check image variants and metric classifications.

### Google Search Console (optional)

Open **Site → SEO Manager → Search Console** as a full administrator. The local SEO tools continue to work without Google credentials. This integration uses PHP cURL and a configured HTTPS base URL. No database migration is needed.

1. Enable the [Google Search Console API](https://console.cloud.google.com/apis/library/searchconsole.googleapis.com) in a Google Cloud project. Configure the OAuth audience and consent screen. Add your Google account as a test user if the app is in testing.
2. Create a Web application OAuth client using [Google’s server-side OAuth guide](https://developers.google.com/identity/protocols/oauth2/web-server). Register the exact redirect URI displayed in SEO Manager, including the installation subdirectory and query string. For example, `https://example.org/cms/setting.php?modname=seo&mf=console`. Use the same HTTPS origin for the administrator session.
3. Enter the client ID and client secret under **Google OAuth credentials** and click **Save credentials**. PHP needs write access one directory above the document root. The private file (`.lanai-gsc-<installation path hash>.json`, mode 0600) contains the secret in plain text. Keep it outside all served directories and repositories. If you move the installation, save the credentials again. A complete pair of PHP environment variables `LANAI_GSC_CLIENT_ID` and `LANAI_GSC_CLIENT_SECRET` takes precedence and disables the form.
4. Connect a Google account with access to a verified domain or URL-prefix property covering the installation. Select the property if several match. **Refresh properties** reloads access after a verification or permission change.

The default scope is `webmasters.readonly`. Checking **Allow sitemap submission** requests `webmasters` access. Submission only occurs when you explicitly press **Submit LanaiCMS sitemap** on the Sitemaps tab. This sends the installation’s `seo-sitemap.php` URL. See [Google’s sitemap submission reference](https://developers.google.com/webmaster-tools/v1/sitemaps/submit).

Access tokens stay in the current PHP session. Signing out or disconnecting clears local access. Reconnect when the short-lived grant expires. There is no background sync or refresh token storage. To revoke the Google grant, use [Google Account connections](https://myaccount.google.com/connections).

**Performance** shows finalized web search data for the selected property, including any other paths or subdomains it covers. The 7, 28 and 90 day windows end three days before today in Pacific time and compare against the preceding period. The two charts show daily clicks and impressions. CTR uses total clicks divided by impressions and average position is weighted by impressions. Opportunities are suggestions based on the first 1,000 page rows, with at least 100 impressions and under 2% CTR. [Search Analytics](https://developers.google.com/webmaster-tools/v1/searchanalytics/query) can omit some rows. **URL inspection** uses [Google’s indexed version](https://developers.google.com/webmaster-tools/v1/urlInspection.index/inspect) of an absolute URL under this installation.

Run `php modules/seo/tests/search_console_test.php` to check the integration with local fixtures. A live acceptance test requires a configured OAuth client and a verified property.

### SEO dashboard and editor assistant

Open **SEO Manager → SEO dashboard** for a live report on published Content pages. Filter by status, finding or maximum score, then use **Edit** or **Export filtered CSV**. The report shows 25 pages at a time. The CSV includes every matching page. **Run & save audit** stores the latest 20 site-wide summaries in the database, with UTC timestamps. Saving for the first time can add the history column on an older installation.

The audit compares effective titles and descriptions, checks headings and image alt attributes, and flags broken or redirected LanaiCMS content links. It checks numeric, slug and query URLs against published records without crawling external sites, files or other modules. Decorative images with an explicit empty alt attribute are accepted. Noindex and sitemap exclusions are informational. Scores are internal diagnostics and cannot predict rankings.

Open **Content → Edit → SEO** for live character counts, recommendations and approximate search and social previews. While the panel is open, the editor sends unsaved fields to the local authenticated preview handler. Previewing does not save changes. The preview loads the chosen sharing image in the browser. Its score omits cross-page duplicates, which are checked by the dashboard.

### Page URLs and redirects

Install the updated Apache rewrite rules before assigning slugs. For subdirectory installs, adjust `RewriteBase` to the installation path. On other servers route `page/<slug>` internally to `module.php?modname=content`, preserving the original request URI and query parameters. Existing sites, including sites with earlier SEO settings, must save SEO Manager once to enable this feature.

In **Content → Edit → SEO**, enter a slug such as `our-services` for `/page/our-services`. Slugs accept ASCII letters, digits and single separating hyphens, up to 120 characters. They are stored in lowercase. The page title can use any supported language. Explicit slugs work independently of the legacy numeric URL switch.

Renaming a page keeps the former slug as a permanent redirect. Clearing the slug restores the numeric or query URL. Old links go directly to the current URL for published pages. In **SEO Manager → Manage 301 redirects**, add or remove aliases under `/page/` that target published content. Aliases follow the destination page by ID. Deleting the page removes its aliases. Paths outside `/page/` are outside this manager’s scope.

### Social sharing and structured data

In **SEO Manager → Social sharing**, set the homepage sharing title and description and a public default image URL with alternative text. In the content editor, **SEO → Social sharing** overrides these image settings for one page. Blank social titles and descriptions use that page’s SEO text. These settings use the existing SEO columns.

The shared header emits Open Graph and X (Twitter) cards and Schema.org JSON-LD. The homepage uses WebSite and published content uses WebPage. Select **Mark as an article** for editorial posts to emit Article and the Open Graph article type. Drafts and missing pages omit sharing tags. Social previews use the supplied image URL directly. Check that visitors can load it without signing in.

### Sitemap and crawler rules

- `seo-sitemap.php` serves the homepage and published Content pages. It skips excluded pages and pages pointing to another canonical URL. The existing Atom feed at `sitemap.php` remains available.
- Apache with the supplied rewrite rules serves the XML at `sitemap.xml` unless a real file already exists. It serves `seo-robots.php` at `robots.txt`, preserving the existing file’s rules and appending managed paths and the sitemap location. Other servers need equivalent routing.
- For subdirectory installations, publish crawler rules at the domain root and use domain-relative paths such as `/cms/archive/`. Check the configured base URL and enable clean content URLs only when the matching rewrite rules work.
- Run `php modules/seo/tests/seo_test.php` and `php modules/seo/tests/audit_test.php` with PDO SQLite, DOM, SimpleXML and mbstring for the SEO regression checks.

## Features already available in 3.3b

### Interface languages

- Added Spanish, German, French, Brazilian Portuguese and Japanese packs alongside English and Thai, selectable in administration and installation.
- Added shared translations for admin navigation, content editing, member account labels and cookie controls, with English fallback. See the [language guide](language/README.md) for coverage, remaining English screens and maintenance checks.

### Privacy and personal data

- Added a Privacy & Compliance module with visitor cookie preferences, policy pages, and optional script configuration. Analytics now require opt-in. Existing sites should save privacy settings once to initialize storage; see the [privacy guide](modules/privacy/README.md) for setup and integration limits.
- Added authenticated account exports, a private request history and administrator review queue, reviewed account erasure, consent receipts, privacy activity records and configurable CLI retention cleanup. Schedule cleanup and review the data inventory before processing erasure requests.

### Member security and content embeds

- Added optional authenticator MFA with encrypted secrets, single-use recovery codes, a pending login challenge, and account-level verification limits. Configure the server key before enrollment; see the [MFA setup guide](modules/member/MFA.md).
- Added Insert poll and Insert contact controls to the content editor. Public articles render active referenced items, and poll voting now checks CSRF, option ownership, and the poll cooldown. See the [embed guide](modules/content/EMBEDS.md).
### Content and comments

- Added an **Allow comments** option to content creation and editing, with English and Thai interface text.
- Added public comments for published content with comments enabled, including email validation, CAPTCHA, CSRF protection, and escaped comment output.
- Successful comments return visitors to the content's comments section.
- Corrected the CAPTCHA font path and disabled CAPTCHA image caching.
- Replaced Save links with native submit buttons on create and edit forms so TinyMCE can synchronize edits before submission.
- Changed Back to return directly to the content list instead of following a `#` link, and removed an extra closing script tag from the edit form.

### Media library

- Added a compact, paginated library with filename and metadata search and inclusive upload-date filters.
- Added multiple-file uploads, drag-and-drop selection, visible server upload limits, and results for individual files.
- Added editing for titles, captions, and alternative text. Metadata changes preserve existing file URLs.
- Integrated Explorer registrations into the library while retaining existing Media-managed uploads.

See the [Media guide](modules/media/README.md) for usage and database upgrade details.

### File explorer

- Added folder navigation, breadcrumbs, sorting, pagination, filename/category/date filters, and optional recursive search.
- Added individual upload progress with Keep both, Skip, and Replace conflict handling.
- Added rename, move, bulk ZIP download, and text, image, and PDF previews.
- Added Trash, restore, and confirmed permanent deletion. Replaced files also go to Trash.
- Added **Register in Media**, which gives supported files stable public URLs that follow Explorer moves and renames. Trash hides registrations; restore revives them.
- Restricted operations to configured storage roots with administrator, path, and CSRF checks. Legacy upload/delete routes no longer modify files.

See the [Explorer guide](modules/explorer/README.md) for storage configuration, limits, and recovery behavior.

### Settings and statistics

- Redesigned the Bootstrap settings interface with grouped navigation, a collapsible desktop sidebar, mobile navigation, and a user menu.
- Replaced common legacy action images with Bootstrap icons.
- Added **Settings > Statistics** with today's views and visitors, total recorded views, a seven-day chart, and popular pages and countries over 30 days.
- Replaced legacy logging with request analytics. Visitor estimates use a daily hash of IP address and user agent; country reporting uses supplied country headers and otherwise displays Unknown.

### Installation, API, and content discovery

- Corrected site URL detection for subdirectory installations and improved generated filesystem-path configuration.
- Updated fresh-install schemas for content comments, media metadata, Explorer registrations, and analytics; cleaned up obsolete installer entries and sample data.
- Kept API token authorization separate from the browser session identity and passed the authenticated user explicitly for content-type ownership and permission checks.
- Changed feeds to use the ten most recently modified published content items and made Content the default search category.
- Removed the legacy News API endpoint, News search integration, and News rewrite rule.

### Retired modules

Removed the legacy `news`, `rssthai`, `log`, and `ajaxtest` modules, plus the `bnews`, `brssthai`, and `bcounter` blocks. Content and the new Statistics dashboard provide the current publishing and reporting workflows. Existing News data is not automatically converted to Content.

## Existing installations

Back up the database and files before upgrading. Review menus and blocks that reference retired modules.

Media adds its metadata and Explorer registration columns on an administrator visit; the database account needs `ALTER` permission for these additions. The fresh-install schema also includes `content.conAllowComments` and the `analytics_event` table. Existing databases must have these schema changes before using the corresponding features; the installer is not a general upgrade runner.

Explorer Trash must be outside the public website and writable by PHP. Its location can be configured in `config.inc.php`; see the Explorer guide. Include that directory in backups if deleted and replaced versions need to be retained. Raw file URLs already embedded in content are not rewritten when files move.

### Installing or upgrading to 3.4b

For a new site, open `install/index.php` with an empty database or unused prefix and a blank `config.inc.php`. Verify the detected site URL and filesystem path. If automatic writing fails, copy the preview into the file and retry verification. The wizard preserves a different nonempty configuration. Recreating tables deletes data.

A nonempty root `config.inc.php` locks the fresh-install wizard. The 3.3b upgrade command reads the existing database settings directly. Opening the installer does not upgrade the database.

For an existing site, back up the files and database and test on staging. Schema changes can commit individually. Deploy the 3.4b files while preserving your configuration, uploads and data directories. Use a database account with SELECT, INSERT, UPDATE, CREATE and ALTER permissions. Run any terminal commands from the site root and stop on any error.

1. For 3.0a, 3.1a or 3.2a, first run `php install/upgrade_3.0_to_3.3b.php`. Skip this step for 3.3b.
2. Sign in as a full administrator, open `setting.php?modname=setting&mf=upgrade`, confirm the backup and select **Upgrade to 3.4b**. Keep the uploaded `install/` directory until this succeeds. Alternatively run `php install/upgrade_3.3b_to_3.4b.php` via PHP CLI. It adds SEO storage and enables route support in site metadata. It can be repeated. If the script reports invalid SEO JSON, review the original value before retrying.
3. Apply the current rewrite rules with the correct installation path. Verify administrator and member sign-in, roles, content, media, cookie preferences and the sitemap. If you use SEO Manager, check its settings and any saved page URLs. Remove the deployed `install/` directory after installation or upgrade.

The 3.0 to 3.3b migration is rerunnable and only adds or widens schema and seeds missing 3.3b role/module records. It maps legacy `m` accounts without a role to Editor and `u` accounts without a role to Subscriber; existing role assignments and administrator accounts are left unchanged. It does not drop older tables or convert retired News/log data. The legacy CAPTCHA image endpoint is served separately from the database; if it fails after upgrading, check the deployed `images/captcha.php`, its font file, PHP GD/FreeType support, and the web-server/PHP error log.

## Development checks

With `LANAI_TEST_DB`, `LANAI_TEST_USER` and optionally `LANAI_TEST_PASSWORD` set for a disposable local MySQL or MariaDB database, run `php tests/upgrade_34.php`. It creates and drops randomly prefixed test tables.

Run the isolated checks from the repository root:

```text
php modules/explorer/tests/files_test.php
php modules/media/tests/library_test.php
php modules/content/tests/content_install_test.php
```

Filesystem and content checks require PDO SQLite; filesystem checks also use `fileinfo` and `zip`. See the Explorer guide for the isolated browser-test setup. These commands document the available checks, not a guarantee that they have passed in every environment.
