<?php
declare(strict_types=1);

namespace App\Fixture;

use Cake\Event\EventListenerInterface;

/**
 * Helper for the Event benchmarks.
 */
class Listener implements EventListenerInterface
{
    public int $calls = 0;

    public function implementedEvents(): array
    {
        return ['Bench.a' => 'handle', 'Bench.b' => ['callable' => 'handle', 'priority' => 5]];
    }

    public function handle(): void
    {
        $this->calls++;
    }
}
