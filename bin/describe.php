<?php
declare(strict_types=1);

// Runs in a target directory: records what exactly was installed there.
[, $ref, $commit, $date] = $argv;
$packages = json_decode(file_get_contents('vendor/composer/installed.json'), true)['packages'];
$dependencies = [];
foreach ($packages as $package) {
    $dependencies[$package['name']] = $package['version']
        . (str_contains($package['version'], 'dev') ? '#' . substr($package['source']['reference'], 0, 10) : '');
}
file_put_contents('cakebench.json', json_encode(compact('ref', 'commit', 'date', 'dependencies'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
