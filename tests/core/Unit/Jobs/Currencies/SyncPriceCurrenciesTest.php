<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Core\Models\Channel;
use Lunar\Core\Models\Currency;
use Lunar\Core\Models\Price;
use Lunar\Core\Models\ProductVariant;
use Lunar\Tests\Core\TestCase;

uses(TestCase::class);

uses(RefreshDatabase::class);

beforeEach(fn () => Channel::factory()->create(['default' => true]));

test('rounds synced prices to whole minor units and keeps a missing list price', function () {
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

    $attributes = [
        'priceable_id' => $variant->id,
        'priceable_type' => $variant->getMorphClass(),
        'customer_group_id' => null,
        'min_quantity' => 1,
    ];

    // An existing counterpart, so the sync takes its update path. Creating one
    // fails separately: the job copies the source row's public_id.
    Price::factory()->create([
        ...$attributes,
        'currency_id' => $eur->id,
        'price' => 1,
        'list_price' => 5,
    ]);

    // Saving a default-currency price queues the sync; the queue is sync in tests.
    Price::factory()->create([
        ...$attributes,
        'currency_id' => $gbp->id,
        'price' => 1299,
        'list_price' => null,
    ]);

    // 1299 * 1.17 = 1519.83.
    $synced = Price::where('currency_id', $eur->id)->sole();

    expect($synced->price)->toBe(1520)
        ->and($synced->list_price)->toBeNull();
});
