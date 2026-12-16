<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Schema;

use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;

/**
 * A GS1 Global Trade Item Number (GTIN-8, -12, -13 or -14) with a verified check digit.
 */
final readonly class Gtin
{
    private function __construct(public string $value) {}

    public static function from(string $raw): self
    {
        $digits = preg_replace('/[\s-]/', '', $raw) ?? '';

        if (preg_match('/^\d+$/D', $digits) !== 1) {
            throw InvalidProductSchema::field('gtin', 'may only contain digits (spaces and hyphens are ignored)');
        }
        if (! in_array(strlen($digits), [8, 12, 13, 14], true)) {
            throw InvalidProductSchema::field('gtin', sprintf('must have 8, 12, 13 or 14 digits, got %d', strlen($digits)));
        }
        if (self::checkDigit(substr($digits, 0, -1)) !== (int) substr($digits, -1)) {
            throw InvalidProductSchema::field('gtin', sprintf('"%s" has an invalid check digit', $digits));
        }

        return new self($digits);
    }

    public static function isValid(string $raw): bool
    {
        try {
            self::from($raw);

            return true;
        } catch (InvalidProductSchema) {
            return false;
        }
    }

    /**
     * The schema.org property that matches the length: gtin8, gtin12, gtin13 or gtin14.
     */
    public function property(): string
    {
        return 'gtin'.strlen($this->value);
    }

    private static function checkDigit(string $body): int
    {
        $sum = 0;
        $weight = 3;
        for ($i = strlen($body) - 1; $i >= 0; $i--) {
            $sum += (int) $body[$i] * $weight;
            $weight = $weight === 3 ? 1 : 3;
        }

        return (10 - $sum % 10) % 10;
    }
}
