<?php
declare(strict_types=1);

use App\Form\ContactForm;
use CakeBench\Suite;

return function (Suite $suite): void {
    $suite->add('execute() valid data', fn(): Closure => fn() => (new ContactForm())->execute(['name' => 'Jane', 'email' => 'jane@example.com', 'body' => 'Hi']));
    $suite->add('validate() invalid data', fn(): Closure => function (): array {
        $form = new ContactForm();
        $form->validate(['name' => 'J', 'email' => 'nope', 'body' => '']);

        return array_keys($form->getErrors());
    });
};
