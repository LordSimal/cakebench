<?php
declare(strict_types=1);

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

return function (RouteBuilder $routes): void {
    $routes->setRouteClass(DashedRoute::class);

    $routes->scope('/', function (RouteBuilder $builder): void {
        $builder->setExtensions(['json']);
        $builder->connect('/', ['controller' => 'Articles', 'action' => 'index'], ['_name' => 'home']);
        $builder->connect('/hello', ['controller' => 'Pages', 'action' => 'hello']);
        $builder->connect('/articles/{id}', ['controller' => 'Articles', 'action' => 'view'], ['_name' => 'articles:view'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\d+']);
        foreach (['about', 'contact', 'imprint', 'privacy', 'terms', 'faq', 'team', 'jobs'] as $page) {
            $builder->connect('/' . $page, ['controller' => 'Pages', 'action' => 'display', $page]);
        }
        $builder->resources('Comments');
        $builder->resources('Tags');
        // What fallbacks() connects. 6.x warns about fallbacks() in production, which
        // would add a log write to every 6.x request.
        $builder->connect('/{controller}', ['action' => 'index']);
        $builder->connect('/{controller}/{action}/*', []);
    });
};
