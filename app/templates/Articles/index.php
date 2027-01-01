<?php $this->assign('title', __('Articles')) ?>
<table>
    <tr>
        <th><?= $this->Paginator->sort('id') ?></th>
        <th><?= $this->Paginator->sort('title') ?></th>
        <th><?= __('Author') ?></th>
        <th><?= __('Summary') ?></th>
        <th><?= __('Tags') ?></th>
        <th><?= $this->Paginator->sort('created') ?></th>
    </tr>
    <?php foreach ($articles as $article) : ?>
        <?= $this->element('article_row', ['article' => $article]) ?>
    <?php endforeach ?>
</table>
<ul class="pagination">
    <?= $this->Paginator->first() ?><?= $this->Paginator->prev() ?><?= $this->Paginator->numbers() ?><?= $this->Paginator->next() ?><?= $this->Paginator->last() ?>
</ul>
<p><?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')) ?></p>
