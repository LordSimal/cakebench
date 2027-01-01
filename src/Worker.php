<?php
declare(strict_types=1);

namespace CakeBench;

use Closure;
use JsonSerializable;
use Stringable;
use Traversable;

/**
 * Measures one in-process subject. Runs in its own PHP process.
 */
final class Worker
{
    public static function run(array $subject, string $mode, int $samples, int $sampleNs): array
    {
        $op = ($subject['setup'])();

        return match ($mode) {
            'time' => ['ns' => self::time($op, $samples, $sampleNs)],
            'memory' => self::memory($op),
            'check' => ['digest' => self::normalize($op())],
        };
    }

    /**
     * @return float Median nanoseconds per call.
     */
    private static function time(Closure $op, int $samples, int $sampleNs): float
    {
        // Warm up runtime caches, then find out how many calls fill one sample.
        $calls = 0;
        $start = hrtime(true);
        do {
            $op();
            $calls++;
            $elapsed = hrtime(true) - $start;
        } while ($calls < 3 || $elapsed < $sampleNs * 2);
        $revs = max(1, (int)round($sampleNs / ($elapsed / $calls)));

        $times = [];
        for ($i = 0; $i < $samples; $i++) {
            gc_collect_cycles();
            $start = hrtime(true);
            for ($r = 0; $r < $revs; $r++) {
                $op();
            }
            $times[] = (hrtime(true) - $start) / $revs;
        }

        return Stats::median($times);
    }

    /**
     * Peak: the most memory one call needs on top of what was in use before.
     * Retained: what stays allocated while the caller holds on to the result.
     */
    private static function memory(Closure $op): array
    {
        $result = null;
        $before = $peak = $after = 0;
        for ($i = 0; $i < 4; $i++) {
            $result = null;
            gc_collect_cycles();
            $before = memory_get_usage();
            memory_reset_peak_usage();
            $result = $op();
            $peak = memory_get_peak_usage();
            gc_collect_cycles();
            $after = memory_get_usage();
        }

        return ['peak' => $peak - $before, 'retained' => max(0, $after - $before)];
    }

    private static function normalize(mixed $value): mixed
    {
        return match (true) {
            is_float($value) => round($value, 6),
            is_array($value) => array_map(self::normalize(...), $value),
            $value instanceof JsonSerializable => self::normalize($value->jsonSerialize()),
            $value instanceof Traversable => self::normalize(iterator_to_array($value)),
            $value instanceof Stringable => (string)$value,
            is_object($value) => 'object',
            default => $value,
        };
    }
}
