<?php
declare(strict_types=1);

/**
 * Creates the deterministic sample data. Plain PDO, so both targets get
 * byte-identical tables.
 */
return function (PDO $pdo): void {
    $pdo->beginTransaction();
    foreach ([
        'CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, email VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, created DATETIME, modified DATETIME)',
        'CREATE TABLE articles (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(191) NOT NULL UNIQUE, body TEXT, published BOOLEAN DEFAULT FALSE, created DATETIME, modified DATETIME)',
        'CREATE TABLE comments (id INTEGER PRIMARY KEY AUTOINCREMENT, article_id INTEGER NOT NULL, user_id INTEGER NOT NULL, body TEXT, created DATETIME)',
        'CREATE INDEX comments_article ON comments (article_id)',
        'CREATE TABLE tags (id INTEGER PRIMARY KEY AUTOINCREMENT, title VARCHAR(191))',
        'CREATE TABLE articles_tags (article_id INTEGER NOT NULL, tag_id INTEGER NOT NULL, PRIMARY KEY (article_id, tag_id))',
    ] as $sql) {
        $pdo->exec($sql);
    }
    $insert = function (string $table, array $row) use ($pdo): void {
        $pdo->prepare(sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(',', array_keys($row)),
            implode(',', array_fill(0, count($row), '?')),
        ))->execute(array_values($row));
    };
    $time = fn(int $i): string => gmdate('Y-m-d H:i:s', 1767225600 + $i * 3661);
    $lorem = str_repeat('Lorem ipsum dolor sit amet, consetetur sadipscing elitr. ', 8);
    for ($i = 1; $i <= 20; $i++) {
        $insert('users', ['email' => "user{$i}@example.com", 'name' => "User {$i}", 'created' => $time($i), 'modified' => $time($i)]);
        $insert('tags', ['title' => "Tag {$i}"]);
    }
    for ($i = 1; $i <= 200; $i++) {
        $insert('articles', ['user_id' => $i % 20 + 1, 'title' => "Article number {$i}", 'slug' => "article-number-{$i}", 'body' => $lorem, 'published' => 1, 'created' => $time($i), 'modified' => $time($i)]);
        for ($j = 0; $j < 5; $j++) {
            $insert('comments', ['article_id' => $i, 'user_id' => ($i + $j) % 20 + 1, 'body' => "Comment {$j} on {$i}", 'created' => $time($i + $j)]);
        }
        for ($j = 0; $j < 3; $j++) {
            $insert('articles_tags', ['article_id' => $i, 'tag_id' => ($i + $j * 7) % 20 + 1]);
        }
    }
    $pdo->commit();
};
