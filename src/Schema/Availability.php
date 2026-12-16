<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Schema;

enum Availability: string
{
    case InStock = 'InStock';
    case OutOfStock = 'OutOfStock';
    case PreOrder = 'PreOrder';
    case BackOrder = 'BackOrder';
    case LimitedAvailability = 'LimitedAvailability';
    case SoldOut = 'SoldOut';
    case Discontinued = 'Discontinued';
    case OnlineOnly = 'OnlineOnly';
    case InStoreOnly = 'InStoreOnly';

    public function url(): string
    {
        return 'https://schema.org/'.$this->value;
    }
}
