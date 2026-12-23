# Oil Pixels release history

## v0.1.2-mobile-alpha

- Corrected the README version and aligned the PHP application, software citation and service worker cache.
- Added a release check for inconsistent versions, missing offline assets and stale PWA cache names.
- Excluded private storage, credentials, backups and exported field data from Git and Docker builds.
- Preserved the database schema and engineering implementations. Existing calculation snapshots keep their recorded version. No migration is needed.

## v0.1.1-mobile-alpha

Original mobile PWA package imported from `OilPixels-v0.1.1-mobile-PWA.zip`. Its PHP version constant and citation file identify this release. The original README heading referred to the earlier desktop alpha. The tag preserves the archive exactly.

The mobile package includes responsive screens, installation metadata, app icons and a static asset cache. Engineering calculations and field records require the server.

## Earlier work

The original upgrade instructions reference 0.1.0-alpha. The source archive for that version was unavailable at import, so there is no historical tag for it.
