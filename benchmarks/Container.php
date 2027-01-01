<?php
declare(strict_types=1);

use App\Fixture\Logger;
use App\Fixture\Mailer;
use App\Fixture\Service;
use CakeBench\Suite;
use Cake\Core\ContainerFactory;
use League\Container\ReflectionContainer;

// Uses the default container of each major: league/container in 5.x, Cake\Container in 6.x.
return function (Suite $suite): void {
    $define = function () {
        $container = ContainerFactory::create();
        $container->addShared(Logger::class);
        $container->add(Mailer::class)->addArgument(Logger::class);
        $container->add(Service::class)->addArguments([Mailer::class, Logger::class]);

        return $container;
    };
    $suite->add('create + register 3 services', fn(): Closure => fn() => $define()->has(Service::class));
    $suite->add('get() shared service', function () use ($define): Closure {
        $container = $define();

        return fn() => $container->get(Logger::class);
    });
    $suite->add('get() service with 2 dependencies', function () use ($define): Closure {
        $container = $define();

        return fn() => $container->get(Service::class);
    });
    $suite->add('get() service, 100 other definitions', function () use ($define): Closure {
        $container = ContainerFactory::create();
        for ($i = 0; $i < 100; $i++) {
            $container->add("service.{$i}", Logger::class);
        }
        $container->addShared(Logger::class);
        $container->add(Mailer::class)->addArgument(Logger::class);

        return fn() => $container->get(Mailer::class);
    });
    // 6.x auto-wires and caches the instances out of the box. 5.x needs a delegate, which
    // does not cache by default, so both variants are configured explicitly.
    foreach (['new instance' => false, 'cached instance' => true] as $name => $cache) {
        $suite->add("get() auto-wired class, {$name}", function () use ($cache): Closure {
            $container = ContainerFactory::create();
            if (CAKE_MAJOR < 6) {
                $container->delegate(new ReflectionContainer($cache));
            } else {
                // Without disabling first, the caching delegate from the constructor stays in front.
                $container->disableAutoWiring()->enableAutoWiring($cache);
            }
            if (($container->get(Service::class) === $container->get(Service::class)) !== $cache) {
                throw new LogicException('Instance caching does not behave as expected');
            }

            return fn() => $container->get(Service::class);
        });
    }
};
