<?php
declare(strict_types=1);

use Cake\Lock\Engine\FileLockEngine;
use Cake\Lock\Lock;
use CakeBench\Suite;

return function (Suite $suite): void {
    $suite->add('synchronized(), FileLockEngine', function (): Closure {
        Lock::setConfig('bench', ['className' => FileLockEngine::class, 'path' => TMP . 'locks/']);

        return fn() => Lock::synchronized('key', fn(): string => 'done', config: 'bench');
    });
};
