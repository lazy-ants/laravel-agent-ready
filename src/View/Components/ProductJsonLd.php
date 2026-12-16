<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use LazyAnts\AgentReady\Contracts\ProvidesProductSchema;
use LazyAnts\AgentReady\Schema\ProductSchema;

/**
 * <x-agent-ready::product-jsonld :product="$product" />
 */
final class ProductJsonLd extends Component
{
    public string $script;

    public function __construct(ProvidesProductSchema|ProductSchema $product)
    {
        $schema = $product instanceof ProductSchema ? $product : $product->productSchema();
        $this->script = $schema->toScriptTag();
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = 'agent-ready::components.product-jsonld';

        return view($view);
    }
}
