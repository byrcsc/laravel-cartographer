<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer\Commands;

use Illuminate\Console\Command;

final class ErdCommand extends Command
{
    protected $signature = 'cartographer:erd
        {--models= : Comma separated seed models to focus on}
        {--depth= : How many relationship hops to follow from the seeds}
        {--columns=all : Column detail per entity: all, keys or none}
        {--exclude-relations= : Comma separated relation types to leave out}
        {--format=markdown : Output format: markdown or mmd}
        {--output= : Where the file is written}
        {--stdout : Print to stdout instead of writing a file}
        {--connection= : Which database connection to introspect}';

    protected $description = 'Generate a Mermaid entity relationship diagram from your models and schema';

    public function handle(): int
    {
        $this->components->info('Cartographer is not wired up yet. Nothing was written.');

        return self::SUCCESS;
    }
}
