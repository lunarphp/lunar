<?php

namespace Lunar\Base;

use Illuminate\Support\Collection;

/**
 * Discount types added with Discounts::addType(). Bound as a singleton so
 * types registered at boot outlive the request-scoped discount manager.
 */
class DiscountTypeRegistry
{
    protected Collection $types;

    public function __construct()
    {
        $this->types = collect();
    }

    public function getTypes(): Collection
    {
        return $this->types;
    }

    public function add(string $classname): void
    {
        $this->types->push($classname);
    }
}
