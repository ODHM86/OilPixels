<?php
declare(strict_types=1);

// Read the version without booting a web session or connecting to a database.
$root = dirname(__DIR__);
function releaseMatch(string $path, string $pattern): string {
    global $root;
    $text = file_get_contents($root.'/'.$path);
    if ($text === false || !preg_match($pattern, $text, $matches)) {
        throw new RuntimeException("Release metadata missing in $path");
    }
    return $matches[1];
}

$version = releaseMatch('app/bootstrap.php', "~const\\s+VERSION\\s*=\\s*'([^']+)'~");
if (!preg_match('/^\d+\.\d+\.\d+(?:-[A-Za-z0-9.-]+)?$/D', $version) || strlen($version)>30) {
    throw new RuntimeException('Invalid version for calculation_runs.model_version');
}
$tag = 'v'.$version;
$versions = [
    'README.md'=>releaseMatch('README.md', '~^\*\*v([^ ]+) ~m'),
    'CHANGELOG.md'=>releaseMatch('CHANGELOG.md', '~^## v(\S+)~m'),
    'CITATION.cff'=>releaseMatch('CITATION.cff', '~^version:\s*(\S+)~m'),
    'public/sw.js'=>releaseMatch('public/sw.js', "~const\\s+CACHE\\s*=\\s*'oilpixels-mobile-(.+)-static-v[0-9]+'~"),
];
foreach ($versions as $path=>$actual) {
    if ($actual !== $version) throw new RuntimeException("$path reports $actual, expected $version");
}
if (isset($argv[1]) && $argv[1] !== $tag) {
    throw new RuntimeException("The proposed Git tag must be $tag");
}
$assets = releaseMatch('public/sw.js', '~const\s+ASSETS\s*=\s*\[([^\]]+)\]~s');
preg_match_all("~'([^']+)'~", $assets, $matches);
if (!in_array('offline.html', $matches[1], true)) throw new RuntimeException('Missing offline fallback');
foreach ($matches[1] as $path) {
    if (!is_file($root.'/public/'.$path)) throw new RuntimeException("Missing static asset $path");
}
echo "$tag verified, ".count($matches[1])." static assets found.\n";
