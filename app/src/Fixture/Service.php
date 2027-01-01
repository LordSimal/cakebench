<?php
declare(strict_types=1);

namespace App\Fixture;

/**
 * Helper for the Container benchmarks.
 */
class Service
{
    public function __construct(public Mailer $mailer, public Logger $logger)
    {
    }
}
