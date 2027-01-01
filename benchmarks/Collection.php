<?php
declare(strict_types=1);

use Cake\Collection\Collection;
use CakeBench\Suite;

return function (Suite $suite): void {
    $rows = array_map(fn(int $i): array => [
        'id' => $i,
        'parent_id' => $i > 10 ? intdiv($i, 10) : null,
        'name' => "Name {$i}",
        'price' => $i * 37 % 100,
        'category' => ['name' => 'Cat ' . $i % 5],
    ], range(1, 100));

    $suite->add('map + filter + reduce chain, 100 rows', fn(): Closure => fn() => (new Collection($rows))
        ->map(fn(array $row): int => $row['price'] * 2)
        ->filter(fn(int $price): bool => $price > 50)
        ->reduce(fn(int $sum, int $price): int => $sum + $price, 0));
    $suite->add('extract() nested path, 100 rows', fn(): Closure => fn() => (new Collection($rows))->extract('category.name')->toList());
    $suite->add('combine() key/value, 100 rows', fn(): Closure => fn() => (new Collection($rows))->combine('id', 'name')->toArray());
    $suite->add('groupBy() + countBy(), 100 rows', fn(): Closure => fn() => [
        (new Collection($rows))->groupBy('category.name')->toArray(),
        (new Collection($rows))->countBy('category.name')->toArray(),
    ]);
    $suite->add('sortBy(), 100 rows', fn(): Closure => fn() => (new Collection($rows))->sortBy('price')->toList());
    $suite->add('nest() tree, 100 rows', fn(): Closure => fn() => (new Collection($rows))->nest('id', 'parent_id')->toList());
    $suite->add('sumOf/avg/min/max, 100 rows', fn(): Closure => function () use ($rows): array {
        $collection = new Collection($rows);

        return [$collection->sumOf('price'), $collection->avg('price'), $collection->min('price'), $collection->max('price')];
    });
    $suite->add('lazy chunk() + take(), 100 rows', fn(): Closure => fn() => (new Collection($rows))->chunk(10)->take(3)->toList());
};
