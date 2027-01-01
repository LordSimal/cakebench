<?php
declare(strict_types=1);

use App\Model\Entity\Article;
use Cake\Datasource\Paging\NumericPaginator;
use Cake\Datasource\RulesChecker;
use Cake\ORM\TableRegistry;
use CakeBench\Suite;

return function (Suite $suite): void {
    $fields = ['id' => 1, 'user_id' => 2, 'title' => 'Title', 'slug' => 'title', 'body' => 'Some text', 'published' => true];

    // Same constructor options as the ORM. Every entity gets its own row array, as after a query.
    $suite->add('hydrate 100 entities', fn(): Closure => function () use ($fields): array {
        $entities = [];
        for ($i = 0; $i < 100; $i++) {
            $entities[] = new Article(['id' => $i] + $fields, ['useSetters' => false, 'markClean' => true, 'markNew' => false, 'source' => 'Articles']);
        }

        return $entities;
    });
    $suite->add('entity: read 6 fields × 20', fn(): Closure => function () use ($fields): array {
        static $entity;
        $entity ??= new Article($fields);
        for ($i = 0; $i < 20; $i++) {
            $result = [$entity->id, $entity->user_id, $entity->title, $entity->slug, $entity->body, $entity->published];
        }

        return $result;
    });
    $suite->add('entity: virtual field accessor × 20', fn(): Closure => function () use ($fields): string {
        static $entity;
        $entity ??= new Article($fields);
        for ($i = 0; $i < 20; $i++) {
            $result = $entity->summary;
        }

        return $result;
    });
    $suite->add('entity: set, dirty check, extract original', fn(): Closure => function () use ($fields): array {
        $entity = new Article($fields, ['markClean' => true, 'markNew' => false]);
        $entity->title = 'Changed';
        $entity->set('body', 'Changed too');

        return [$entity->getDirty(), $entity->isDirty('title'), $entity->getOriginal('title'), $entity->extract(['title', 'body'], true)];
    });
    $suite->add('entity: toArray() with nested entities', fn(): Closure => function () use ($fields): array {
        $entity = new Article($fields + ['comments' => array_map(fn(int $i): Article => new Article(['id' => $i, 'body' => 'x']), range(1, 10))]);

        return $entity->toArray();
    });
    $suite->add('entity: error handling', fn(): Closure => function () use ($fields): array {
        $entity = new Article($fields);
        $entity->setError('title', ['required' => 'Required']);
        $entity->setErrors(['body' => ['length' => 'Too short']]);

        return [$entity->hasErrors(), $entity->getErrors(), $entity->getError('title')];
    });
    $suite->add('RulesChecker: 3 rules', fn(): Closure => function () use ($fields): bool {
        $rules = new RulesChecker();
        $rules->add(fn($entity): bool => $entity->title !== '', 'title', ['errorField' => 'title']);
        $rules->add(fn($entity): bool => $entity->body !== '', 'body', ['errorField' => 'body']);
        $rules->addCreate(fn($entity): bool => $entity->published, 'published', ['errorField' => 'published']);

        return $rules->check(new Article($fields), 'create');
    });
    $suite->add('NumericPaginator: page 3, sorted', function (): Closure {
        $articles = TableRegistry::getTableLocator()->get('Articles');
        $paginator = new NumericPaginator();

        return function () use ($articles, $paginator): array {
            $result = $paginator->paginate($articles->find(), ['page' => 3, 'sort' => 'title', 'direction' => 'desc'], ['limit' => 20]);

            return [$result->totalCount(), $result->pageCount(), count($result)];
        };
    });
};
