<?php
declare(strict_types=1);

namespace CakeBench;

use Closure;

/**
 * Registry of benchmark subjects. Every file in benchmarks/ is one group.
 */
final class Suite
{
    /** @var array<string, array<string, mixed>> */
    public array $subjects = [];

    private string $group = '';

    public static function load(string $dir): self
    {
        $suite = new self();
        foreach (glob($dir . '/*.php') as $file) {
            $suite->group = basename($file, '.php');
            (require $file)($suite);
        }

        return $suite;
    }

    /**
     * In-process subject.
     *
     * @param \Closure $setup Runs once per process, unmeasured, and returns the measured operation.
     *   The operation should return its result: it is used for the retained-memory figure
     *   and to verify that all targets compute the same thing.
     * @param bool $compare Set to false when the result legitimately differs between targets.
     */
    public function add(string $name, Closure $setup, bool $compare = true): void
    {
        $this->register($name, ['type' => 'op', 'setup' => $setup, 'compare' => $compare]);
    }

    /**
     * Full HTTP request with a fresh PHP request lifecycle (php-cgi), warm OPcache.
     *
     * @param array<string, string> $env
     */
    public function request(string $name, array $env, int $status = 200, string $script = 'index.php'): void
    {
        $this->register($name, ['type' => 'request', 'env' => $env, 'status' => $status, 'script' => $script, 'compare' => false]);
    }

    /**
     * Full CLI process without OPcache.
     *
     * @param list<string> $argv
     */
    public function command(string $name, array $argv): void
    {
        $this->register($name, ['type' => 'command', 'argv' => $argv, 'compare' => true]);
    }

    private function register(string $name, array $subject): void
    {
        $id = $this->group . '/' . $name;
        if (isset($this->subjects[$id])) {
            throw new \LogicException("Duplicate subject {$id}");
        }
        $this->subjects[$id] = $subject + ['group' => $this->group, 'name' => $name];
    }
}
