<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer\Commands;

use Byrcsc\Cartographer\AtomicFileWriter;
use Byrcsc\Cartographer\DiagramGenerator;
use Byrcsc\Cartographer\GenerationOverrides;
use Illuminate\Console\Command;
use InvalidArgumentException;
use RuntimeException;

final class ErdCommand extends Command
{
    use ResolvesGenerationSettings;

    protected $signature = 'cartographer:erd
        {--models= : Comma-separated seed models to focus on}
        {--depth= : How many relationship hops to follow from the seeds}
        {--columns= : Column detail per entity: all, keys or none}
        {--exclude-relations= : Comma-separated relation types to leave out}
        {--group= : Render only the named configured group}
        {--only= : Comma-separated models to scope the diagram to}
        {--except= : Comma-separated models to leave out of the diagram}
        {--format= : Output format: markdown, mmd, svg or png}
        {--theme= : Visual preset for an svg or png export}
        {--font= : Font stack for an svg or png export: mono, sans or default}
        {--output= : Where the file is written}
        {--stdout : Print to stdout instead of writing a file}
        {--connection= : Which database connection to introspect}';

    protected $description = 'Generate a Mermaid entity relationship diagram from your models and schema';

    public function __construct(
        private readonly DiagramGenerator $generator,
        private readonly AtomicFileWriter $writer,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $stdout = (bool) $this->option('stdout');
            $settings = $this->configuredSettings()->with(new GenerationOverrides(
                connection: $this->stringOption('connection'),
                output: $this->stringOption('output'),
                format: $this->stringOption('format'),
                columnMode: $this->stringOption('columns'),
                excludeRelations: $this->csvOption('exclude-relations'),
                seeds: $this->csvOption('models'),
                depth: $this->depthOption(),
                only: $this->csvOption('only'),
                except: $this->csvOption('except'),
                group: $this->stringOption('group'),
                stdout: $stdout,
                theme: $theme = $this->stringOption('theme'),
                font: $font = $this->stringOption('font'),
            ));

            if (! $stdout && ! $settings->rendersImages() && ($theme !== null || $font !== null)) {
                // A no-op rather than an error, so the same scripted run works
                // whatever format it is pointed at.
                $this->components->info(
                    'Themes and fonts apply to svg and png exports only. Text output stays theme-neutral so '
                    .'GitHub and GitLab can theme it themselves.',
                );
            }
            // Under --stdout the diagram is the stream, so nothing else may
            // enter it.
            $warn = $stdout ? null : function (string $message): void {
                $this->components->warn($message);
            };
            $diagrams = $this->generator->generate($settings, base_path(), $warn);

            if ($stdout) {
                foreach ($diagrams as $diagram) {
                    $this->output->write($diagram->artifact());
                }

                return self::SUCCESS;
            }

            foreach ($diagrams as $diagram) {
                foreach ($diagram->warnings as $warning) {
                    $this->components->warn($warning);
                }

                $this->writer->write($diagram->path, $diagram->artifact());

                if ($diagram->sourcePath !== null) {
                    $this->writer->write($diagram->sourcePath, $diagram->mermaid);
                }

                $this->components->info(sprintf(
                    'Generated %d entities and %d edges%s. Written to [%s].',
                    $diagram->entityCount,
                    $diagram->edgeCount,
                    $diagram->group === null ? '' : " for group [{$diagram->group}]",
                    $diagram->path,
                ));
            }

            return self::SUCCESS;
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function depthOption(): ?int
    {
        $depth = $this->option('depth');

        if ($depth === null) {
            return null;
        }

        if (! is_string($depth) || $depth === '' || ! ctype_digit($depth)) {
            throw new InvalidArgumentException('Depth must be zero or a positive integer.');
        }

        return (int) $depth;
    }
}
