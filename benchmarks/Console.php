<?php
declare(strict_types=1);

use App\Application;
use Cake\Console\CommandRunner;
use Cake\Console\ConsoleInput;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Console\TestSuite\StubConsoleOutput;
use CakeBench\Suite;

return function (Suite $suite): void {
    $io = function (): array {
        $out = new StubConsoleOutput();

        return [$out, new ConsoleIo($out, new StubConsoleOutput(), new ConsoleInput('/dev/null'))];
    };
    $parser = fn(): ConsoleOptionParser => (new ConsoleOptionParser('bench'))
        ->setDescription('Benchmark command')
        ->addArgument('name', ['help' => 'The name', 'required' => true])
        ->addArgument('type', ['help' => 'The type', 'choices' => ['a', 'b']])
        ->addOption('force', ['short' => 'f', 'help' => 'Force it', 'boolean' => true])
        ->addOption('connection', ['short' => 'c', 'help' => 'Connection', 'default' => 'default']);

    $suite->add('option parser: build + parse argv', function () use ($io, $parser): Closure {
        [, $console] = $io();

        return fn() => $parser()->parse(['World', 'a', '--force', '-c', 'test'], $console);
    }, compare: false);
    $suite->add('option parser: help text', fn(): Closure => fn() => $parser()->help(), compare: false);
    $suite->add('styled output, 50 lines', function () use ($io): Closure {
        return function () use ($io): int {
            [$out, $console] = $io();
            for ($i = 0; $i < 50; $i++) {
                $console->out("<info>Line</info> {$i} <error>styled</error>");
            }

            return count($out->messages());
        };
    });
    $suite->add('table helper, 20 rows', function () use ($io): Closure {
        $rows = [['ID', 'Name'], ...array_map(fn(int $i): array => [(string)$i, "Name {$i}"], range(1, 20))];

        return function () use ($io, $rows): array {
            [$out, $console] = $io();
            $console->helper('Table')->output($rows);

            return $out->messages();
        };
    });
    $suite->add('CommandRunner: run app command', function () use ($io): Closure {
        return function () use ($io): array {
            [$out, $console] = $io();
            $application = new class (CONFIG) extends Application {
                public function bootstrap(): void
                {
                }
            };
            (new CommandRunner($application, 'cake'))->run(['cake', 'hello', 'World'], $console);

            return $out->messages();
        };
    });
};
