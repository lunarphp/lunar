<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Models\Currency;
use Lunar\Models\Price;
use Lunar\Models\ProductVariant;
use Lunar\Tests\Core\TestCase;

uses(TestCase::class);

uses(RefreshDatabase::class);

test('rounds synced prices to whole minor units', function () {
    $variant = ProductVariant::factory()->create();

    $gbp = Currency::factory()->create([
        'code' => 'GBP',
        'decimal_places' => 2,
        'exchange_rate' => 1,
        'default' => true,
    ]);

    $eur = Currency::factory()->create([
        'code' => 'EUR',
        'decimal_places' => 2,
        'exchange_rate' => 1.17,
        'default' => false,
        'sync_prices' => true,
    ]);

    // Saving a default-currency price queues the sync; the queue is sync in tests.
    Price::factory()->create([
        'currency_id' => $gbp->id,
        'priceable_id' => $variant->id,
        'priceable_type' => $variant->getMorphClass(),
        'price' => 1299,
        'compare_price' => 1499,
        'min_quantity' => 1,
    ]);

    // 1299 * 1.17 = 1519.83 and 1499 * 1.17 = 1753.83.
    $synced = Price::where('currency_id', $eur->id)->sole();

    expect($synced->price->value)->toBe(1520)
        ->and($synced->compare_price->value)->toBe(1754);
});
