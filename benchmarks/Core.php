<?php
declare(strict_types=1);

use App\Fixture\Configured;
use CakeBench\Suite;
use Cake\Controller\Component\FlashComponent;
use Cake\Core\App;
use Cake\Core\Configure;
use Cake\Core\InstanceConfigTrait;
use Cake\Datasource\ConnectionManager;
use function Cake\Core\env;
use function Cake\Core\h;
use function Cake\Core\namespaceSplit;
use function Cake\Core\pluginSplit;

return function (Suite $suite): void {
    $suite->add('Configure: 10 × read() nested key', fn(): Closure => function (): string {
        for ($i = 0; $i < 10; $i++) {
            $value = Configure::read('App.paths.templates');
        }

        return $value[0];
    });
    $suite->add('Configure: write + check + delete', fn(): Closure => function (): bool {
        Configure::write('Bench.some.key', 'value');
        $result = Configure::check('Bench.some.key');
        Configure::delete('Bench');

        return $result;
    });
    $suite->add('InstanceConfigTrait: construct, set, 5 × get', fn(): Closure => function (): mixed {
        $object = new Configured();
        $object->setConfig(['a' => ['b' => ['x' => 2]], 'e' => 5]);
        for ($i = 0; $i < 5; $i++) {
            $value = $object->getConfig('a.b.x');
        }

        return [$value, $object->getConfig('d')];
    });
    $suite->add('App::className() + shortName()', fn(): Closure => fn(): array => [
        App::className('Articles', 'Model/Table', 'Table'),
        App::className('Flash', 'Controller/Component', 'Component'),
        App::shortName(FlashComponent::class, 'Controller/Component', 'Component'),
    ]);
    $suite->add('h() on 20 strings + nested array', fn(): Closure => function (): array {
        for ($i = 0; $i < 20; $i++) {
            $result = h('<a href="#">Link & "text"</a>');
        }

        return [$result, h(['<a>', ['<b>', 'c']])];
    });
    $suite->add('pluginSplit, namespaceSplit, env', fn(): Closure => fn(): array => [
        pluginSplit('DebugKit.Toolbar'),
        namespaceSplit('Cake\Core\App'),
        env('NOT_SET', 'default'),
    ]);
    $suite->add('StaticConfigTrait::parseDsn()', fn(): Closure => fn() => array_diff_key(
        ConnectionManager::parseDsn('mysql://user:secret@localhost:3306/database?encoding=utf8mb4&timezone=UTC'),
        ['className' => 1, 'driver' => 1],
    ));
};
