<?php
declare(strict_types=1);

use Cake\Error\Debugger;
use Cake\Error\ErrorLogger;
use Cake\Error\Renderer\WebExceptionRenderer;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\ServerRequest;
use CakeBench\Suite;

return function (Suite $suite): void {
    $suite->add('Debugger::exportVar() nested array', fn(): Closure => fn() => Debugger::exportVar(['a' => 1, 'b' => [true, null, 1.5], 'c' => new ArrayObject([1, 2])]));
    $suite->add('Debugger::formatTrace()', fn(): Closure => fn() => strlen(Debugger::formatTrace(new RuntimeException('x'), ['format' => 'text'])) > 0);
    $suite->add('ErrorLogger: log exception', fn(): Closure => function (): bool {
        static $logger;
        $logger ??= new ErrorLogger(['trace' => true]);
        $logger->logException(new RuntimeException('Something failed'), new ServerRequest(['url' => '/x']));

        return true;
    });
    $suite->add('render 404 page for exception', fn(): Closure => fn() => (new WebExceptionRenderer(
        new NotFoundException('Nope'),
        new ServerRequest(['url' => '/nope', 'params' => ['plugin' => null, 'controller' => 'Articles', 'action' => 'index', 'pass' => []]]),
    ))->render()->getStatusCode());
};
