<?php
declare(strict_types=1);

/**
 * Orchestrator, runs inside the container (see ./cakebench).
 *
 *   run.php <base target> <compare target> [--rounds=N] [--filter=text] [--check] [--out=file]
 *
 * A third target "<base>-control", a byte-identical copy of the base, is measured
 * alongside. Any difference between base and control is noise.
 */
use CakeBench\Suite;

require dirname(__DIR__) . '/src/Suite.php';

$options = ['rounds' => '12', 'filter' => '', 'check' => false, 'out' => null];
$targets = [];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--([a-z]+)(?:=(.*))?$/', $arg, $match)) {
        $options[$match[1]] = $match[2] ?? true;
    } else {
        $targets[] = $arg;
    }
}
$rounds = (int)$options['rounds'];
const SAMPLES = 10;
const SAMPLE_NS = 3_000_000;

$root = dirname(__DIR__);
$work = getenv('BENCH_WORK');

/**
 * @return array{string, string, int, int} stdout, stderr, exit code, wall time in ns
 */
function execute(array $command, array $env): array
{
    $files = [tempnam('/tmp', 'out'), tempnam('/tmp', 'err')];
    $start = hrtime(true);
    $process = proc_open($command, [['file', '/dev/null', 'r'], ['file', $files[0], 'w'], ['file', $files[1], 'w']], $pipes, null, $env + getenv());
    $code = proc_close($process);
    $elapsed = hrtime(true) - $start;
    $output = array_map(file_get_contents(...), $files);
    array_map(unlink(...), $files);

    return [$output[0], $output[1], $code, $elapsed];
}

function measure(string $target, string $id, array $subject, string $mode): array
{
    global $root, $work;
    $fail = fn(string $why): never => throw new RuntimeException("{$target} {$id} ({$mode}): {$why}");
    $env = ['BENCH_TARGET' => $target];

    if ($subject['type'] === 'op') {
        [$out, $err, $code] = execute(
            [PHP_BINARY, "{$root}/bin/worker.php", $id, $mode, (string)SAMPLES, (string)SAMPLE_NS],
            $env + ['BENCH_DB' => ':memory:'],
        );
        if ($code !== 0 || !preg_match('/^@@(.*)$/m', $out, $match)) {
            $fail(substr($err . $out, 0, 700));
        }
        if (trim($err) !== '') {
            $fail('unexpected warnings: ' . substr($err, 0, 700));
        }

        return json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
    }

    if ($subject['type'] === 'command') {
        $command = [PHP_BINARY, '-d', 'opcache.enable_cli=0', "{$root}/app/cake.php", ...$subject['argv']];
        if ($mode === 'memory') {
            // Same run, but with the peak usage printed at shutdown.
            array_splice($command, 3, 0, ['-d', "auto_prepend_file={$root}/src/peak.php"]);
        }
        $times = [];
        for ($i = 0; $i < ($mode === 'time' ? 7 : 1); $i++) {
            [$out, $err, $code, $elapsed] = execute($command, $env);
            if ($code !== 0) {
                $fail($err . $out);
            }
            $times[] = $elapsed;
        }
        sort($times);

        return match ($mode) {
            'time' => ['ns' => $times[3]],
            'memory' => ['peak' => (int)$err, 'retained' => null],
            'check' => ['digest' => $out],
        };
    }

    $stats = "{$work}/var/stats-" . getmypid() . '.json';
    $script = "{$root}/app/webroot/{$subject['script']}";
    $env += $subject['env'] + [
        'REDIRECT_STATUS' => '200',
        'GATEWAY_INTERFACE' => 'CGI/1.1',
        'REQUEST_METHOD' => 'GET',
        'SCRIPT_FILENAME' => $script,
        'SCRIPT_NAME' => '/index.php',
        'PHP_SELF' => '/index.php',
        'DOCUMENT_ROOT' => "{$root}/app/webroot",
        'QUERY_STRING' => '',
        'HTTP_HOST' => 'localhost',
        'SERVER_NAME' => 'localhost',
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'REMOTE_ADDR' => '127.0.0.1',
    ];
    if ($mode !== 'time') {
        $log = "{$work}/var/{$target}/logs/request-" . getmypid();
        $env['BENCH_LOG'] = basename($log);
        // Only the last, fully warmed up hit counts.
        [$out, $err, $code] = execute(['php-cgi', '-T', '5,1', $script], $env + ['BENCH_STATS' => $stats]);
        $result = json_decode((string)@file_get_contents($stats), true);
        @unlink($stats);
        if ($subject['status'] < 400 && is_file("{$log}.log")) {
            $fail('request wrote to the error log: ' . substr(file_get_contents("{$log}.log"), 0, 700));
        }
        if ($result === null || ($result['status'] ?: 200) !== $subject['status']) {
            $fail('unexpected response: ' . json_encode($result) . substr($err . $out, 0, 700));
        }

        return $mode === 'check' ? ['digest' => $result['status'], 'output' => $out] : ['peak' => $result['peak'], 'retained' => null, 'files' => $result['files']];
    }
    $hits = $subject['script'] === 'noop.php' ? 2000 : 40;
    [$out, $err] = execute(['php-cgi', '-T', "10,{$hits}", $script], $env);
    if (!preg_match('/Elapsed time: ([\d.]+) sec/', $err . $out, $match)) {
        $fail(substr($err, 0, 700));
    }

    return ['ns' => (float)$match[1] * 1e9 / $hits];
}

