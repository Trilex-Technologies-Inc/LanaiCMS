# LanaiCMS 3.4b modular release

From a clean Git checkout run `python3 tools/build_release.py ../release`. This builds core using the existing administrator/packages.json. For a full distribution, restore the separately maintained SEO, Shop, eBay and Service sources and assets into their original paths before building. Run `php tests/packages.php ../release` after a full build. Use a fresh output folder outside the site. The build uses tracked core paths and the current contents of the package source directories. Review the archive inventories before distribution. A full build regenerates the four lanai.json manifests and administrator/packages.json. Run the database tests against a disposable database.

Publish the five public ZIPs unchanged. Keep Existing-3.4b-Shop-4.2-to-modular.zip separate. The installer checks each complete ZIP against the SHA-256 digest in the local release catalog before writing the listed files. A rebuild or a changed add-on requires distributing the matching catalog through a trusted core update. There is no online update service. Bump the package version in the builder when changing its contents.

Core retains public metadata, URL routing, sitemap and robots handling so previously configured links and crawler settings survive disabling the SEO Manager. Shop includes the catalog, galleries, generic CSV, cart and stock history. The listing-number media importer, Seller Hub, API integration and sync are part of the eBay Connector.

## Existing 3.4b site with Shop 4.2 and SEO Manager

1. Back up the database, website, configuration, credentials outside the website and media. Test the existing-site overlay on a staging copy. Preserve any custom templates and code by merging local changes.
2. Extract the existing-site ZIP at the website root, preserving paths. It includes the four packages, package manager and core integration changes. It excludes config.inc.php, uploads, install scripts and database records. Do not upload the fresh core ZIP over an existing site.
3. Check Modules → Manage packages / Upload ZIP. Confirm all four enabled versions and inspect Shop dashboard, previously linked items, SEO settings and sample page URLs. The old files that moved into extensions/ebay are no longer loaded. The overlay does not delete old files. Keep the existing configuration and all database tables.
4. No inventory reimport is required. If upgrading an older schema, follow the settings screen. To roll back, restore the backed-up files and database together.
