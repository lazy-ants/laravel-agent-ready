<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Schema;

use DateTimeImmutable;
use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;
use LazyAnts\AgentReady\Schema\AggregateRating;
use LazyAnts\AgentReady\Schema\Availability;
use LazyAnts\AgentReady\Schema\ItemCondition;
use LazyAnts\AgentReady\Schema\Offer;
use LazyAnts\AgentReady\Schema\ReturnPolicy;
use LazyAnts\AgentReady\Schema\ShippingDetails;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OfferTest extends TestCase
{
    #[Test]
    public function a_minimal_offer_has_price_currency_and_availability_url(): void
    {
        self::assertSame([
            '@type' => 'Offer',
            'price' => '19.99',
            'priceCurrency' => 'EUR',
            'availability' => 'https://schema.org/InStock',
        ], (new Offer('19.99', 'EUR'))->toArray());
    }

    /**
     * @return iterable<string, array{string|int|float, string}>
     */
    public static function prices(): iterable
    {
        yield 'string' => ['19.99', '19.99'];
        yield 'integer' => [20, '20'];
        yield 'zero' => [0, '0'];
        yield 'float rounded to cents' => [19.999, '20.00'];
        yield 'float keeps trailing zero' => [5.5, '5.50'];
        yield 'float avoids exponent' => [0.00001, '0.00'];
        yield 'four decimals' => ['0.1234', '0.1234'];
        yield 'large' => ['999999999999', '999999999999'];
    }

    #[Test]
    #[DataProvider('prices')]
    public function it_normalizes_prices_to_plain_decimal_strings(string|int|float $input, string $expected): void
    {
        self::assertSame($expected, (new Offer($input, 'USD'))->price);
    }

    /**
     * @return iterable<string, array{string|int|float}>
     */
    public static function badPrices(): iterable
    {
        yield 'negative' => ['-1'];
        yield 'negative int' => [-1];
        yield 'negative float' => [-0.5];
        yield 'comma decimal' => ['19,99'];
        yield 'thousands separator' => ['1,000.00'];
        yield 'currency symbol' => ['$19.99'];
        yield 'exponent' => ['1e3'];
        yield 'empty' => [''];
        yield 'spaces' => [' 19.99'];
        yield 'too many decimals' => ['1.12345'];
        yield 'infinity' => [INF];
        yield 'nan' => [NAN];
        yield 'markup' => ['</script>'];
        yield 'too long' => ['1234567890123'];
    }

    #[Test]
    #[DataProvider('badPrices')]
    public function it_rejects_bad_prices(string|int|float $price): void
    {
        $this->expectException(InvalidProductSchema::class);

        new Offer($price, 'EUR');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badCurrencies(): iterable
    {
        yield 'lower case' => ['eur'];
        yield 'symbol' => ['€'];
        yield 'two letters' => ['EU'];
        yield 'four letters' => ['EURO'];
        yield 'digits' => ['E1R'];
        yield 'empty' => [''];
        yield 'trailing newline' => ["EUR\n"];
    }

    #[Test]
    #[DataProvider('badCurrencies')]
    public function it_rejects_bad_currencies(string $currency): void
    {
        $this->expectException(InvalidProductSchema::class);

        new Offer('1', $currency);
    }

    #[Test]
    public function every_availability_maps_to_a_schema_org_url(): void
    {
        foreach (Availability::cases() as $case) {
            $offer = new Offer('1', 'EUR', $case);
            self::assertSame('https://schema.org/'.$case->value, $offer->toArray()['availability']);
        }
        self::assertCount(9, Availability::cases());
    }

    #[Test]
    public function every_condition_maps_to_a_schema_org_url(): void
    {
        $expected = [
            'NewCondition', 'UsedCondition', 'RefurbishedCondition', 'DamagedCondition',
        ];
        $actual = array_map(static fn (ItemCondition $c): string => $c->value, ItemCondition::cases());

        self::assertSame($expected, $actual);
        self::assertSame('https://schema.org/NewCondition', (new Offer('1', 'EUR', condition: ItemCondition::New))->toArray()['itemCondition']);
    }

    #[Test]
    public function price_valid_until_is_a_date_without_time(): void
    {
        $offer = new Offer('1', 'EUR', priceValidUntil: new DateTimeImmutable('2027-03-04 23:59:59+05:00'));

        self::assertSame('2027-03-04', $offer->toArray()['priceValidUntil']);
    }

    #[Test]
    public function the_url_must_be_absolute_http(): void
    {
        self::assertSame('https://a.test/p/1', (new Offer('1', 'EUR', url: 'https://a.test/p/1'))->toArray()['url']);

        foreach (['/p/1', 'javascript:alert(1)', 'https://a.test/"x', "https://a.test/\nx"] as $bad) {
            try {
                new Offer('1', 'EUR', url: $bad);
                self::fail("accepted $bad");
            } catch (InvalidProductSchema) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function shipping_uses_the_offer_currency(): void
    {
        $offer = new Offer('10', 'GBP', shipping: new ShippingDetails('4.5', 'GB', 0, 2, 1, 3));
        $shipping = $offer->toArray()['shippingDetails'];

        self::assertIsArray($shipping);
        self::assertSame(['@type' => 'MonetaryAmount', 'value' => '4.5', 'currency' => 'GBP'], $shipping['shippingRate']);
        self::assertSame('GB', data_get($shipping, 'shippingDestination.addressCountry'));
        self::assertSame(2, data_get($shipping, 'deliveryTime.handlingTime.maxValue'));
        self::assertSame('DAY', data_get($shipping, 'deliveryTime.transitTime.unitCode'));
    }

    #[Test]
    public function shipping_rejects_bad_values(): void
    {
        $cases = [
            fn () => new ShippingDetails('-1', 'DE'),
            fn () => new ShippingDetails('abc', 'DE'),
            fn () => new ShippingDetails(1, 'de'),
            fn () => new ShippingDetails(1, 'DEU'),
            fn () => new ShippingDetails(1, 'DE', 3, 1),
            fn () => new ShippingDetails(1, 'DE', -1, 1),
            fn () => new ShippingDetails(1, 'DE', 0, 1, 5, 2),
            fn () => new ShippingDetails(1, 'DE', 0, 1, 1, 400),
        ];
        foreach ($cases as $i => $case) {
            try {
                $case();
                self::fail("case $i was accepted");
            } catch (InvalidProductSchema) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function a_finite_return_policy_lists_days_and_fees(): void
    {
        $data = (new ReturnPolicy('DE', 14, true))->toArray();

        self::assertSame('MerchantReturnPolicy', $data['@type']);
        self::assertSame('https://schema.org/MerchantReturnFiniteReturnWindow', $data['returnPolicyCategory']);
        self::assertSame(14, $data['merchantReturnDays']);
        self::assertSame('https://schema.org/FreeReturn', $data['returnFees']);
        self::assertSame('https://schema.org/ReturnShippingFees', (new ReturnPolicy('DE', 14))->toArray()['returnFees']);
    }

    #[Test]
    public function a_policy_without_returns_has_no_days_or_fees(): void
    {
        $data = (new ReturnPolicy('DE', null, false, false))->toArray();

        self::assertSame('https://schema.org/MerchantReturnNotPermitted', $data['returnPolicyCategory']);
        self::assertArrayNotHasKey('merchantReturnDays', $data);
        self::assertArrayNotHasKey('returnFees', $data);
    }

    #[Test]
    public function return_policy_rejects_bad_values(): void
    {
        foreach ([
            fn () => new ReturnPolicy('de'),
            fn () => new ReturnPolicy('DE', 0),
            fn () => new ReturnPolicy('DE', null),
            fn () => new ReturnPolicy('DE', 4000),
        ] as $i => $case) {
            try {
                $case();
                self::fail("case $i was accepted");
            } catch (InvalidProductSchema) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    public function the_offer_embeds_a_return_policy(): void
    {
        $data = (new Offer('1', 'EUR', returnPolicy: new ReturnPolicy('DE')))->toArray();

        self::assertIsArray($data['hasMerchantReturnPolicy']);
        self::assertSame('DE', $data['hasMerchantReturnPolicy']['applicableCountry'] ?? null);
    }

    #[Test]
    public function the_rating_is_rounded_and_complete(): void
    {
        self::assertSame([
            '@type' => 'AggregateRating',
            'ratingValue' => 4.57,
            'reviewCount' => 12,
            'bestRating' => 5,
            'worstRating' => 1,
        ], (new AggregateRating(4.5678, 12))->toArray());
    }

    #[Test]
    public function the_rating_accepts_its_bounds(): void
    {
        self::assertSame(1.0, (new AggregateRating(1, 1))->toArray()['ratingValue']);
        self::assertSame(5.0, (new AggregateRating(5, 1))->toArray()['ratingValue']);
        self::assertSame(10.0, (new AggregateRating(10, 3, 10, 0))->toArray()['ratingValue']);
    }

    #[Test]
    public function the_rating_rejects_bad_values(): void
    {
        foreach ([
            fn () => new AggregateRating(0.9, 1),
            fn () => new AggregateRating(5.1, 1),
            fn () => new AggregateRating(4, 0),
            fn () => new AggregateRating(4, -3),
            fn () => new AggregateRating(NAN, 1),
            fn () => new AggregateRating(INF, 1),
            fn () => new AggregateRating(3, 1, 3, 3),
            fn () => new AggregateRating(3, 1, 1, 5),
        ] as $i => $case) {
            try {
                $case();
                self::fail("case $i was accepted");
            } catch (InvalidProductSchema) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
