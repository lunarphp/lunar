<?php

namespace Lunar\Exceptions\Carts;

use Illuminate\Support\MessageBag;
use Lunar\Models\Contracts\Discount as DiscountContract;

/**
 * Another checkout spent the last use of a discount after this cart was
 * priced with it. Recalculate the cart and show the shopper the new total.
 */
class DiscountUsageLimitReachedException extends CartException
{
    public function __construct(public readonly DiscountContract $discount)
    {
        parent::__construct(new MessageBag([
            'discount' => __('lunar::exceptions.carts.discount_usage_limit_reached', [
                'name' => $discount->name,
            ]),
        ]));
    }
}
