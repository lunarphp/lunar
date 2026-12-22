<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Lunar\Core\Exceptions\MissingCurrencyPriceException;
use Lunar\Core\Facades\Pricing;
use Lunar\Core\Models\Channel;
use Lunar\Core\Models\Currency;
use Lunar\Core\Models\CustomerGroup;
use Lunar\Core\Models\Price;
use Lunar\Core\Models\Product;
use Lunar\Core\Models\ProductOption;
use Lunar\Core\Models\ProductOptionValue;
use Lunar\Core\Models\ProductVariant;
use Lunar\Core\Models\TaxClass;
use Lunar\Core\Models\TaxRate;
use Lunar\Core\Models\TaxRateAmount;
use Lunar\Core\Models\TaxZone;
use Lunar\Tests\Core\TestCase;

uses(TestCase::class)->group('cross-db');

uses(RefreshDatabase::class);

// Pricing resolves a storefront context, which always names a channel.
beforeEach(fn () => Channel::factory()->create(['default' => true]));

test('can create prices through relationship', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
    ]);
    $currency = Currency::factory()->create([
        'decimal_places' => 2,
    ]);

    $variant->prices()->create([
        'price' => 199,
        'currency_id' => $currency->id,
    ]);

    expect($variant->prices)->toHaveCount(1);
});

test('shippable attribute is cast to bool', function () {
    $variant = ProductVariant::factory()->create([
        'shippable' => 0,
    ])->fresh();

    expect($variant->shippable)->toBeFalse()
        ->and($variant->isShippable())->toBeFalse()
        ->and($variant->getType())->toBe('digital');
});

test('can get correct price', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
    ]);
    $currency = Currency::factory()->create([
        'default' => true,
        'decimal_places' => 2,
    ]);

    $groupA = CustomerGroup::factory()->create([
        'handle' => 'default',
        'default' => true,
    ]);

    $groupB = CustomerGroup::factory()->create([
        'handle' => 'non_default',
        'default' => false,
    ]);

    $variant->prices()->createMany([
        [
            'price' => 100,
            'currency_id' => $currency->id,
            'min_quantity' => 1,
        ],
        [
            'price' => 90,
            'currency_id' => $currency->id,
            'customer_group_id' => $groupA->id,
            'min_quantity' => 1,
        ],
        [
            'price' => 80,
            'currency_id' => $currency->id,
            'customer_group_id' => $groupB->id,
            'min_quantity' => 1,
        ],
        [
            'price' => 30,
            'currency_id' => $currency->id,
            'customer_group_id' => $groupB->id,
            'min_quantity' => 5,
        ],
        [
            'price' => 60,
            'currency_id' => $currency->id,
            'min_quantity' => 5,
        ],
    ]);

    $variant = $variant->load('prices');

    expect(90)->toEqual(Pricing::for($variant)->get()->matched->price);
    expect(60)->toEqual(Pricing::qty(5)->for($variant)->get()->matched->price);
    expect(30)->toEqual(Pricing::qty(5)->customerGroup($groupB)->for($variant)->get()->matched->price);
    expect(80)->toEqual(Pricing::customerGroup($groupB)->for($variant)->get()->matched->price);
    expect(90)->toEqual(Pricing::customerGroup($groupA)->for($variant)->get()->matched->price);
});

test('can get correct price based on currency', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
    ]);

    $currencyA = Currency::factory()->create([
        'decimal_places' => 2,
        'default' => true,
    ]);

    $currencyB = Currency::factory()->create([
        'decimal_places' => 2,
        'default' => false,
    ]);

    $currencyC = Currency::factory()->create([
        'decimal_places' => 2,
        'default' => false,
    ]);

    $variant->prices()->createMany([
        [
            'price' => 100,
            'currency_id' => $currencyA->id,
            'min_quantity' => 1,
        ],
        [
            'price' => 200,
            'currency_id' => $currencyB->id,
            'min_quantity' => 1,
        ],
    ]);

    $variant = $variant->load('prices');

    expect(100)->toEqual(Pricing::currency($currencyA)->for($variant)->get()->matched->price);
    expect(200)->toEqual(Pricing::currency($currencyB)->for($variant)->get()->matched->price);

    $this->expectException(MissingCurrencyPriceException::class);
    expect(200)->toEqual(Pricing::currency($currencyC)->for($variant)->get()->matched->price);
});

