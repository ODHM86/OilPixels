# Contributing

Submit model changes with equations, citation/DOI, original units, numerical bounds, input validation, independent benchmarks, and a description of assumptions. Run `php tests/run.php` and PHP lint. Include a regression test for every corrected calculation. Never submit company data or secrets. Keep measured inputs separate from computed outputs. License is provisional until the project owner confirms it.

## Release checks

Use a branch for each change and review the staged files for private credentials and operational data. Keep the existing release tags intact.

For a new release, set the same version in the PHP constant in `app/bootstrap.php`, `CITATION.cff`, the heading in `README.md`, the first entry in `CHANGELOG.md` and the cache key in `public/sw.js`. The cache key must begin with `oilpixels-mobile-` so activation can clear older versions.

Run these checks from the project root before tagging the tested commit.

```sh
php tests/run.php
php tests/release.php
find app public tests -name '*.php' -exec php -l {} \;
node --check public/assets/app.js
node --check public/assets/mobile.js
node --check public/sw.js
```

To check a proposed tag against the code, pass the tag as the first argument to `php tests/release.php`. Use a leading `v` for Git tags. Mark alpha builds as prereleases on GitHub.
