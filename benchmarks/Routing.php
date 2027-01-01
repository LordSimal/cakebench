<?php
declare(strict_types=1);

use Cake\Http\ServerRequest;
use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;
use Cake\Routing\RouteCollection;
use Cake\Routing\Router;
use CakeBench\Suite;

return function (Suite $suite): void {
    $suite->add('build app routes', function (): Closure {
        $routes = require CONFIG . 'routes.php';

        return function () use ($routes): int {
            $collection = new RouteCollection();
            $routes(new RouteBuilder($collection, '/'));

            return count($collection->routes());
        };
    });
    foreach (['static path' => '/privacy', 'path with id' => '/articles/42', 'fallback route' => '/articles/some-action/7'] as $name => $url) {
        $suite->add("parse {$name}", fn(): Closure => function () use ($url): array {
            $params = Router::parseRequest(new ServerRequest(['url' => $url]));

            return [$params['controller'], $params['action'], $params['pass']];
        });
    }
    $suite->add('parse with 200 routes, last one matches', function (): Closure {
        $collection = new RouteCollection();
        $builder = new RouteBuilder($collection, '/');
        $builder->setRouteClass(DashedRoute::class);
        for ($i = 0; $i < 200; $i++) {
            $builder->connect("/section/{id}/page-{$i}", ['controller' => 'Pages', 'action' => "page{$i}"])->setPass(['id']);
        }

        return fn() => $collection->parseRequest(new ServerRequest(['url' => '/section/5/page-199']))['action'];
    });
    $suite->add('url: 10 × from array', fn(): Closure => function (): string {
        for ($i = 0; $i < 10; $i++) {
            $url = Router::url(['controller' => 'Articles', 'action' => 'edit', $i, '?' => ['page' => 2]]);
        }

        return $url;
    });
    $suite->add('url: 10 × named route', fn(): Closure => function (): string {
        for ($i = 0; $i < 10; $i++) {
            $url = Router::url(['_name' => 'articles:view', 'id' => $i]);
        }

        return $url;
    });
};
