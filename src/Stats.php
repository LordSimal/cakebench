<?php
declare(strict_types=1);

namespace CakeBench;

use Random\Engine\Mt19937;
use Random\Randomizer;

final class Stats
{
    /**
     * @param list<float|int> $values
     */
    public static function median(array $values): float
    {
        sort($values);
        $n = count($values);
        $mid = intdiv($n, 2);

        return $n % 2 ? (float)$values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
    }

    /**
     * 95 % bootstrap confidence interval of the median. Seeded, so reports are reproducible.
     *
     * @param list<float> $values
     * @return array{float, float}
     */
    public static function interval(array $values, int $resamples = 2000): array
    {
        $random = new Randomizer(new Mt19937(42));
        $last = count($values) - 1;
        $medians = [];
        for ($i = 0; $i < $resamples; $i++) {
            $sample = [];
            for ($j = 0; $j <= $last; $j++) {
                $sample[] = $values[$random->getInt(0, $last)];
            }
            $medians[] = self::median($sample);
        }
        sort($medians);

        return [$medians[(int)($resamples * 0.025)], $medians[(int)($resamples * 0.975) - 1]];
    }

    /**
     * @param list<float> $values
     */
    public static function geomean(array $values): float
    {
        return exp(array_sum(array_map(log(...), $values)) / count($values));
    }
}
