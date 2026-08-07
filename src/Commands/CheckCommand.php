<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer\Commands;

use Byrcsc\Cartographer\DiagramGenerator;
use Byrcsc\Cartographer\GenerationOverrides;
use Byrcsc\Cartographer\UnifiedDiff;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use RuntimeException;

/**
 * The committed diagram as a contract. Regenerates what the config declares and
 * fails when the file on disk no longer matches, without writing anything, so
 * it is safe on a read-only continuous integration checkout.
 */
final class CheckCommand extends Command
{
    use ResolvesGenerationSettings;

    protected $signature = 'cartographer:check
        {--group= : Check only the named configured group}
        {--connection= : Which database connection to introspect}';

    protected $description = 'Fail when a committed diagram no longer matches your models and schema';

    public function __construct(
        private readonly DiagramGenerator $generator,
        private readonly Filesystem $files,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $settings = $this->configuredSettings()->with(new GenerationOverrides(
                connection: $this->stringOption('connection'),
                group: $this->stringOption('group'),
            ));
            $diagrams = $this->generator->generate($settings, base_path(), function (string $message): void {
                $this->components->warn($message);
            });
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $stale = 0;

        // Every declared output is reported, so one run tells you everything
        // that needs regenerating rather than only the first thing.
        foreach ($diagrams as $diagram) {
            if (! $this->files->isFile($diagram->path)) {
                $this->components->error(sprintf('Missing: [%s].', $diagram->path));
                $stale++;

                continue;
            }

            $committed = $this->files->get($diagram->path);

            if ($committed === $diagram->contents) {
                continue;
            }

            $this->components->error(sprintf('Stale: [%s].', $diagram->path));
            $this->line((new UnifiedDiff)->render($committed, $diagram->contents));
            $this->newLine();
            $stale++;
        }

        if ($stale === 0) {
            $this->components->info(sprintf('%d diagram(s) up to date.', count($diagrams)));

            return self::SUCCESS;
        }

        // Errors, not info: on a failing run the fix instruction belongs on the
        // same stream as the failures it explains.
        $this->components->error(sprintf(
            '%d of %d diagram(s) out of date. Regenerate with: php artisan cartographer:erd',
            $stale,
            count($diagrams),
        ));

        return self::FAILURE;
    }
}
