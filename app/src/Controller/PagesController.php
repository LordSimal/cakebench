<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;

class PagesController extends AppController
{
    public function hello(): Response
    {
        return $this->response->withStringBody('Hello World');
    }
}
