<?php
declare(strict_types=1);

namespace App\View\Cell;

use Cake\View\Cell;

class RecentCell extends Cell
{
    public function display(): void
    {
        $this->set('titles', ['First', 'Second', 'Third']);
    }
}
