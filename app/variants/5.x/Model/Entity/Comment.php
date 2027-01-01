<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Comment extends Entity
{
    protected array $_accessible = [
        'article_id' => true,
        'user_id' => true,
        'body' => true,
    ];
}
