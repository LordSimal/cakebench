<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ArticlesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('articles');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Users', ['foreignKey' => 'user_id', 'joinType' => 'INNER']);
        $this->hasMany('Comments', ['foreignKey' => 'article_id']);
        $this->belongsToMany('Tags', ['joinTable' => 'articles_tags']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->integer('user_id')
            ->notEmptyString('user_id')
            ->scalar('title')
            ->minLength('title', 5)
            ->maxLength('title', 255)
            ->requirePresence('title', 'create')
            ->notEmptyString('title')
            ->scalar('slug')
            ->maxLength('slug', 191)
            ->requirePresence('slug', 'create')
            ->notEmptyString('slug')
            ->scalar('body')
            ->allowEmptyString('body')
            ->boolean('published')
            ->allowEmptyString('published');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['slug']), ['errorField' => 'slug']);
        $rules->add($rules->existsIn('user_id', 'Users'), ['errorField' => 'user_id']);

        return $rules;
    }

    public function findPublished(SelectQuery $query): SelectQuery
    {
        return $query->where(['Articles.published' => true]);
    }
}
