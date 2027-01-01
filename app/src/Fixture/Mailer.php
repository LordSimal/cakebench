<?php
declare(strict_types=1);

namespace App\Fixture;

/**
 * Helper for the Container benchmarks.
 */
class Mailer
{
    public function __construct(public Logger $logger)
    {
    }
}
