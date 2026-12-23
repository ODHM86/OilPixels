# Oil Pixels — Open Petroleum Engineering Suite

**v0.1.2-mobile-alpha · Self-hosted PHP/MySQL mobile research prototype**

[Release history](CHANGELOG.md) · [Version checks](CONTRIBUTING.md#release-checks)

### Updating from 0.1.1-mobile-alpha

This maintenance release aligns the application version, citation, documentation and PWA cache. It adds a consistency test and excludes local settings and exports from source control and container builds. All calculation code and database tables are unchanged. Existing saved runs retain their original version.

Back up the database and private configuration. Deploy the updated application files, preserving `storage/config.php` and the existing database. Skip the installer. Reload the app online to let the service worker refresh. The header should display `0.1.2-mobile-alpha`.

Oil Pixels extends the concept of the original ODHM Digital Oil Field project (https://www.odhm86.com/DigitalOilField/) into an integrated, open-source engineering workbench. This release is new code based on the project concept and the supplied `IPR_COURSE_INFLOW_OUTFLOW.ipynb` numerical workflow; it is not a copy of the original server-side application. The source notebook is not redistributed. No credentials, private data, or paywalled papers are included.

## Installation (ordinary PHP web hosting)

1. Install PHP 8.2+ with `pdo_mysql`, sessions, JSON and a supported MySQL 8 server. HTTPS is required for nonlocal use. PHP 8.4 and MySQL 8.4 are preferred.
2. Extract the package. Set your web server's document root to the **`public/` directory only**. Do not expose `app/`, `database/`, `storage/`, tests or the repository root over HTTP.
3. Create a new dedicated MySQL database and a dedicated non-root user. Grant schema creation privileges during installation, then reduce privileges to those needed for the running application (SELECT, INSERT for this alpha). Use a strong password. Example SQL (change the credentials and host; execute as database administrator):
   ```sql
   CREATE DATABASE oilpixels CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'oilpixels'@'localhost' IDENTIFIED BY 'REPLACE_WITH_UNIQUE_STRONG_PASSWORD';
   GRANT ALL PRIVILEGES ON oilpixels.* TO 'oilpixels'@'localhost';
   ```
4. Make `storage/` writable only by the PHP service account (e.g. directory mode 0700). Keep private config outside public root. Restrict installer access to trusted administrators while the site is uninstalled. Do not leave an unauthenticated installation endpoint on an internet-facing server.
5. Open `https://your-host/install.php`. The three-screen wizard checks requirements, accepts database credentials, creates schema and seeds references, and creates the administrator. Configuration is saved privately; the installer redirects once locked. Create a password of 12–72 bytes.
6. Sign in. Add a field, reservoir, fluid and well. Open Engineering, choose a model, select the well, and load its parameters. The PVT model and reservoir pressure are shared; the resulting input snapshot is saved with the calculation. Import the example production file and log CSV from `examples/`.

If your hosting provider cannot set the document root to `public/`, place the private files outside the public web tree and configure the PHP include paths accordingly. Do not deploy the repository as-is under a shared public document root.

## Docker Compose option

```sh
cp .env.example .env
# Replace BOTH example passwords in .env with different strong random values.
docker compose up -d --build
```

Open http://127.0.0.1:8080/install.php on the Docker host. Host: `db`; port: `3306`; database and user: `oilpixels`; database password: `MYSQL_PASSWORD` from your `.env`. Set your administrator credentials in the wizard. The compose configuration binds to localhost only; for remote access configure a secure reverse proxy, TLS, installer access controls and a trusted private database network. Persistent volumes hold database records and configuration. Do not delete them unless you intend to erase data.

Docker commands are provided but were not executed in the generation environment. For normal deployment use a supported patched PHP/MySQL image, TLS, server-side authentication throttling, secure backups, monitoring and a security review. The initial implementation is single-organization, one administrator. It is not a multi-tenant product or a hardened production system.

## Engineering workflow

1. Add your field, reservoir pressure, fluid properties and well configuration. All are saved in MySQL.
2. Generate a black-oil PVT table or an experimental five-component PR flash.
3. Choose IPR or VLP; set angle from horizontal (0 = horizontal, +90 = vertical upflow, -90 = downflow).
4. Run nodal analysis using single-phase Darcy–Weisbach or the experimental Beggs–Brill traverse. Results include all detected bracketed operating points, pressure residuals, curve arrays and invalid-sample count. No detected root does NOT prove the well cannot flow when samples are invalid or roots are missed.
5. Import daily production (`day,oil_stb,water_stb,gas_scf,pwh_psia`); one record per well/day. Duplicate entries reject the entire import. Units are measured daily volumes, not monthly totals. Missing dates are not inferred to be zero production.
6. Review production dashboard, water cut, GOR, WOR, well ranking and operational events. Decline case loads the most recent positive daily oil volume if the latest day has positive oil. Material balance can load the selected well's cumulative data; for a reservoir-wide balance, explicitly enter reservoir-level cumulative production.
7. Use volumetrics, Archie, horizontal productivity or minimum curvature. Import depth-indexed well logs as `depth_ft,value` CSV; browse plots and data.
8. Reopen saved runs, including calculation inputs, version and JSON results. Changing master data does not alter the stored snapshots.

## Included and planned capabilities

| Area | Implemented in this alpha | Not yet implemented / validated |
|---|---|---|
| PVT | Standing Pb/Rs/Bo; constant Co, Z and water properties; Beggs–Robinson and Vasquez–Beggs oil viscosity; Lee gas viscosity; pressure table | Lab PVT import and EOS tuning, gas Z correlations, C7+ characterization, separator models, full phase envelope |
| Compositional | Experimental PR EOS and Wilson/Rachford–Rice flash for C1/C2/C3/nC4/nC6, zero BIC | Stability analysis, critical-region flash, arbitrary components, SRK, experiment matching |
| Production | Composite Vogel, single-phase Darcy friction, Haaland, inclination, experimental Beggs–Brill midpoint pressure integration, bracketed nodal roots, gas pseudopressure | Hagedorn–Brown, full thermal traverse, arbitrary multi-segment well, gas deliverability, artificial lift, choke/network solver |
| Reservoir | Arps forecast, simplified oil material balance, volumetrics, Joshi-type horizontal PI (experimental) | PTA/RTA, aquifers, pressure history matching, gas balance, waterflood, full reservoir simulation |
| Surveillance | Daily volumes, CSV imports, field/well views, cumulative sums, ratios, events, model run history | Monthly allocation, scheduled workflows, automated fitting, edit/audit workflow, API integration |
| Petrophysics and geology | Archie saturation, CSV depth curve display, coordinates, minimum curvature station | LAS/DLIS parsing, crossplots, multi-track logs, mapping/3D grids, structural modeling |
| Data management | MySQL master data and model results, login, CSRF, prepared SQL, installer, JSON export | User/role administration, editing/versioned master data, formal audit trail, data restoration UI, external APIs |

## Source layout

- `app/Engineering.php`: field-unit PVT/IPR/MBE/DCA and SI internal hydraulics.
- `app/Advanced.php`: experimental PR mixture flash, horizontal PI and trajectory calculation.
- `app/Models.php`: model registry and input definitions, used both by the UI and CLI tests.
- `app/bootstrap.php`: database, sessions, request security and HTML helpers.
- `public/install.php`: setup wizard; `public/index.php`: application routes and forms.
- `public/assets/`: dependency-free JavaScript/SVG plotting and responsive CSS.
- `database/schema.sql`, `database/references.json`: relational schema and citation metadata.
- `tests/run.php`: independent analytical and synthetic regression tests.
- `docs/`: equation notes, scientific limitations and test record.

## Test locally

```sh
find . -name '*.php' -exec php -l {} \;
php tests/run.php
php tests/release.php
```

To inspect installation checks without MySQL, run `php -S 127.0.0.1:8080 -t public` and visit `/install.php`. This development server must not be used in production. The generated environment had PHP CLI but no `pdo_mysql` extension, database server or Docker; complete database integration and browser-based end-to-end tests are still required. See `docs/VALIDATION.md`.

## Installation recovery and backups

Use an empty dedicated database; the installer refuses a schema already containing users. MySQL DDL is not transactional. A failed setup may leave empty schema objects or, if the private configuration cannot be finalized after commit, a user row. Do not manually delete live data. For a genuinely new unsuccessful installation, back up any records and have your database administrator create a fresh empty database before retrying. Protect database backups and `storage/config.php`. Never publish your configuration file, original proprietary data, or `.env`.

## License and contribution

The new scripts have a **provisional MIT license** (see LICENSE), chosen as a simple permissive open-source starting point, pending the project owner's approval. AGPL-3.0 is an alternative if network copyleft is desired. No rights are asserted over the original ODHM website, private notebook, published papers or third-party trademarks. Before public release, confirm project authorship/attribution and licensing. Please contribute equations with original citations, input/output units, validity range, and benchmark cases. No proprietary datasets or paywalled papers should be committed.

This alpha is for engineering research, education and software development. Independent verification against measured PVT/flow data and reference software is mandatory before operational use. It is not a replacement for commercial simulators yet.

## Mobile features introduced in 0.1.1-mobile-alpha

The 0.1.1 mobile release added a mobile-first responsive interface and a Progressive Web App (PWA). It does not change the database schema or scientific calculation algorithms from 0.1.0-alpha. All engineering calculations and persistent data remain on the PHP/MySQL server. Internet or local network access to the HTTPS server is required to work; the offline screen provides reconnection guidance only. Static assets are cached; authenticated HTML, API data, downloads and POST requests are never placed in the service worker cache.

### New installation

Extract this package and follow the installation steps above. Point the web root to `oilpixels/public`, configure HTTPS and restrict installer access until setup is complete. On the phone open the real server URL in Chrome (Android) or Safari (iOS). Use **Install app** or Chrome's menu → Add to Home screen / Install app. In Safari, Share → Add to Home Screen. Install labels can vary by browser. The app launches in standalone mode with its own icon. The example `https://oilpixels.odhm86.com/` is a proposed address, not a provisioned server.

### Upgrade from 0.1.0-alpha

1. Back up the database, application directory, and especially `storage/config.php` (contains private credentials). Keep the backup outside the public document root.
2. Replace the old `app/bootstrap.php` with the new one and merge the new files in `public/` (including `assets/`, `manifest.webmanifest`, `sw.js`, and `offline.html`). Alternatively deploy the entire new code directory while retaining the old private storage/configuration and pointing at the same database. Do not delete `storage/config.php` and do not rerun the installer. No database migration is required. The mobile version adds no tables.
3. Open the web application on desktop and mobile, sign in, run a known engineering case, verify existing records, and install the PWA from the browser.
4. If the manifest is served with the wrong content type, configure `.webmanifest` as `application/manifest+json`. Ensure service worker JavaScript is served as JavaScript and can be revalidated. HTTPS with a valid certificate is necessary except for localhost development.

### Native Android alternative

An optional separate Android Studio source package contains a Java WebView client and a GitHub Actions APK build workflow. It requires the same HTTPS server. It is not a compiled APK. Build it using Android Studio with JDK 17, SDK 35 and Gradle 8.9 or run the supplied CI workflow. The PWA is recommended initially since it uses the phone's browser installation and avoids maintaining an additional APK.

### Testing boundaries

All 33 existing PHP regression tests passed. PHP and JS syntax, manifest, icon sizes and service worker cache policy were checked. This environment blocked Chromium localhost navigation and lacks the Android SDK, Gradle and MySQL server/driver. Therefore device installation, actual browser service worker execution, native APK compilation and database integration have not been verified. Continue to treat the suite as a research alpha and validate engineering models independently.
