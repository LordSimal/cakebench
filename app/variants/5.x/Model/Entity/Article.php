<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Article extends Entity
{
    protected array $_accessible = [
        'user_id' => true,
        'title' => true,
        'slug' => true,
        'body' => true,
        'published' => true,
        'tags' => true,
        'comments' => true,
    ];

    protected function _getSummary(): string
    {
        return substr((string)$this->body, 0, 80);
    }
}
