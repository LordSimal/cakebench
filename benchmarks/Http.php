<?php
declare(strict_types=1);

use App\Fixture\Handler;
use CakeBench\Suite;
use Cake\Http\Client;
use Cake\Http\Client\Response as ClientResponse;
use Cake\Http\Cookie\Cookie;
use Cake\Http\MiddlewareQueue;
use Cake\Http\Middleware\BodyParserMiddleware;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\Http\Middleware\SecurityHeadersMiddleware;
use Cake\Http\Response;
use Cake\Http\Runner;
use Cake\Http\ServerRequest;
use Cake\Http\ServerRequestFactory;
use Cake\Http\Uri;

return function (Suite $suite): void {
    $server = [
        'REQUEST_URI' => '/articles/view/5?page=2&sort=title',
        'QUERY_STRING' => 'page=2&sort=title',
        'REQUEST_METHOD' => 'GET',
        'HTTP_HOST' => 'example.com',
        'HTTP_ACCEPT' => 'text/html,application/xhtml+xml;q=0.9,*/*;q=0.8',
        'HTTP_ACCEPT_LANGUAGE' => 'de-AT,de;q=0.9,en;q=0.8',
        'HTTP_USER_AGENT' => 'Mozilla/5.0',
        'REMOTE_ADDR' => '127.0.0.1',
    ];

    $suite->add('ServerRequestFactory::fromGlobals() GET', fn(): Closure => fn() => ServerRequestFactory::fromGlobals($server, ['page' => '2'], [], ['a' => 'b'], [])->getQuery('page'));
    $suite->add('ServerRequestFactory::fromGlobals() POST + upload', function () use ($server): Closure {
        $file = ['name' => 'a.txt', 'type' => 'text/plain', 'tmp_name' => __FILE__, 'error' => 0, 'size' => 10];

        return fn() => count(ServerRequestFactory::fromGlobals(['REQUEST_METHOD' => 'POST'] + $server, [], ['title' => 'x', 'tags' => ['1', '2']], [], ['file' => $file])->getData());
    });
    $suite->add('ServerRequest: common accessors', function () use ($server): Closure {
        $request = ServerRequestFactory::fromGlobals($server, ['page' => '2'], ['title' => 'x'], ['a' => 'b'], []);

        return fn(): array => [
            $request->is('get'), $request->is('ajax'), $request->is('json'), $request->getQuery('page'), $request->getData('title'),
            $request->getCookie('a'), $request->getHeaderLine('Accept-Language'), $request->clientIp(), $request->getParam('action'), $request->getPath(),
        ];
    });
    $suite->add('ServerRequest: withParam/withData/withAttribute', function (): Closure {
        $request = new ServerRequest(['url' => '/']);

        return fn() => $request->withParam('action', 'view')->withData('a.b', 1)->withAttribute('identity', 'me')->getData('a.b');
    });
    $suite->add('Response: status, type, headers, body, cookie', fn(): Closure => fn(): string => (string)(new Response())
        ->withStatus(201)
        ->withType('json')
        ->withHeader('X-Test', 'value')
        ->withStringBody('{"a":1}')
        ->withCookie(new Cookie('name', 'value'))
        ->withDisabledCache()
        ->getBody());
    $suite->add('parse URI + modify', fn(): Closure => function (): string {
        $uri = CAKE_MAJOR < 6
            ? new Laminas\Diactoros\Uri('https://example.com:8080/a/b?c=d#e')
            : new Uri('https://example.com:8080/a/b?c=d#e');

        return (string)$uri->withPath('/x')->withQuery('y=z');
    });
    $suite->add('middleware runner: 3 core middleware', function (): Closure {
        $runner = new Runner();
        $request = new ServerRequest(['url' => '/']);

        return function () use ($runner, $request): int {
            $queue = new MiddlewareQueue([
                (new SecurityHeadersMiddleware())->noSniff()->setXFrameOptions(),
                new BodyParserMiddleware(),
                new CsrfProtectionMiddleware(['httponly' => true]),
            ]);

            return $runner->run($queue, $request, new Handler())->getStatusCode();
        };
    });
    $suite->add('BodyParserMiddleware: JSON body', function (): Closure {
        $middleware = new BodyParserMiddleware();
        $request = new ServerRequest([
            'environment' => ['REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'application/json'],
            'input' => json_encode(array_fill(0, 20, ['id' => 1, 'title' => 'x'])),
        ]);

        return fn() => $middleware->process($request, new Handler())->getStatusCode();
    });
    $suite->add('Client: mocked GET, decode JSON', function (): Closure {
        $client = new Client(['host' => 'example.com', 'scheme' => 'https']);
        Client::addMockResponse('GET', 'https://example.com/api?page=1', new ClientResponse(['HTTP/1.1 200 OK', 'Content-Type: application/json'], '{"a":[1,2,3]}'));

        return fn() => $client->get('/api', ['page' => 1], ['headers' => ['X-Key' => 'abc']])->getJson();
    });
};
