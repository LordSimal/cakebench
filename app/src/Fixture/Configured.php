<?php
declare(strict_types=1);

namespace App\Fixture;

use Cake\Core\InstanceConfigTrait;

/**
 * Helper for the Core benchmarks.
 */
class Configured
{
    use InstanceConfigTrait;

    // Both spellings, the property was renamed in 6.x.
    protected array $_defaultConfig = ['a' => ['b' => ['c' => 1]], 'd' => 2, 'e' => null];
    protected array $defaultConfig = ['a' => ['b' => ['c' => 1]], 'd' => 2, 'e' => null];
}
