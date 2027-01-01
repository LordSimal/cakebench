<?php $this->assign('title', __('New article')) ?>
<?= $this->Form->create($article) ?>
<?= $this->Form->control('user_id', ['options' => $users]) ?>
<?= $this->Form->control('title') ?>
<?= $this->Form->control('slug') ?>
<?= $this->Form->control('body', ['rows' => 5]) ?>
<?= $this->Form->control('published') ?>
<?= $this->Form->control('tags._ids', ['options' => $tags]) ?>
<?= $this->Form->button(__('Save')) ?>
<?= $this->Form->end() ?>