$suite = Suite::load("{$root}/benchmarks");
$subjects = array_filter($suite->subjects, fn(string $id): bool => $options['filter'] === '' || str_contains($id, $options['filter']), ARRAY_FILTER_USE_KEY);

if ($options['check']) {
    // Fast functional pass, spread over the cores: does every subject run and agree?
    $bad = 0;
    $workers = [];
    $chunks = array_chunk(array_keys($subjects), (int)ceil(count($subjects) / 8));
    foreach ($chunks as $number => $ids) {
        $workers[$number] = pcntl_fork();
        if ($workers[$number] === 0) {
            $errors = 0;
            foreach ($ids as $id) {
                try {
                    $results = array_map(fn(string $target): array => measure($target, $id, $subjects[$id], 'check'), $targets);
                    if ($subjects[$id]['compare'] && $results[0]['digest'] !== $results[1]['digest']) {
                        $errors++;
                        echo "DIFFERENT {$id}\n  ", substr(json_encode($results[0]['digest']), 0, 600), "\n  ", substr(json_encode($results[1]['digest']), 0, 600), "\n";
                    }
                } catch (RuntimeException $exception) {
                    $errors++;
                    echo 'FAILED ', $exception->getMessage(), "\n";
                }
            }
            exit(min($errors, 255));
        }
    }
    foreach ($workers as $pid) {
        pcntl_waitpid($pid, $status);
        $bad += pcntl_wexitstatus($status);
    }
    printf("%d subjects checked, %d problem(s)\n", count($subjects), $bad);
    exit($bad ? 1 : 0);
}

$targets[] = $targets[0] . '-control';
// Every order of the three targets once per six rounds, so drift and
// "the second one runs warmer" effects cancel out.
$orders = [[0, 1, 2], [2, 1, 0], [1, 2, 0], [0, 2, 1], [2, 0, 1], [1, 0, 2]];

$data = [
    'date' => date('c'),
    'php' => PHP_VERSION,
    'machine' => trim((string)getenv('BENCH_MACHINE')),
    'rounds' => $rounds,
    'targets' => array_map(fn(string $target): array => ['name' => $target] + json_decode(file_get_contents("{$work}/targets/{$target}/cakebench.json"), true), $targets),
    'subjects' => [],
];
foreach ($subjects as $id => $subject) {
    $entry = ['group' => $subject['group'], 'name' => $subject['name'], 'type' => $subject['type']];
    foreach ($targets as $index => $target) {
        $entry['memory'][$index] = measure($target, $id, $subject, 'memory');
    }
    $data['subjects'][$id] = $entry;
}
fwrite(STDERR, "memory done\n");
$begin = time();
for ($round = 0; $round < $rounds; $round++) {
    foreach ($subjects as $id => $subject) {
        foreach ($orders[$round % 6] as $index) {
            $data['subjects'][$id]['time'][$index][$round] = measure($targets[$index], $id, $subject, 'time')['ns'];
        }
    }
    fprintf(STDERR, "round %d/%d done, %ds elapsed\n", $round + 1, $rounds, time() - $begin);
}
foreach ($data['subjects'] as &$entry) {
    ksort($entry['time']);
}
unset($entry);
file_put_contents($options['out'], json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
