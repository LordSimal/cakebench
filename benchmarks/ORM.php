<?php
declare(strict_types=1);

use Cake\ORM\Locator\TableLocator;
use Cake\ORM\TableRegistry;
use CakeBench\Suite;

return function (Suite $suite): void {
    $articles = fn() => TableRegistry::getTableLocator()->get('Articles');
    $input = ['user_id' => '1', 'title' => 'A new article', 'slug' => 'a-new-article', 'body' => 'Text', 'published' => '1'];

    $suite->add('TableLocator: build 4 tables + associations', fn(): Closure => function (): array {
        $locator = new TableLocator();
        TableRegistry::setTableLocator($locator);

        return array_map(fn(string $name): array => $locator->get($name)->associations()->keys(), ['Articles', 'Users', 'Comments', 'Tags']);
    });
    $suite->add('find: build + SQL only (contain belongsTo)', function () use ($articles): Closure {
        $table = $articles();

        return fn() => $table->find()->contain(['Users'])->where(['Articles.id >' => 5])->orderByDesc('Articles.id')->limit(10)->sql();
    });
    $suite->add('find: 100 entities, no associations', function () use ($articles): Closure {
        $table = $articles();

        return fn() => $table->find()->limit(100)->all()->toList();
    });
    $suite->add('find: 100 rows, hydration disabled', function () use ($articles): Closure {
        $table = $articles();
        if (CAKE_MAJOR < 6) {
            return fn() => $table->find()->disableHydration()->limit(100)->all()->toList();
        }

        return fn() => $table->unhydratedFind()->limit(100)->all()->toList();
    });
    $suite->add('find: contain belongsTo, 50 rows', function () use ($articles): Closure {
        $table = $articles();

        return fn() => $table->find()->contain(['Users'])->limit(50)->all()->toList();
    });
    $suite->add('find: contain hasMany, 50 + 250 rows', function () use ($articles): Closure {
        $table = $articles();

        return fn() => $table->find()->contain(['Comments'])->limit(50)->all()->toList();
    });
    $suite->add('find: contain belongsToMany, 50 + 150 rows', function () use ($articles): Closure {
        $table = $articles();

        return fn() => $table->find()->contain(['Tags'])->limit(50)->all()->toList();
    });
    $suite->add('find: matching() belongsToMany', function () use ($articles): Closure {
        $table = $articles();

        return fn() => $table->find()->matching('Tags', fn($query) => $query->where(['Tags.id' => 3]))->limit(20)->all()->count();
    });
    $suite->add("find('list')", function () use ($articles): Closure {
        $table = $articles();

        return fn() => $table->find('list')->limit(100)->toArray();
    });
    $suite->add('find: count() + exists()', function () use ($articles): Closure {
        $table = $articles();

        return fn(): array => [$table->find()->where(['user_id' => 3])->count(), $table->exists(['id' => 5])];
    });
    $suite->add('newEntity() with validation', function () use ($articles, $input): Closure {
        $table = $articles();

        return fn() => $table->newEntity($input)->toArray();
    });
    $suite->add('newEntity() with nested comments + tag ids', function () use ($articles, $input): Closure {
        $table = $articles();
        $data = $input + ['comments' => [['body' => 'a', 'user_id' => 1], ['body' => 'b', 'user_id' => 2]], 'tags' => ['_ids' => [1, 2, 3]]];

        return fn() => $table->newEntity($data, ['associated' => ['Comments', 'Tags']])->toArray();
    });
    $suite->add('patchEntity() existing record', function () use ($articles): Closure {
        $table = $articles();

        return function () use ($table): array {
            $entity = $table->newEntity(['title' => 'Old title', 'slug' => 'x'], ['validate' => false]);
            $entity->clean();

            return $table->patchEntity($entity, ['title' => 'New title', 'published' => '1'])->getDirty();
        };
    });
    $suite->add('save() update existing (rules + events)', function () use ($articles): Closure {
        $table = $articles();
        $entity = $table->get(1);

        return function () use ($table, $entity): bool {
            static $i = 0;
            $entity->title = 'Title number ' . ++$i;

            return (bool)$table->save($entity);
        };
    });
    $suite->add('saveMany() + deleteMany(), 10 rows', function () use ($articles): Closure {
        $tags = $articles()->Tags->getTarget();

        return function () use ($tags): bool {
            $entities = $tags->newEntities(array_map(fn(int $i): array => ['title' => "T{$i}"], range(1, 10)));
            $tags->saveManyOrFail($entities);
            $tags->deleteMany($entities);

            return true;
        };
    });
};
