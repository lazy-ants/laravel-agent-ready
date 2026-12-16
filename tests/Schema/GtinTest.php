<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Schema;

use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;
use LazyAnts\AgentReady\Schema\Gtin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class GtinTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function valid(): iterable
    {
        yield 'gtin-8' => ['96385074', 'gtin8'];
        yield 'gtin-12 (UPC-A)' => ['036000291452', 'gtin12'];
        yield 'gtin-13 (EAN-13)' => ['4006381333931', 'gtin13'];
        yield 'gtin-13 book' => ['9780306406157', 'gtin13'];
        yield 'gtin-14' => ['10012345678902', 'gtin14'];
        yield 'with hyphens' => ['4006381-333931', 'gtin13'];
        yield 'surrounding whitespace is ignored' => ["4006381333931\n", 'gtin13'];
        yield 'with spaces' => ['4006 3813 33931', 'gtin13'];
        yield 'check digit zero' => ['1300000000000', 'gtin13'];
    }

    #[Test]
    #[DataProvider('valid')]
    public function it_accepts_valid_numbers_and_picks_the_property(string $raw, string $property): void
    {
        $gtin = Gtin::from($raw);

        self::assertSame($property, $gtin->property());
        self::assertSame((string) preg_replace('/[\s-]/', '', $raw), $gtin->value);
        self::assertTrue(Gtin::isValid($raw));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalid(): iterable
    {
        yield 'wrong check digit' => ['4006381333932'];
        yield 'transposed digits' => ['4006381333391'];
        yield 'letters' => ['40063813339A1'];
        yield 'too short' => ['1234567'];
        yield 'nine digits' => ['123456789'];
        yield 'fifteen digits' => ['123456789012345'];
        yield 'empty' => [''];
        yield 'only separators' => [' - '];
        yield 'plus sign' => ['+4006381333931'];
        yield 'unicode digits' => ['４００６３８１３３３９３１'];
    }

    #[Test]
    #[DataProvider('invalid')]
    public function it_rejects_invalid_numbers(string $raw): void
    {
        $this->expectException(InvalidProductSchema::class);

        Gtin::from($raw);
    }

    #[Test]
    public function is_valid_does_not_throw(): void
    {
        self::assertFalse(Gtin::isValid('nope'));
        self::assertFalse(Gtin::isValid('4006381333932'));
    }

    #[Test]
    public function the_error_names_the_field(): void
    {
        try {
            Gtin::from('1234');
            self::fail('expected an exception');
        } catch (InvalidProductSchema $e) {
            self::assertStringContainsString('"gtin"', $e->getMessage());
        }
    }
}
