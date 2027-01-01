<?php
declare(strict_types=1);

namespace App\Command;

use Cake\Command\Command;
use Cake\Console\ConsoleOptionParser;

class HelloCommand extends Command
{
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->addArgument('name', ['help' => 'Who to greet', 'required' => true])
            ->addOption('yell', ['help' => 'Shout it', 'boolean' => true]);
    }

    public function execute(): ?int
    {
        $message = 'Hello ' . $this->args->getArgument('name');
        $this->io->out($this->args->getOption('yell') ? strtoupper($message) : $message);

        return static::CODE_SUCCESS;
    }
}
