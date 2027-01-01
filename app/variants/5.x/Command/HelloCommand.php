<?php
declare(strict_types=1);

namespace App\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;

class HelloCommand extends Command
{
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->addArgument('name', ['help' => 'Who to greet', 'required' => true])
            ->addOption('yell', ['help' => 'Shout it', 'boolean' => true]);
    }

    public function execute(Arguments $args, ConsoleIo $io): ?int
    {
        $message = 'Hello ' . $args->getArgument('name');
        $io->out($args->getOption('yell') ? strtoupper($message) : $message);

        return static::CODE_SUCCESS;
    }
}
