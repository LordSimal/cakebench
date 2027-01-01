<?php
declare(strict_types=1);

use Cake\Log\Engine\ArrayLog;
use Cake\Log\Engine\FileLog;
use Cake\Log\Log;
use CakeBench\Suite;

return function (Suite $suite): void {
    $suite->add('write with placeholders, ArrayLog', function (): Closure {
        Log::setConfig('bench', ['className' => ArrayLog::class]);

        return function (): array {
            Log::info('User {name} logged in', ['name' => 'jane']);
            $engine = Log::engine('bench');
            $lines = $engine->read();
            $engine->clear();

            return $lines;
        };
    }, compare: false);
    $suite->add('write, FileLog', function (): Closure {
        Log::setConfig('bench', ['className' => FileLog::class, 'path' => LOGS, 'file' => 'bench', 'size' => 0]);

        return fn() => Log::warning('Something happened');
    });
    $suite->add('message ignored by level', function (): Closure {
        foreach (Log::configured() as $name) {
            Log::drop($name);
        }
        Log::setConfig('bench', ['className' => ArrayLog::class, 'levels' => ['error']]);

        return fn() => Log::debug('Nobody listens');
    });
};
