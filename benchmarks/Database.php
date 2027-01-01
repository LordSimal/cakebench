<?php
declare(strict_types=1);

use Cake\Database\Expression\QueryExpression;
use Cake\Database\Schema\Collection as SchemaCollection;
use Cake\Database\TypeFactory;
use Cake\Database\ValueBinder;
use Cake\Datasource\ConnectionManager;
use CakeBench\Suite;

return function (Suite $suite): void {
    $db = fn() => ConnectionManager::get('default');

    $suite->add('build + compile simple SELECT', function () use ($db): Closure {
        $connection = $db();

        return fn() => $connection->selectQuery(['id', 'title'], 'articles')->where(['id' => 5])->sql();
    });
    $suite->add('build + compile complex SELECT (joins, OR, IN, functions)', function () use ($db): Closure {
        $connection = $db();

        return function () use ($connection): string {
            $query = $connection->selectQuery(['a.id', 'u.name'], ['a' => 'articles']);

            return $query
                ->select(['total' => $query->func()->count('*')])
                ->innerJoin(['u' => 'users'], ['u.id = a.user_id'])
                ->leftJoin(['c' => 'comments'], ['c.article_id = a.id'])
                ->where([
                    'a.published' => true,
                    'OR' => ['a.title LIKE' => '%cake%', 'u.name' => 'User 1'],
                    'a.id IN' => range(1, 10),
                    'a.created >=' => '2026-01-01',
                ], ['a.published' => 'boolean', 'a.id' => 'integer'])
                ->groupBy(['a.id', 'u.name'])
                ->orderByDesc('a.id')
                ->limit(10)
                ->sql();
        };
    });
    $suite->add('QueryExpression: nested conditions to SQL', fn(): Closure => fn() => (new QueryExpression([
        'a' => 1,
        'b >' => 2,
        'OR' => ['c IS' => null, 'd !=' => 4, 'AND' => ['e' => 5, 'f LIKE' => '%x%']],
    ]))->sql(new ValueBinder()));
    $suite->add('execute raw SQL, fetch 20 rows', function () use ($db): Closure {
        $connection = $db();

        return fn() => $connection->execute('SELECT id, title FROM articles LIMIT ?', [20], ['integer'])->fetchAll('assoc');
    });
    $suite->add('SelectQuery with type casting, 100 rows', function () use ($db): Closure {
        $connection = $db();

        return fn() => $connection->selectQuery(['id', 'user_id', 'published', 'created'], 'articles')
            ->setDefaultTypes([])
            ->setSelectTypeMap(['id' => 'integer', 'user_id' => 'integer', 'published' => 'boolean', 'created' => 'datetime'])
            ->limit(100)
            ->execute()
            ->fetchAll('assoc');
    });
    $suite->add('insert + update + delete one row', function () use ($db): Closure {
        $connection = $db();

        return fn(): array => [
            $connection->insert('tags', ['id' => 9999, 'title' => 'new'])->rowCount(),
            $connection->update('tags', ['title' => 'changed'], ['id' => 9999])->rowCount(),
            $connection->delete('tags', ['id' => 9999])->rowCount(),
        ];
    });
    $suite->add('transactional() empty callback', function () use ($db): Closure {
        $connection = $db();

        return fn() => $connection->transactional(fn(): bool => true);
    });
    $suite->add('type system: toPHP for 5 types × 20', function () use ($db): Closure {
        $driver = $db()->getDriver();
        $types = array_map(TypeFactory::build(...), ['integer', 'boolean', 'datetime', 'json', 'decimal']);
        $values = ['42', '1', '2026-01-01 12:00:00', '{"a":1}', '12.50'];

        return function () use ($types, $values, $driver): array {
            $result = [];
            for ($i = 0; $i < 20; $i++) {
                foreach ($types as $key => $type) {
                    $result[] = $type->toPHP($values[$key], $driver);
                }
            }

            return $result;
        };
    });
    $suite->add('schema reflection of one table (uncached)', function () use ($db): Closure {
        $collection = new SchemaCollection($db());

        return fn() => $collection->describe('articles')->columns();
    });
};
