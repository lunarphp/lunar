<?php

namespace Lunar\Tests\Core\Stubs;

use Closure;
use Lunar\Base\ShippingModifier;
use Lunar\DataTypes\Price;
use Lunar\DataTypes\ShippingOption;
use Lunar\Facades\ShippingManifest;
use Lunar\Models\Contracts\Cart as CartContract;
use Lunar\Models\TaxClass;

class TestEstimatedShippingModifier extends ShippingModifier
{
    /**
     * Carts offered free shipping, the way a free-shipping-over-a-threshold
     * modifier only offers it to qualifying baskets.
     *
     * @var array<int, int>
     */
    public static array $qualifying = [];

    public function handle(CartContract $cart, Closure $next)
    {
        $remote = ($cart->shippingEstimateMeta['postcode'] ?? null) === 'REMOTE';

        ShippingManifest::addOption(new ShippingOption(
            name: 'Standard',
            description: 'Standard',
            identifier: 'STD',
            price: new Price($remote ? 2500 : 500, $cart->currency, 1),
            taxClass: TaxClass::first(),
        ));

        if (in_array($cart->id, static::$qualifying, true)) {
            ShippingManifest::addOption(new ShippingOption(
                name: 'Free Shipping',
                description: 'Free Shipping',
                identifier: 'FREESHIP',
                price: new Price(0, $cart->currency, 1),
                taxClass: TaxClass::first(),
            ));
        }

        return $next($cart);
    }
}
