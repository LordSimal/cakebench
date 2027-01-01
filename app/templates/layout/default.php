<!DOCTYPE html>
<html>
<head>
    <?= $this->Html->charset() ?>
    <title><?= $this->fetch('title') ?></title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Html->css(['normalize.min', 'milligram.min', 'cake']) ?>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body>
    <nav>
        <?= $this->Html->link('Home', ['_name' => 'home']) ?>
        <?= $this->Html->link(__('New article'), ['controller' => 'Articles', 'action' => 'add']) ?>
    </nav>
    <main><?= $this->Flash->render() ?><?= $this->fetch('content') ?></main>
</body>
</html>
