<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Tests\Support;

use Illuminate\Database\Eloquent\Model;
use LazyAnts\AgentReady\Contracts\ProvidesProductSchema;
use LazyAnts\AgentReady\Schema\Offer;
use LazyAnts\AgentReady\Schema\ProductSchema;

/**
 * @property int $id
 * @property string $name
 * @property string $price
 * @property string|null $gtin
 */
final class Product extends Model implements ProvidesProductSchema
{
    protected $table = 'products';

    public $timestamps = false;

    protected $guarded = [];

    public function productSchema(): ProductSchema
    {
        return new ProductSchema(
            name: $this->name,
            offers: new Offer($this->price, 'EUR'),
            gtin: $this->gtin,
        );
    }
}
