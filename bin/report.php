<?php
declare(strict_types=1);

/**
 * Turns results/<name>/data.json into results/<name>/README.md + time.svg.
 */
use CakeBench\Stats;

require dirname(__DIR__) . '/src/Stats.php';

$dir = dirname(__DIR__) . '/results/' . ($argv[1] ?? exit("Usage: report.php <name>\n"));
$data = json_decode(file_get_contents("{$dir}/data.json"), true, 512, JSON_THROW_ON_ERROR);
[$base, $compare] = array_column($data['targets'], 'name');

// Evaluate ------------------------------------------------------------------
$ratios = fn(array $time, int $index): array => array_map(fn(float $a, float $b): float => $b / $a, $time[0], $time[$index]);
$rows = [];
$noise = [];
foreach ($data['subjects'] as $id => $subject) {
    // Targets are compared within a round, where they ran directly after each other.
    $paired = $ratios($subject['time'], 1);
    $memory = $subject['memory'];
    $rows[$id] = [
        'group' => $subject['group'],
        'name' => $subject['name'],
        'type' => $subject['type'],
        'base' => Stats::median($subject['time'][0]),
        'compare' => Stats::median($subject['time'][1]),
        'ratio' => Stats::median($paired),
        'interval' => Stats::interval($paired),
        'memory' => [$memory[0]['peak'], $memory[1]['peak']],
        'files' => isset($memory[0]['files']) ? [$memory[0]['files'], $memory[1]['files']] : null,
        'reference' => str_contains($id, '(reference'),
    ];
    $noise[$id] = abs(Stats::median($ratios($subject['time'], 2)) - 1);
}
$sorted = array_values($noise);
sort($sorted);
$threshold = max(0.02, $sorted[(int)floor(0.95 * (count($sorted) - 1))]);

$verdict = function (array $row) use ($threshold): string {
    [$low, $high] = $row['interval'];
    if ($row['reference'] || abs($row['ratio'] - 1) < $threshold || ($low <= 1 && $high >= 1)) {
        return 'same';
    }

    return $row['ratio'] < 1 ? 'faster' : 'slower';
};
// Below this size a difference is bookkeeping, not something an application notices.
$memoryVerdict = function (array $row): string {
    [$a, $b] = $row['memory'];
    if ($row['reference'] || abs($b - $a) < 256 || abs($b / max(1, $a) - 1) < 0.02) {
        return 'same';
    }

    return $b < $a ? 'less' : 'more';
};

// Format --------------------------------------------------------------------
$duration = fn(float $ns): string => match (true) {
    $ns >= 1e6 => sprintf('%.2f ms', $ns / 1e6),
    $ns >= 1e3 => sprintf('%.1f µs', $ns / 1e3),
    default => sprintf('%.0f ns', $ns),
};
$size = fn(int $bytes): string => match (true) {
    $bytes >= 1024 * 1024 => sprintf('%.2f MB', $bytes / 1024 / 1024),
    $bytes >= 1024 => sprintf('%.1f KB', $bytes / 1024),
    default => "{$bytes} B",
};
$percent = function (float $ratio): string {
    $value = sprintf('%+.1f', ($ratio - 1) * 100);

    return (in_array($value, ['-0.0', '+0.0'], true) ? '0.0' : $value) . ' %';
};
$marks = ['faster' => '🟢 ', 'less' => '🟢 ', 'slower' => '🔴 ', 'more' => '🔴 ', 'same' => ''];
$cell = fn(string $text): string => str_replace('|', '\|', $text);

$groups = [];
foreach ($rows as $row) {
    $groups[$row['group']][] = $row;
}
ksort($groups);
$groups = ['General' => $groups['General'] ?? []] + $groups;
$groups = array_filter($groups);

