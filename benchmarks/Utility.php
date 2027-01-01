<?php
declare(strict_types=1);

use Cake\Utility\Hash;
use Cake\Utility\Inflector;
use Cake\Utility\Security;
use Cake\Utility\Text;
use Cake\Utility\Xml;
use CakeBench\Suite;

return function (Suite $suite): void {
    $rows = array_map(fn(int $i): array => ['Article' => ['id' => $i, 'title' => "Title {$i}", 'user' => ['name' => 'U' . $i % 4]]], range(1, 50));
    $words = ['Article', 'Person', 'Category', 'Status', 'UserAccount', 'news', 'Child', 'Mouse', 'Bus', 'Datum'];

    $suite->add('Hash::get() 20 × dotted path', fn(): Closure => function () use ($rows): string {
        for ($i = 0; $i < 20; $i++) {
            $value = Hash::get($rows, "{$i}.Article.user.name");
        }

        return $value;
    });
    $suite->add('Hash::extract() {n} path, 50 rows', fn(): Closure => fn() => Hash::extract($rows, '{n}.Article.title'));
    $suite->add('Hash::extract() with condition, 50 rows', fn(): Closure => fn() => Hash::extract($rows, '{n}.Article[id>25].title'));
    $suite->add('Hash::combine() grouped, 50 rows', fn(): Closure => fn() => Hash::combine($rows, '{n}.Article.id', '{n}.Article.title', '{n}.Article.user.name'));
    $suite->add('Hash::sort() 50 rows', fn(): Closure => fn() => Hash::sort($rows, '{n}.Article.id', 'desc'));
    $suite->add('Hash::merge() + insert() + remove()', fn(): Closure => fn() => Hash::remove(Hash::insert(Hash::merge(['a' => ['b' => 1]], ['a' => ['c' => 2]]), 'a.d', 3), 'a.b'));
    $suite->add('Hash::flatten() + expand(), 50 rows', fn(): Closure => fn() => Hash::expand(Hash::flatten($rows)));
    $suite->add('Inflector: 10 words, uncached', fn(): Closure => function () use ($words): array {
        Inflector::reset();

        return array_map(fn(string $word): array => [Inflector::pluralize($word), Inflector::singularize($word), Inflector::underscore($word), Inflector::camelize($word)], $words);
    });
    $suite->add('Inflector: 10 words, cached', fn(): Closure => fn() => array_map(
        fn(string $word): array => [Inflector::pluralize($word), Inflector::singularize($word), Inflector::underscore($word), Inflector::camelize($word)],
        $words,
    ));
    $suite->add('Text: slug, truncate, excerpt', fn(): Closure => fn(): array => [
        Text::slug('Ein schöner Tag & mehr'),
        Text::truncate(str_repeat('Hello world ', 20), 50),
        Text::excerpt(str_repeat('Hello world ', 20) . 'needle' . str_repeat(' foo', 20), 'needle', 20),
    ]);
    $suite->add('Text::insert() 3 placeholders', fn(): Closure => fn() => Text::insert('{a} and {b} or {c}', ['a' => 1, 'b' => 2, 'c' => 3], ['before' => '{', 'after' => '}']));
    $suite->add('Text::uuid() (v4 in 5.x, v7 in 6.x)', fn(): Closure => fn() => strlen(Text::uuid()));
    $suite->add('Security: encrypt + decrypt', function (): Closure {
        $key = str_repeat('k', 32);

        return fn() => Security::decrypt(Security::encrypt('secret value', $key), $key);
    });
    $suite->add('Xml: fromArray + toArray', fn(): Closure => fn() => Xml::toArray(Xml::fromArray(['root' => ['item' => [['@id' => '1', 'name' => 'a'], ['@id' => '2', 'name' => 'b']]]])));
};
