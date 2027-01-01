<?php
declare(strict_types=1);

use App\Fixture\Listener;
use CakeBench\Suite;
use Cake\Event\Event;
use Cake\Event\EventManager;

return function (Suite $suite): void {
    foreach ([0, 1, 10] as $count) {
        $suite->add("dispatch to {$count} listener(s)", function () use ($count): Closure {
            $manager = new EventManager();
            for ($i = 0; $i < $count; $i++) {
                $manager->on('Bench.event', function (): void {
                });
            }

            return fn() => $manager->dispatch(new Event('Bench.event', $manager, ['a' => 1]))->getName();
        });
    }
    $suite->add('attach + detach listener object', function (): Closure {
        $manager = new EventManager();

        return function () use ($manager): int {
            $listener = new Listener();
            $manager->on($listener);
            $manager->dispatch('Bench.a');
            $manager->off($listener);

            return $listener->calls;
        };
    });
};
