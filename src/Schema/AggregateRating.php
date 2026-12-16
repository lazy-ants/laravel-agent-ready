<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Schema;

use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;

final readonly class AggregateRating
{
    public function __construct(
        public float $ratingValue,
        public int $reviewCount,
        public int $bestRating = 5,
        public int $worstRating = 1,
    ) {
        if ($worstRating >= $bestRating) {
            throw InvalidProductSchema::field('aggregateRating', 'worstRating must be lower than bestRating');
        }
        if (! is_finite($ratingValue) || $ratingValue < $worstRating || $ratingValue > $bestRating) {
            throw InvalidProductSchema::field('aggregateRating.ratingValue', sprintf('must be between %d and %d', $worstRating, $bestRating));
        }
        if ($reviewCount < 1) {
            throw InvalidProductSchema::field('aggregateRating.reviewCount', 'must be at least 1; omit the rating when there are no reviews');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            '@type' => 'AggregateRating',
            'ratingValue' => round($this->ratingValue, 2),
            'reviewCount' => $this->reviewCount,
            'bestRating' => $this->bestRating,
            'worstRating' => $this->worstRating,
        ];
    }
}
