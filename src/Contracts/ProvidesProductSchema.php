<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Contracts;

use LazyAnts\AgentReady\Exceptions\InvalidProductSchema;
use LazyAnts\AgentReady\Schema\ProductSchema;

/**
 * Implement this on an Eloquent model (or any object) that is sold in the store.
 * The `agent-ready:check` command and the Blade component both call it.
 */
interface ProvidesProductSchema
{
    /**
     * @throws InvalidProductSchema when the product cannot be described correctly
     */
    public function productSchema(): ProductSchema;
}
