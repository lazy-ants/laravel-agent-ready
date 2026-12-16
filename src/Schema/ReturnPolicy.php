<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Schema;

use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;

final readonly class ReturnPolicy
{
    /**
     * @param  string  $country  ISO 3166-1 alpha-2 code the policy applies to, upper case.
     * @param  int|null  $days  Return window; required when returns are permitted for a limited time.
     * @param  bool  $freeReturns  True when the customer pays no return shipping.
     * @param  bool  $returnsAllowed  False publishes "returns not permitted".
     */
    public function __construct(
        public string $country,
        public ?int $days = 30,
        public bool $freeReturns = false,
        public bool $returnsAllowed = true,
    ) {
        if (preg_match('/^[A-Z]{2}$/D', $country) !== 1) {
            throw InvalidProductSchema::field('returnPolicy.country', sprintf('"%s" is not an upper-case ISO 3166-1 alpha-2 code', $country));
        }
        if ($returnsAllowed && ($days === null || $days < 1 || $days > 3650)) {
            throw InvalidProductSchema::field('returnPolicy.days', 'must be between 1 and 3650 when returns are allowed');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => $this->country,
        ];

        if (! $this->returnsAllowed) {
            $data['returnPolicyCategory'] = 'https://schema.org/MerchantReturnNotPermitted';

            return $data;
        }

        $data['returnPolicyCategory'] = 'https://schema.org/MerchantReturnFiniteReturnWindow';
        $data['merchantReturnDays'] = $this->days;
        $data['returnFees'] = $this->freeReturns
            ? 'https://schema.org/FreeReturn'
            : 'https://schema.org/ReturnShippingFees';

        return $data;
    }
}
