<tr>
    <td><?= $this->Number->format($article->id) ?></td>
    <td><?= $this->Html->link($article->title, ['controller' => 'Articles', 'action' => 'view', $article->id]) ?></td>
    <td><?= h($article->user->name) ?></td>
    <td><?= h($article->summary) ?></td>
    <td><?php foreach ($article->tags as $tag) : ?><span><?= h($tag->title) ?></span><?php endforeach ?></td>
    <td><?= h($article->created) ?></td>
</tr>