// Chart -----------------------------------------------------------------------
$changed = array_filter($rows, fn(array $row): bool => $verdict($row) !== 'same');
uasort($changed, fn(array $a, array $b): int => $a['ratio'] <=> $b['ratio']);
$svg = (function () use ($changed, $base, $compare, $duration, $size): string {
    $line = 22;
    $top = 78;
    $left = 430;
    $width = 1270;
    // Right edges of the value columns: time before/after, memory before/after
    $columns = [1010, 1090, 1180, 1260];
    $plot = 960 - $left - 70;
    $height = $top + count($changed) * $line + 20;
    $logs = array_map(fn(array $row): float => log($row['ratio'], 2), $changed);
    $min = min(-1, floor(min($logs ?: [0])));
    $max = max(1, ceil(max($logs ?: [0])));
    $x = fn(float $log): float => $left + 30 + ($log - $min) / ($max - $min) * ($plot - 30);
    $text = fn(string $value): string => htmlspecialchars($value, ENT_XML1);
    $out = <<<SVG
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {$width} {$height}" role="img" aria-label="Time per operation in {$compare} relative to {$base}">
    <style>
    text { font: 12px system-ui, -apple-system, "Segoe UI", sans-serif; fill: #191919 }
    .title { font-size: 16px; font-weight: 600 } .muted { fill: #666666 } .end { text-anchor: end } .mid { text-anchor: middle }
    .bg { fill: #ffffff } .grid { stroke: #e4e4e4 } .zero { stroke: #666666 } .faster { fill: #257de0 } .slower { fill: #ec4647 }
    @media (prefers-color-scheme: dark) {
      text { fill: #efefef } .muted { fill: #9c9c9c } .bg { fill: #191919 } .grid { stroke: #383838 } .zero { stroke: #9c9c9c }
      .faster { fill: #338ced } .slower { fill: #eb6263 }
    }
    </style>
    <rect class="bg" width="{$width}" height="{$height}"/>
    <text class="title" x="16" y="26">Measurable time differences, {$compare} relative to {$base}</text>
    <text class="muted" x="16" y="46">Logarithmic scale. Bars to the left: {$compare} is faster, to the right: slower. Subjects without a measurable difference are left out.</text>

    SVG;
    for ($tick = (int)$min; $tick <= $max; $tick++) {
        $label = $tick === 0 ? 'same' : ($tick < 0 ? '1/' . 2 ** -$tick . ' time' : 2 ** $tick . '× time');
        $out .= sprintf('<line class="%s" x1="%3$.1f" x2="%3$.1f" y1="%2$d" y2="%4$d"/><text class="muted mid" x="%3$.1f" y="%5$d">%6$s</text>' . "\n", $tick === 0 ? 'zero' : 'grid', $top - 6, $x($tick), $height - 12, $top - 12, $label);
    }
    foreach (["{$base} time", "{$compare} time", "{$base} mem.", "{$compare} mem."] as $key => $heading) {
        $out .= sprintf('<text class="muted end" x="%d" y="%d">%s</text>' . "\n", $columns[$key], $top - 12, $text($heading));
    }
    $y = $top;
    foreach ($changed as $row) {
        $from = $x(0);
        $to = $x(log($row['ratio'], 2));
        $slower = $to > $from;
        $out .= sprintf(
            '<text class="end" x="%d" y="%d">%s<tspan class="muted"> · %s</tspan></text><rect class="%s" x="%.1f" y="%d" width="%.1f" height="14" rx="2"/><text class="muted%s" x="%.1f" y="%d">%s</text>' . "\n",
            $left,
            $y + 11,
            $text(mb_strimwidth($row['name'], 0, 58, '…')),
            $row['group'],
            $slower ? 'slower' : 'faster',
            min($from, $to),
            $y,
            max(1, abs($to - $from)),
            $slower ? '' : ' end',
            $slower ? $to + 5 : $to - 5,
            $y + 11,
            sprintf('%+.0f %%', ($row['ratio'] - 1) * 100),
        );
        $values = [$duration($row['base']), $duration($row['compare']), $size($row['memory'][0]), $size($row['memory'][1])];
        foreach ($values as $key => $value) {
            $out .= sprintf('<text class="end" x="%d" y="%d">%s</text>' . "\n", $columns[$key], $y + 11, $value);
        }
        $y += $line;
    }

    return $out . "</svg>\n";
})();
file_put_contents("{$dir}/time.svg", $svg);

// Document --------------------------------------------------------------------
$out = "# CakePHP {$compare} compared with {$base}\n\n";
$out .= "> Generated by `./cakebench report " . basename($dir) . "` from [data.json](data.json), do not edit. The interpretation is in [ANALYSIS.md](ANALYSIS.md).\n\n";
$out .= "| | {$base} | {$compare} |\n|---|---|---|\n";
$out .= sprintf("| Commit | `%s` | `%s` |\n", substr($data['targets'][0]['commit'], 0, 10), substr($data['targets'][1]['commit'], 0, 10));
$out .= sprintf("| Commit date | %s | %s |\n\n", substr($data['targets'][0]['date'], 0, 10), substr($data['targets'][1]['date'], 0, 10));
$out .= sprintf("PHP %s, OPcache on, JIT off, %s (Linux container, one pinned core), %d rounds, measured %s.\n\n", $data['php'], $data['machine'], $data['rounds'], substr($data['date'], 0, 10));
$out .= "## Overview\n\n";
$out .= sprintf("🟢 faster / less memory, 🔴 slower / more memory, no mark: no measurable difference. A time difference counts when its 95 %% confidence interval excludes zero **and** it is larger than %.1f %%. That is the noise level: 95 %% of all subjects stay below it when %s is compared with an identical copy of itself.\n\n", $threshold * 100, $base);
$out .= "| Package | Subjects | 🟢 faster | 🔴 slower | same | Typical time change | 🟢 less memory | 🔴 more memory |\n|---|--:|--:|--:|--:|--:|--:|--:|\n";
$total = [];
foreach ($groups as $group => $members) {
    $members = array_filter($members, fn(array $row): bool => !$row['reference']);
    $time = array_count_values(array_map($verdict, $members));
    $memory = array_count_values(array_map($memoryVerdict, $members));
    $cells = [count($members), $time['faster'] ?? 0, $time['slower'] ?? 0, $time['same'] ?? 0, null, $memory['less'] ?? 0, $memory['more'] ?? 0];
    foreach ($cells as $key => $value) {
        $total[$key] = ($total[$key] ?? 0) + (int)$value;
    }
    $cells[4] = $percent(Stats::median(array_column($members, 'ratio')));
    $out .= sprintf("| [%s](#%s) | %s |\n", $group, strtolower($group), implode(' | ', $cells));
}
$total[4] = '';
$out .= '| **Total** | ' . implode(' | ', $total) . " |\n\n";
$out .= "*Typical time change* is the median over the subjects of a package.\n\n![Measurable time differences](time.svg)\n\n";

foreach ($groups as $group => $members) {
    $out .= "## {$group}\n\n";
    $out .= "| Subject | {$base} | {$compare} | Time | 95 % interval | Memory {$base} | Memory {$compare} | Memory |\n|---|--:|--:|--:|--:|--:|--:|--:|\n";
    foreach ($members as $row) {
        $out .= sprintf(
            "| %s | %s | %s | %s%s | %s … %s | %s | %s | %s%s |\n",
            $cell($row['name']),
            $duration($row['base']),
            $duration($row['compare']),
            $marks[$verdict($row)],
            $percent($row['ratio']),
            $percent($row['interval'][0]),
            $percent($row['interval'][1]),
            $size($row['memory'][0]),
            $size($row['memory'][1]),
            $marks[$memoryVerdict($row)],
            $percent($row['memory'][1] / max(1, $row['memory'][0])),
        );
    }
    $out .= "\n";
    if ($group === 'General') {
        $files = array_filter($members, fn(array $row): bool => $row['files'] !== null && !$row['reference']);
        if ($files) {
            $out .= "PHP files loaded per request:\n\n| Request | {$base} | {$compare} |\n|---|--:|--:|\n";
            foreach ($files as $row) {
                $out .= sprintf("| %s | %d | %d |\n", $cell(substr($row['name'], 9)), ...$row['files']);
            }
            $out .= "\n";
        }
    }
}
$out .= "## Installed dependencies\n\n| Package | {$base} | {$compare} |\n|---|---|---|\n";
[$a, $b] = array_column($data['targets'], 'dependencies');
$names = array_keys($a + $b);
sort($names);
foreach ($names as $name) {
    $out .= sprintf("| %s | %s | %s |\n", $name, $a[$name] ?? '-', $b[$name] ?? '-');
}
file_put_contents("{$dir}/README.md", $out);

// Short console summary
printf("noise threshold %.2f %%\n", $threshold * 100);
foreach ($rows as $id => $row) {
    if ($verdict($row) !== 'same' || $memoryVerdict($row) !== 'same') {
        printf("%-75s %-7s %8s   mem %s\n", $id, $verdict($row), $percent($row['ratio']), $percent($row['memory'][1] / max(1, $row['memory'][0])));
    }
}
