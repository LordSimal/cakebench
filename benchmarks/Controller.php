<?php
declare(strict_types=1);

use App\Application;
use App\Controller\ArticlesController;
use Cake\Controller\ControllerFactory;
use Cake\Core\ContainerFactory;
use Cake\Http\ServerRequest;
use CakeBench\Suite;

return function (Suite $suite): void {
    $request = fn(string $controller, string $action, array $pass = []): ServerRequest => new ServerRequest([
        'url' => '/' . strtolower($controller) . '/' . $action,
        'params' => ['plugin' => null, 'controller' => $controller, 'action' => $action, 'pass' => $pass, '_ext' => null],
    ]);

    $suite->add('construct controller + Flash component', function () use ($request): Closure {
        $serverRequest = $request('Articles', 'index');

        return fn() => new ArticlesController($serverRequest);
    });
    $suite->add('ControllerFactory: create + invoke action', function () use ($request): Closure {
        $serverRequest = $request('Pages', 'hello');

        return function () use ($serverRequest): string {
            // One container per request: create() registers the controller in it, and
            // league/container would collect one definition per iteration otherwise.
            $factory = new ControllerFactory(ContainerFactory::create());

            return (string)$factory->invoke($factory->create($serverRequest))->getBody();
        };
    });
    $suite->add('invoke action incl. paginate + JSON view', function (): Closure {
        $serverRequest = new ServerRequest([
            'url' => '/articles.json',
            'params' => ['plugin' => null, 'controller' => 'Articles', 'action' => 'index', 'pass' => [], '_ext' => 'json'],
        ]);

        return function () use ($serverRequest): array {
            $factory = new ControllerFactory(ContainerFactory::create());

            return json_decode((string)$factory->invoke($factory->create($serverRequest))->getBody(), true);
        };
    });
    $suite->add('redirect()', function () use ($request): Closure {
        $controller = new ArticlesController($request('Articles', 'add'));

        return fn() => $controller->redirect('/articles')?->getHeaderLine('Location');
    });
};
