<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Schema;

enum ItemCondition: string
{
    case New = 'NewCondition';
    case Used = 'UsedCondition';
    case Refurbished = 'RefurbishedCondition';
    case Damaged = 'DamagedCondition';

    public function url(): string
    {
        return 'https://schema.org/'.$this->value;
    }
}
