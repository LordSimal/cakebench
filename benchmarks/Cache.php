<?php
declare(strict_types=1);

use Cake\Cache\Cache;
use Cake\Cache\Engine\ArrayEngine;
use Cake\Cache\Engine\FileEngine;
use CakeBench\Suite;

return function (Suite $suite): void {
    $data = array_fill_keys(range(1, 50), ['id' => 1, 'name' => 'Some name', 'tags' => ['a', 'b', 'c']]);
    $config = function (string $class): void {
        Cache::setConfig('bench', ['className' => $class, 'path' => CACHE, 'prefix' => 'bench_']);
    };

    $suite->add('read() hit, ArrayEngine', function () use ($config, $data): Closure {
        $config(ArrayEngine::class);
        Cache::write('key', $data, 'bench');

        return fn() => Cache::read('key', 'bench');
    });
    $suite->add('write(), ArrayEngine', function () use ($config, $data): Closure {
        $config(ArrayEngine::class);

        return fn() => Cache::write('key', $data, 'bench');
    });
    $suite->add('remember() hit, ArrayEngine', function () use ($config, $data): Closure {
        $config(ArrayEngine::class);

        return fn() => Cache::remember('key', fn() => $data, 'bench');
    });
    $suite->add('writeMany() + readMany() 10 keys, ArrayEngine', function () use ($config): Closure {
        $config(ArrayEngine::class);
        $values = array_combine(array_map(fn(int $i): string => "key{$i}", range(1, 10)), range(1, 10));

        return function () use ($values): array {
            Cache::writeMany($values, 'bench');

            return Cache::readMany(array_keys($values), 'bench');
        };
    });
    $suite->add('read() hit, FileEngine', function () use ($config, $data): Closure {
        $config(FileEngine::class);
        Cache::write('key', $data, 'bench');

        return fn() => Cache::read('key', 'bench');
    });
    $suite->add('write(), FileEngine', function () use ($config, $data): Closure {
        $config(FileEngine::class);

        return fn() => Cache::write('key', $data, 'bench');
    });
};
