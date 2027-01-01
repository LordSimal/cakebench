<?php
declare(strict_types=1);

namespace App\Form;

use Cake\Form\Form;
use Cake\Form\Schema;
use Cake\Validation\Validator;

class ContactForm extends Form
{
    // 5.x hook
    protected function _buildSchema(Schema $schema): Schema
    {
        return $this->buildSchema($schema);
    }

    // 6.x hook
    protected function buildSchema(Schema $schema): Schema
    {
        return $schema
            ->addField('name', 'string')
            ->addField('email', ['type' => 'string'])
            ->addField('body', ['type' => 'text']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator->minLength('name', 3)->email('email')->notEmptyString('body');
    }

    // 5.x hook
    protected function _execute(array $data): bool
    {
        return true;
    }

    // 6.x hook
    protected function process(array $data): bool
    {
        return true;
    }
}
