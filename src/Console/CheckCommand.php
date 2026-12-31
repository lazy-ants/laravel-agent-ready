<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Model;
use JsonException;
use LazyAnts\AgentReady\Contracts\ProvidesProductSchema;
use LazyAnts\AgentReady\Exceptions\InvalidConfiguration;
use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;
use Throwable;

final class CheckCommand extends Command
{
    protected $signature = 'agent-ready:check
        {--format=table : Output format: table or json}
        {--limit=50 : Most problems to list; counts always cover every row}
        {--chunk= : Rows per query, defaults to agent-ready.check.chunk_size}
        {--fail-on-invalid : Exit with status 1 when any product is invalid}';

    protected $description = 'Validate the structured data of every configured product model';

    public function handle(Repository $config): int
    {
        $format = $this->option('format');
        if ($format !== 'table' && $format !== 'json') {
            $this->components->error('--format must be "table" or "json".');

            return self::FAILURE;
        }

        try {
            $models = $this->models($config);
            $chunk = $this->chunkSize($config);
            $limit = $this->limit();
        } catch (InvalidConfiguration $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $checked = 0;
        $invalid = 0;
        $problems = [];
        $perModel = [];

        foreach ($models as $class) {
            $modelChecked = 0;
            $modelInvalid = 0;

            $class::query()->chunkById($chunk, function ($rows) use (&$checked, &$invalid, &$modelChecked, &$modelInvalid, &$problems, $limit, $class): void {
                foreach ($rows as $row) {
                    $checked++;
                    $modelChecked++;
                    try {
                        $row->productSchema()->toJson();
                    } catch (Throwable $e) {
                        // A missing name or price is usually a TypeError in the model's own code; the other rows still count.
                        $invalid++;
                        $modelInvalid++;
                        if (count($problems) < $limit) {
                            $problems[] = ['model' => $class, 'id' => is_scalar($row->getKey()) ? (string) $row->getKey() : '', 'problem' => $e instanceof InvalidProductSchema ? $e->getMessage() : sprintf('%s: %s', $e::class, $e->getMessage())];
                        }
                    }
                }
            });

            $perModel[] = ['model' => $class, 'checked' => $modelChecked, 'invalid' => $modelInvalid];
        }

        if ($format === 'json') {
            $this->renderJson($checked, $invalid, $problems, $perModel);
        } else {
            $this->renderTable($checked, $invalid, $problems, $perModel);
        }

        return $invalid > 0 && $this->option('fail-on-invalid') === true ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return list<class-string<Model&ProvidesProductSchema>>
     */
    private function models(Repository $config): array
    {
        $configured = $config->get('agent-ready.check.models', []);
        if (! is_array($configured) || $configured === []) {
            throw InvalidConfiguration::because('check.models', 'list at least one model class to check');
        }

        $models = [];
        foreach ($configured as $class) {
            if (! is_string($class) || ! class_exists($class) || ! is_subclass_of($class, Model::class) || ! is_subclass_of($class, ProvidesProductSchema::class)) {
                throw InvalidConfiguration::because('check.models', sprintf('%s must be an Eloquent model implementing %s', is_string($class) ? $class : get_debug_type($class), ProvidesProductSchema::class));
            }
            $models[] = $class;
        }

        return $models;
    }

    private function chunkSize(Repository $config): int
    {
        $option = $this->option('chunk');
        $value = is_string($option) && $option !== '' ? $option : $config->get('agent-ready.check.chunk_size', 500);
        if (! is_numeric($value) || (int) $value < 1 || (int) $value > 10000 || (string) (int) $value !== (string) $value) {
            throw InvalidConfiguration::because('check.chunk_size', 'must be a whole number between 1 and 10000');
        }

        return (int) $value;
    }

    private function limit(): int
    {
        $limit = $this->option('limit');
        if (! is_string($limit) || preg_match('/^\d+$/D', $limit) !== 1) {
            throw InvalidConfiguration::because('--limit', 'must be a whole number, 0 or greater');
        }

        return (int) $limit;
    }

    /**
     * @param  list<array{model: string, id: string, problem: string}>  $problems
     * @param  list<array{model: string, checked: int, invalid: int}>  $perModel
     */
    private function renderTable(int $checked, int $invalid, array $problems, array $perModel): void
    {
        $this->table(
            ['Model', 'Checked', 'Invalid'],
            array_map(static fn (array $row): array => [$row['model'], $row['checked'], $row['invalid']], $perModel),
        );

        if ($problems !== []) {
            $this->newLine();
            $this->table(['Model', 'Key', 'Problem'], array_map(static fn (array $p): array => [$p['model'], $p['id'], $p['problem']], $problems));
        }
        if ($invalid > count($problems)) {
            $this->line(sprintf('Showing %d of %d problems; raise --limit to see more.', count($problems), $invalid));
        }

        if ($invalid === 0) {
            $this->components->info(sprintf('%d product(s) checked, all valid.', $checked));
        } else {
            $this->components->warn(sprintf('%d of %d product(s) are invalid.', $invalid, $checked));
        }
    }

    /**
     * @param  list<array{model: string, id: string, problem: string}>  $problems
     * @param  list<array{model: string, checked: int, invalid: int}>  $perModel
     */
    private function renderJson(int $checked, int $invalid, array $problems, array $perModel): void
    {
        try {
            $this->output->writeln(json_encode([
                'checked' => $checked,
                'valid' => $checked - $invalid,
                'invalid' => $invalid,
                'truncated' => $invalid > count($problems),
                'models' => $perModel,
                'problems' => $problems,
            ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        } catch (JsonException $e) {
            $this->components->error($e->getMessage());
        }
    }
}