test('can get correct price inc tax based on tax class', function () {
    Config::set('lunar.pricing.stored_inclusive_of_tax', false);

    $taxClassGeneric = TaxClass::factory()->create([
        'name' => 'Clothing',
    ]);
    $taxClassFood = TaxClass::factory()->create([
        'name' => 'Food',
    ]);

    $taxZoneIt = TaxZone::factory()->create([
        'name' => 'IT',
        'zone_type' => 'country',
        'active' => true,
        'default' => true,
    ]);

    $taxZoneFr = TaxZone::factory()->create([
        'name' => 'FR',
        'zone_type' => 'country',
        'active' => true,
        'default' => false,
    ]);

    $taxRateIt = TaxRate::factory()->create([
        'tax_zone_id' => $taxZoneIt->id,
        'name' => 'VAT',
    ]);

    $taxRateFr = TaxRate::factory()->create([
        'tax_zone_id' => $taxZoneFr->id,
        'name' => 'VAT',
    ]);

    TaxRateAmount::factory()->create([
        'tax_rate_id' => $taxRateIt->id,
        'tax_class_id' => $taxClassGeneric->id,
        'percentage' => 22,
    ]);
    TaxRateAmount::factory()->create([
        'tax_rate_id' => $taxRateFr->id,
        'tax_class_id' => $taxClassGeneric->id,
        'percentage' => 20,
    ]);
    TaxRateAmount::factory()->create([
        'tax_rate_id' => $taxRateIt->id,
        'tax_class_id' => $taxClassFood->id,
        'percentage' => 4,
    ]);

    $genericProduct = Product::factory()->create();
    $genericProductVariant = ProductVariant::factory()->create([
        'product_id' => $genericProduct->id,
        'tax_class_id' => $taxClassGeneric->id,
    ]);

    $foodProduct = Product::factory()->create();
    $foodProductVariant = ProductVariant::factory()->create([
        'product_id' => $foodProduct->id,
        'tax_class_id' => $taxClassFood->id,
    ]);

    $currency = Currency::factory()->create([
        'code' => 'EUR',
        'decimal_places' => 2,
        'default' => true,
    ]);

    Price::factory()->create([
        'price' => 10000,
        'currency_id' => $currency->id,
        'min_quantity' => 1,
        'priceable_type' => $genericProductVariant->getMorphClass(),
        'priceable_id' => $genericProductVariant->id,
    ]);
    Price::factory()->create([
        'price' => 8000,
        'currency_id' => $currency->id,
        'min_quantity' => 10,
        'priceable_type' => $genericProductVariant->getMorphClass(),
        'priceable_id' => $genericProductVariant->id,
    ]);
    Price::factory()->create([
        'price' => 400,
        'currency_id' => $currency->id,
        'min_quantity' => 1,
        'priceable_type' => $foodProductVariant->getMorphClass(),
        'priceable_id' => $foodProductVariant->id,
    ]);

    expect($genericProductVariant->pricing()->currency($currency)->get()->matched->priceIncTax()->value)->toEqual(12200);
    expect($foodProductVariant->pricing()->currency($currency)->get()->matched->priceIncTax()->value)->toEqual(416);
    expect($genericProductVariant->pricing()->qty(20)->currency($currency)->get()->matched->priceIncTax()->value)->toEqual(9760);
});

test('reports unpurchasable when the parent product is draft', function () {
    $product = Product::factory()->create(['status' => 'draft']);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

    expect($variant->isPurchasable())->toBeFalse();

    $product->update(['status' => 'published']);

    expect($variant->fresh()->isPurchasable())->toBeTrue();
});

test('reports unpurchasable when the parent product is archived', function () {
    $product = Product::factory()->create(['status' => 'published']);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

    expect($variant->isPurchasable())->toBeTrue();

    $product->update(['status' => 'archived']);

    expect($variant->fresh()->isPurchasable())->toBeFalse();
});

test('reports unpurchasable while disabled, regardless of product status', function () {
    $product = Product::factory()->create(['status' => 'published']);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

    expect($variant->enabled)->toBeTrue()
        ->and($variant->isPurchasable())->toBeTrue();

    $variant->update(['enabled' => false]);

    expect($variant->fresh()->isPurchasable())->toBeFalse();
});

test('scopeEnabled filters out disabled variants', function () {
    $product = Product::factory()->create();
    $enabled = ProductVariant::factory()->create(['product_id' => $product->id]);
    ProductVariant::factory()->create(['product_id' => $product->id, 'enabled' => false]);

    expect($product->variants()->enabled()->pluck('id')->all())->toBe([$enabled->id]);
});

test('returns variant option values ordered by position', function () {
    $variant = ProductVariant::factory()->create();
    $option = ProductOption::factory()->create();

    // Attached deliberately out of position order. Without an explicit ORDER BY
    // the pivot rows would come back in attachment order ([3, 1, 2]); the
    // relationship must order by the option value's position so getOption()
    // (snapshotted onto order lines) is deterministic across database engines.
    $values = collect([3, 1, 2])->map(fn ($position) => ProductOptionValue::factory()->create([
        'product_option_id' => $option->id,
        'position' => $position,
    ]));

    $variant->values()->attach($values->pluck('id')->all());

    expect($variant->load('values')->values->pluck('position')->all())
        ->toBe([1, 2, 3]);
});

test('returns variant option values in the product option order first', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
    $size = ProductOption::factory()->create();
    $colour = ProductOption::factory()->create();

    $product->productOptions()->attach([
        $size->id => ['position' => 1],
        $colour->id => ['position' => 2],
    ]);

    // The colour value sits earlier within its own option than the size value
    // does within its, so ordering by value position alone puts colour first.
    $large = ProductOptionValue::factory()->create([
        'product_option_id' => $size->id,
        'name' => ['en' => 'L'],
        'position' => 3,
    ]);
    $charcoal = ProductOptionValue::factory()->create([
        'product_option_id' => $colour->id,
        'name' => ['en' => 'Charcoal'],
        'position' => 1,
    ]);

    $variant->values()->attach([$charcoal->id, $large->id]);

    expect($variant->getOption())->toBe('L, Charcoal')
        ->and(ProductVariant::with('values')->find($variant->id)->values->pluck('id')->all())
        ->toBe([$large->id, $charcoal->id]);
});
