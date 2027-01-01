<?php $this->assign('title', $article->title) ?>
<h1><?= h($article->title) ?></h1>
<p><?= h($article->user->name) ?>, <?= $article->created->i18nFormat('yyyy-MM-dd HH:mm') ?></p>
<div><?= $this->Text->autoParagraph(h($article->body)) ?></div>
<?php foreach ($article->tags as $tag) : ?><?= $this->Html->link($tag->title, ['controller' => 'Tags', 'action' => 'view', $tag->id]) ?><?php endforeach ?>
<?php foreach ($article->comments as $comment) : ?>
    <blockquote><?= h($comment->body) ?> <cite><?= h($comment->user->name) ?></cite></blockquote>
<?php endforeach ?>
