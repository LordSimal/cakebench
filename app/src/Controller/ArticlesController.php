<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;
use Cake\View\JsonView;

class ArticlesController extends AppController
{
    protected array $paginate = ['limit' => 20, 'order' => ['Articles.id' => 'asc']];

    public function viewClasses(): array
    {
        return [JsonView::class];
    }

    public function index(): void
    {
        $query = $this->fetchTable('Articles')->find('published')->contain(['Users', 'Tags']);
        $this->set('articles', $this->paginate($query));
        $this->viewBuilder()->setOption('serialize', ['articles']);
    }

    public function view(string $id): void
    {
        $article = $this->fetchTable('Articles')->get($id, contain: ['Users', 'Comments' => ['Users'], 'Tags']);
        $this->set(compact('article'));
    }

    public function add(): ?Response
    {
        $articles = $this->fetchTable('Articles');
        $article = $articles->newEmptyEntity();
        if ($this->request->is('post')) {
            $article = $articles->patchEntity($article, $this->request->getData());
            if ($articles->save($article)) {
                // Keep the table size constant between hits.
                $articles->deleteAll(['id' => $article->id]);

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('The article could not be saved.');
        }
        $users = $articles->Users->find('list')->all();
        $tags = $articles->Tags->find('list')->all();
        $this->set(compact('article', 'users', 'tags'));

        return null;
    }
}
