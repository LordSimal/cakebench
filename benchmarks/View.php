<?php
declare(strict_types=1);

use Cake\Datasource\Paging\NumericPaginator;
use Cake\Http\ServerRequest;
use Cake\ORM\TableRegistry;
use Cake\Routing\Router;
use Cake\View\JsonView;
use Cake\View\StringTemplate;
use Cake\View\View;
use CakeBench\Suite;

return function (Suite $suite): void {
    $request = function (): ServerRequest {
        $request = new ServerRequest([
            'url' => '/articles',
            'params' => ['plugin' => null, 'controller' => 'Articles', 'action' => 'index', 'pass' => []],
        ]);
        Router::setRequest($request);

        return $request;
    };

    $suite->add('render list template: layout, 20 elements, helpers', function () use ($request): Closure {
        $serverRequest = $request();
        $table = TableRegistry::getTableLocator()->get('Articles');
        $articles = (new NumericPaginator())->paginate($table->find()->contain(['Users', 'Tags']), [], ['limit' => 20]);

        return fn() => (new View($serverRequest))->setTemplatePath('Articles')->set('articles', $articles)->render('index');
    });
    $suite->add('render element × 20', function () use ($request): Closure {
        $view = new View($request());
        $article = TableRegistry::getTableLocator()->get('Articles')->get(1, contain: ['Users', 'Tags']);

        return function () use ($view, $article): string {
            for ($i = 0; $i < 20; $i++) {
                $html = $view->element('article_row', ['article' => $article]);
            }

            return $html;
        };
    });
    $suite->add('JsonView: serialize 20 entities', function () use ($request): Closure {
        $serverRequest = $request();
        $articles = TableRegistry::getTableLocator()->get('Articles')->find()->contain(['Users'])->limit(20)->all()->toList();

        return fn() => json_decode((new JsonView($serverRequest))->setConfig('serialize', ['articles'])->set('articles', $articles)->render(), true);
    });
    $suite->add('HtmlHelper: link, css, image, tag', function () use ($request): Closure {
        $html = (new View($request()))->loadHelper('Html');

        return fn(): array => [
            $html->link('Title', ['controller' => 'Articles', 'action' => 'view', 1], ['class' => 'btn']),
            $html->css('style', ['block' => false]),
            $html->image('logo.png', ['alt' => 'Logo']),
            $html->tag('span', 'text', ['class' => ['a', 'b']]),
        ];
    });
    $suite->add('FormHelper: entity form, 6 controls', function () use ($request): Closure {
        $serverRequest = $request();
        $article = TableRegistry::getTableLocator()->get('Articles')->newEntity(['title' => 'x']);

        // The default markup changed in 6.x, so the output is expected to differ.
        return function () use ($serverRequest, $article): string {
            $form = (new View($serverRequest))->loadHelper('Form');

            return $form->create($article)
                . $form->control('user_id', ['options' => [1 => 'a', 2 => 'b']])
                . $form->control('title') . $form->control('slug') . $form->control('body')
                . $form->control('published') . $form->control('created')
                . $form->button('Save') . $form->end();
        };
    }, compare: false);
    $suite->add('FormHelper: select with 200 options', function () use ($request): Closure {
        $form = (new View($request()))->loadHelper('Form');
        $options = array_combine(range(1, 200), array_map(fn(int $i): string => "Option {$i}", range(1, 200)));

        return fn() => $form->select('country', $options, ['value' => 100]);
    });
    $suite->add('PaginatorHelper: sort, numbers, next, counter', function () use ($request): Closure {
        $view = new View($request());
        $table = TableRegistry::getTableLocator()->get('Articles');
        $paginator = $view->loadHelper('Paginator');
        $paginator->setPaginated((new NumericPaginator())->paginate($table->find(), ['page' => 4], ['limit' => 20]));

        return fn(): array => [$paginator->sort('title'), $paginator->numbers(), $paginator->prev(), $paginator->next(), $paginator->counter()];
    });
    $suite->add('Cell: create + render', function () use ($request): Closure {
        $view = new View($request());

        return fn() => (string)$view->cell('Recent');
    });
    $suite->add('StringTemplate: format + attributes × 20', fn(): Closure => function (): string {
        static $template;
        $template ??= new StringTemplate(['tag' => '<{{tag}}{{attrs}}>{{content}}</{{tag}}>']);
        for ($i = 0; $i < 20; $i++) {
            $html = $template->format('tag', ['tag' => 'p', 'content' => 'x', 'attrs' => $template->formatAttributes(['class' => 'a', 'id' => 'b', 'disabled' => true])]);
        }

        return $html;
    });
};
