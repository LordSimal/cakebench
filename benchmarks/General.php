<?php
declare(strict_types=1);

use App\Application;
use Cake\Cache\Cache;
use Cake\Collection\Collection;
use Cake\Core\Configure;
use Cake\Http\Server;
use Cake\Http\ServerRequestFactory;
use Cake\I18n\DateTime;
use Cake\ORM\TableRegistry;
use Cake\Routing\Router;
use Cake\Utility\Hash;
use Cake\Utility\Inflector;
use Cake\Utility\Text;
use CakeBench\Suite;
use function Cake\Core\h;
use function Cake\I18n\__;

/**
 * What nearly every application does, following the structure of the book:
 * request cycle, controllers + views, ORM, forms, commands and the everyday helpers.
 */
return function (Suite $suite): void {
    $token = str_repeat('a', 16);
    // Same construction as CsrfProtectionMiddleware::createToken(), but deterministic.
    $csrf = base64_encode($token . hash_hmac('sha1', $token, 'cakebench-cakebench-cakebench-cakebench-cakebench'));
    $post = http_build_query([
        '_csrfToken' => $csrf,
        'user_id' => 1,
        'title' => 'A brand new article',
        'slug' => 'a-brand-new-article',
        'body' => 'Some text',
        'published' => '1',
        'tags' => ['_ids' => ['1', '2', '3']],
    ]);

    $suite->request('Request: empty PHP script (reference, no CakePHP)', ['REQUEST_URI' => '/'], script: 'noop.php');
    $suite->request('Request: hello world action', ['REQUEST_URI' => '/hello']);
    $suite->request('Request: paginated HTML list (20 rows, 2 associations)', ['REQUEST_URI' => '/']);
    $suite->request('Request: HTML detail page (3 associations)', ['REQUEST_URI' => '/articles/10']);
    $suite->request('Request: HTML form page', ['REQUEST_URI' => '/articles/add']);
    $suite->request('Request: form POST, validate, save, redirect', [
        'REQUEST_URI' => '/articles/add',
        'REQUEST_METHOD' => 'POST',
        'HTTP_COOKIE' => 'csrfToken=' . rawurlencode($csrf),
        'BENCH_POST' => $post,
    ], 302);
    $suite->request('Request: JSON API list (20 rows, 2 associations)', ['REQUEST_URI' => '/articles.json', 'HTTP_ACCEPT' => 'application/json']);
    $suite->request('Request: 404 error page', ['REQUEST_URI' => '/articles/999999'], 404);
    $suite->command('Command: bin/cake hello (whole process, no OPcache)', ['hello', 'World', '--yell']);

    $suite->add('In-process: full middleware stack + hello world action', fn(): Closure => function (): string {
        Router::reload();
        // Like a long running worker: config is loaded once, everything else per request.
        $application = new class (CONFIG) extends Application {
            public function bootstrap(): void
            {
            }
        };
        $request = ServerRequestFactory::fromGlobals(['REQUEST_URI' => '/hello', 'REQUEST_METHOD' => 'GET', 'HTTP_HOST' => 'localhost']);

        return (string)(new Server($application))->run($request)->getBody();
    });
    $suite->add('Recipe: find 20 articles with Users + Tags', function (): Closure {
        $articles = TableRegistry::getTableLocator()->get('Articles');

        return fn() => $articles->find('published')->contain(['Users', 'Tags'])->orderBy(['Articles.id' => 'ASC'])->limit(20)->all()->toList();
    });
    $suite->add('Recipe: get one record by id', function (): Closure {
        $articles = TableRegistry::getTableLocator()->get('Articles');

        return fn() => $articles->get(10);
    });
    $suite->add('Recipe: newEntity + validate + save + delete', function (): Closure {
        $articles = TableRegistry::getTableLocator()->get('Articles');

        return function () use ($articles): bool {
            $article = $articles->newEntity(['user_id' => 1, 'title' => 'A new article', 'slug' => 'a-new-article', 'body' => 'Text', 'published' => true]);
            $articles->saveOrFail($article);

            return $articles->delete($article);
        };
    });
    $suite->add('Recipe: everyday utility mix', function (): Closure {
        Cache::write('bench_mix', ['a' => 1]);
        $rows = array_map(fn(int $i): array => ['id' => $i, 'name' => "Name {$i}", 'group' => 'g' . $i % 3], range(1, 20));

        return fn(): array => [
            Configure::read('App.encoding'),
            Cache::read('bench_mix'),
            __('Hello {0}', 'World'),
            h('<b>"escaped" & safe</b>'),
            Inflector::underscore('ArticlesTags'),
            Text::slug('Hello Wörld, this is CakePHP'),
            Hash::combine($rows, '{n}.id', '{n}.name', '{n}.group'),
            (new Collection($rows))->filter(fn(array $row): bool => $row['id'] > 10)->extract('name')->toList(),
            Router::url(['controller' => 'Articles', 'action' => 'view', 5]),
            (new DateTime('2026-01-01 12:00:00'))->addDays(3)->i18nFormat('yyyy-MM-dd'),
        ];
    });
};
