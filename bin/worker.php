<?php
declare(strict_types=1);

/**
 * Child process: measures a single in-process subject against a single target.
 * Usage: BENCH_TARGET=5.x php worker.php <subject id> <time|memory|check> <samples> <sample ns>
 */
use App\Application;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use CakeBench\Suite;
use CakeBench\Worker;

foreach (['Stats', 'Suite', 'Worker'] as $class) {
    require dirname(__DIR__) . "/src/{$class}.php";
}
require dirname(__DIR__) . '/app/boot.php';

[, $id, $mode, $samples, $sampleNs] = $argv + [3 => '1', 4 => '1000000'];

$application = new Application(CONFIG);
$application->bootstrap();
$application->routes(Cake\Routing\Router::createRouteBuilder('/'));

// In-process subjects work on their own in-memory copy of the sample data.
$connection = ConnectionManager::get('default');
assert($connection instanceof Connection);
$driver = $connection->getDriver();
$driver->connect();
$pdo = (new ReflectionProperty($driver, 'pdo'))->getValue($driver);
(require ROOT . '/seed.php')($pdo);

$suite = Suite::load(dirname(__DIR__) . '/benchmarks');
$result = Worker::run($suite->subjects[$id], $mode, (int)$samples, (int)$sampleNs);
fwrite(STDOUT, "\n@@" . json_encode($result, JSON_THROW_ON_ERROR | JSON_PARTIAL_OUTPUT_ON_ERROR) . "\n");
