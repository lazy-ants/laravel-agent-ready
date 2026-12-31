<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Console;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LazyAnts\AgentReady\Tests\Support\NotAProduct;
use LazyAnts\AgentReady\Tests\Support\Product;
use LazyAnts\AgentReady\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class CheckCommandTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $app['config']->set('agent-ready.check.models', [Product::class]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('price')->nullable();
            $table->string('gtin')->nullable();
        });
    }

    private function insertProducts(int $valid, int $invalid = 0): void
    {
        $rows = [];
        for ($i = 0; $i < $valid; $i++) {
            $rows[] = ['name' => "Product $i", 'price' => '9.99', 'gtin' => null];
        }
        for ($i = 0; $i < $invalid; $i++) {
            $rows[] = ['name' => "Broken $i", 'price' => 'free', 'gtin' => null];
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('products')->insert($chunk);
        }
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function firstProblem(array $report): string
    {
        $problem = data_get($report, 'problems.0.problem');
        self::assertIsString($problem);

        return $problem;
    }

    /**
     * @return array<string, mixed>
     */
    private function runJson(string $arguments = ''): array
    {
        Artisan::call('agent-ready:check --format=json '.$arguments);
        $decoded = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    #[Test]
    public function it_reports_a_clean_catalog(): void
    {
        $this->insertProducts(3);

        $this->command('agent-ready:check')
            ->expectsOutputToContain('3 product(s) checked, all valid.')
            ->assertSuccessful();
    }

    #[Test]
    public function it_lists_invalid_products_with_their_key_and_reason(): void
    {
        $this->insertProducts(2, 1);

        $this->command('agent-ready:check')
            ->expectsOutputToContain('offers.price')
            ->expectsOutputToContain('1 of 3 product(s) are invalid.')
            ->assertSuccessful();
    }

    #[Test]
    public function invalid_products_only_fail_the_exit_code_when_asked(): void
    {
        $this->insertProducts(1, 1);

        $this->command('agent-ready:check')->assertExitCode(0);
        $this->command('agent-ready:check --fail-on-invalid')->assertExitCode(1);
    }

    #[Test]
    public function a_clean_catalog_passes_even_with_fail_on_invalid(): void
    {
        $this->insertProducts(2);

        $this->command('agent-ready:check --fail-on-invalid')->assertExitCode(0);
    }

    #[Test]
    public function json_output_has_counts_models_and_problems(): void
    {
        $this->insertProducts(2, 2);

        $report = $this->runJson();

        self::assertSame(4, $report['checked']);
        self::assertSame(2, $report['valid']);
        self::assertSame(2, $report['invalid']);
        self::assertFalse($report['truncated']);
        self::assertSame([['model' => Product::class, 'checked' => 4, 'invalid' => 2]], $report['models']);
        self::assertIsArray($report['problems']);
        self::assertCount(2, $report['problems']);
        self::assertStringContainsString('offers.price', $this->firstProblem($report));
    }

    #[Test]
    public function the_limit_caps_the_list_but_not_the_counts(): void
    {
        $this->insertProducts(0, 7);

        $report = $this->runJson('--limit=3');

        self::assertSame(7, $report['invalid']);
        self::assertCount(3, (array) $report['problems']);
        self::assertTrue($report['truncated']);
    }

    #[Test]
    public function a_zero_limit_lists_no_problems(): void
    {
        $this->insertProducts(0, 2);

        $report = $this->runJson('--limit=0');

        self::assertSame([], $report['problems']);
        self::assertSame(2, $report['invalid']);
    }

    #[Test]
    public function it_walks_a_few_thousand_rows_in_chunks(): void
    {
        $this->insertProducts(3000, 25);
        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $report = $this->runJson('--chunk=250 --limit=1000');

        self::assertSame(3025, $report['checked']);
        self::assertSame(25, $report['invalid']);
        // 3025 rows / 250 per chunk = 13 chunk queries (the last chunk is short, so no extra empty query).
        self::assertLessThanOrEqual(14, $queries);
        self::assertGreaterThanOrEqual(13, $queries);
    }

    #[Test]
    public function the_chunk_size_comes_from_config_when_the_option_is_absent(): void
    {
        $this->insertProducts(10);
        config(['agent-ready.check.chunk_size' => 4]);
        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $this->runJson();

        self::assertSame(3, $queries);
    }

    #[Test]
    public function an_empty_table_is_fine(): void
    {
        $report = $this->runJson();

        self::assertSame(0, $report['checked']);
        self::assertSame(0, $report['invalid']);
    }

    #[Test]
    public function it_requires_models_to_be_configured(): void
    {
        config(['agent-ready.check.models' => []]);

        $this->command('agent-ready:check')->expectsOutputToContain('check.models')->assertFailed();
    }

    #[Test]
    public function it_rejects_classes_that_are_not_product_models(): void
    {
        config(['agent-ready.check.models' => [NotAProduct::class]]);
        $this->command('agent-ready:check')->expectsOutputToContain('must be an Eloquent model implementing')->assertFailed();

        config(['agent-ready.check.models' => ['Does\\Not\\Exist']]);
        $this->command('agent-ready:check')->assertFailed();

        config(['agent-ready.check.models' => [42]]);
        $this->command('agent-ready:check')->assertFailed();
    }

    #[Test]
    public function it_rejects_unknown_formats(): void
    {
        $this->command('agent-ready:check --format=xml')->expectsOutputToContain('--format')->assertFailed();
    }

    #[Test]
    public function it_rejects_bad_chunk_sizes(): void
    {
        foreach (['0', '-1', 'abc', '1.5', '10001'] as $chunk) {
            $this->command("agent-ready:check --chunk=$chunk")->assertFailed();
        }
    }

    #[Test]
    public function it_rejects_a_bad_limit(): void
    {
        $this->command('agent-ready:check --limit=-1')->assertFailed();
        $this->command('agent-ready:check --limit=abc')->assertFailed();
    }

    #[Test]
    public function a_table_report_says_when_it_is_truncated(): void
    {
        $this->insertProducts(0, 5);

        $this->command('agent-ready:check --limit=2')
            ->expectsOutputToContain('Showing 2 of 5 problems')
            ->assertSuccessful();
    }

    #[Test]
    public function an_invalid_gtin_is_reported_as_such(): void
    {
        DB::table('products')->insert(['name' => 'X', 'price' => '1', 'gtin' => '4006381333932']);

        $report = $this->runJson();

        self::assertStringContainsString('check digit', $this->firstProblem($report));
    }

    #[Test]
    public function a_product_that_cannot_build_its_schema_does_not_stop_the_check(): void
    {
        DB::table('products')->insert(['name' => 'No price yet', 'price' => null]);
        $this->insertProducts(1, 1);

        $report = $this->runJson();

        self::assertSame(3, $report['checked']);
        self::assertSame(2, $report['invalid']);
        self::assertStringContainsString('TypeError', $this->firstProblem($report));
        self::assertStringContainsString('$price', $this->firstProblem($report));
        $this->command('agent-ready:check --fail-on-invalid')->assertExitCode(1);
    }
}
