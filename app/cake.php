<?php
declare(strict_types=1);

// Equivalent of bin/cake.php
require __DIR__ . '/boot.php';

$runner = new Cake\Console\CommandRunner(new App\Application(__DIR__ . '/config'), 'cake');
exit($runner->run($argv));
