<?php
declare(strict_types=1);

use Cake\Validation\Validation;
use Cake\Validation\Validator;
use CakeBench\Suite;

return function (Suite $suite): void {
    $build = fn(): Validator => (new Validator())
        ->requirePresence('title')->notEmptyString('title')->lengthBetween('title', [3, 100])
        ->email('email')->notEmptyString('email')
        ->integer('age')->range('age', [18, 99])->allowEmptyString('age')
        ->date('born')
        ->inList('role', ['admin', 'user'])
        ->url('website')->allowEmptyString('website')
        ->add('nick', 'custom', ['rule' => fn($value): bool => $value !== 'root', 'message' => 'No']);
    $valid = ['title' => 'Hello', 'email' => 'a@example.com', 'age' => '42', 'born' => '1980-01-01', 'role' => 'user', 'website' => 'https://example.com', 'nick' => 'joe'];

    $suite->add('build validator with 7 fields', fn(): Closure => fn() => count($build()));
    $suite->add('validate() valid data', function () use ($build, $valid): Closure {
        $validator = $build();

        return fn() => $validator->validate($valid);
    });
    $suite->add('validate() all fields invalid', function () use ($build): Closure {
        $validator = $build();
        $data = ['title' => 'x', 'email' => 'nope', 'age' => '7', 'born' => 'never', 'role' => 'god', 'website' => 'x y', 'nick' => 'root'];

        return fn() => $validator->validate($data);
    });
    $suite->add('validate() nested many, 10 rows', function () use ($build, $valid): Closure {
        $validator = (new Validator())->addNestedMany('rows', $build());
        $data = ['rows' => array_fill(0, 10, $valid)];

        return fn() => $validator->validate($data);
    });
    $suite->add('Validation: static checks', fn(): Closure => fn(): array => [
        Validation::email('a@example.com'),
        Validation::url('https://example.com/path'),
        Validation::date('2026-01-01'),
        Validation::uuid('0190a5b2-7b3c-7d4e-8f5a-6b7c8d9e0f1a'),
        Validation::ip('127.0.0.1'),
        Validation::decimal('12.50', 2),
    ]);
};
