<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Lunar\Base\DataTransferObjects\CartDiscount;
use Lunar\Base\DiscountManagerInterface;
use Lunar\DiscountTypes\AmountOff;
use Lunar\Facades\Discounts;
use Lunar\Managers\DiscountManager;
use Lunar\Models\Cart;
use Lunar\Models\CartLine;
use Lunar\Models\Channel;
use Lunar\Models\Currency;
use Lunar\Models\Customer;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Discount;
use Lunar\Models\Price;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;
use Lunar\Tests\Core\Stubs\TestDiscountType;
use Lunar\Tests\Core\TestCase;

uses(TestCase::class);

uses(RefreshDatabase::class);

test('can instantiate manager', function () {
    $manager = app(DiscountManagerInterface::class);
    expect($manager)->toBeInstanceOf(DiscountManager::class);
});

test('can set channel', function () {
    $manager = app(DiscountManagerInterface::class);

    $channel = Channel::factory()->create();

    expect($manager->getChannels())->toHaveCount(0);

    $manager->channel($channel);

    expect($manager->getChannels())->toHaveCount(1);

    $channels = Channel::factory(2)->create();

    $manager->channel($channels);

    expect($manager->getChannels())->toHaveCount(2);

    $this->expectException(InvalidArgumentException::class);

    $manager->channel(Product::factory(2)->create());
});

test('can set customer group', function () {
    $manager = app(DiscountManagerInterface::class);

    $customerGroup = CustomerGroup::factory()->create();

    expect($manager->getCustomerGroups())->toHaveCount(0);

    $manager->customerGroup($customerGroup);

    expect($manager->getCustomerGroups())->toHaveCount(1);

    $customerGroups = CustomerGroup::factory(2)->create();

    $manager->customerGroup($customerGroups);

    expect($manager->getCustomerGroups())->toHaveCount(2);

    $this->expectException(InvalidArgumentException::class);

    $manager->channel(Product::factory(2)->create());
});

test('can restrict discounts to channel', function () {
    $channel = Channel::factory()->create([
        'default' => true,
    ]);

    $channelTwo = Channel::factory()->create([
        'default' => false,
    ]);

    $customerGroup = CustomerGroup::factory()->create([
        'default' => true,
    ]);

    $discount = Discount::factory()->create();

    $discount->customerGroups()->sync([
        $customerGroup->id => [
            'enabled' => false,
            'starts_at' => null,
        ],
    ]);

    $discount->channels()->sync([
        $channel->id => [
            'enabled' => false,
            'starts_at' => null,
        ],
        $channelTwo->id => [
            'enabled' => false,
            'starts_at' => null,
        ],
    ]);

    $manager = app(DiscountManagerInterface::class);

    expect($manager->getDiscounts())->toBeEmpty();

    $discount->customerGroups()->sync([
        $customerGroup->id => [
            'enabled' => true,
            'visible' => true,
            'starts_at' => now(),
        ],
    ]);

    $discount->channels()->sync([
        $channel->id => [
            'enabled' => true,
            'starts_at' => now(),
        ],
        $channelTwo->id => [
            'enabled' => false,
            'starts_at' => now(),
        ],
    ]);

    expect($manager->getDiscounts())->toHaveCount(1);

    $discount->channels()->sync([
        $channel->id => [
            'enabled' => true,
            'starts_at' => now()->addHour(),
        ],
        $channelTwo->id => [
            'enabled' => false,
            'starts_at' => now(),
        ],
    ]);

    expect($manager->getDiscounts())->toBeEmpty();

    $discount->channels()->sync([
        $channel->id => [
            'enabled' => true,
            'starts_at' => now()->subDay(),
            'ends_at' => now(),
        ],
        $channelTwo->id => [
            'enabled' => true,
            'starts_at' => now(),
        ],
    ]);

    expect($manager->getDiscounts())->toBeEmpty();

    $manager->channel($channelTwo);

    expect($manager->getDiscounts())->toHaveCount(1);
});

test('can restrict discounts to customer group', function () {
    $channel = Channel::factory()->create([
        'default' => true,
    ]);

    $customerGroup = CustomerGroup::factory()->create([
        'default' => true,
    ]);

    $customerGroupTwo = CustomerGroup::factory()->create([
        'default' => false,
    ]);

    $discount = Discount::factory()->create();

    $discount->channels()->sync([
        $channel->id => [
            'enabled' => true,
            'starts_at' => now(),
        ],
    ]);

    $discount->customerGroups()->sync([
        $customerGroup->id => [
            'enabled' => true,
            'visible' => true,
            'starts_at' => now(),
        ],
    ]);

    $manager = app(DiscountManagerInterface::class);

    expect($manager->getDiscounts())->toHaveCount(1);

    $discount->customerGroups()->sync([
        $channel->id => [
            'visible' => false,
            'enabled' => false,
            'starts_at' => now(),
        ],
    ]);

    expect($manager->getDiscounts())->toBeEmpty();

    $discount->customerGroups()->sync([
        $customerGroup->id => [
            'enabled' => true,
            'visible' => true,
            'starts_at' => now()->addMinutes(1),
        ],
        $customerGroupTwo->id => [
            'enabled' => false,
            'visible' => false,
            'starts_at' => now()->addMinutes(1),
        ],
    ]);

    $manager->customerGroup($customerGroupTwo);

    expect($manager->getDiscounts())->toBeEmpty();
});

test('can fetch discount types', function () {
    $manager = app(DiscountManagerInterface::class);

    expect($manager->getTypes())->toBeInstanceOf(Collection::class);
});

test('can fetch applied discounts', function () {
    $manager = app(DiscountManagerInterface::class);

    expect($manager->getApplied())->toBeInstanceOf(Collection::class);
    expect($manager->getApplied())->toHaveCount(0);
});

test('can add applied discount', function () {
    $manager = app(DiscountManagerInterface::class);

    expect($manager->getApplied())->toBeInstanceOf(Collection::class);

    expect($manager->getApplied())->toHaveCount(0);

    ProductVariant::factory()->create();

    $discount = Discount::factory()->create();
    $cartLine = CartLine::factory()->create();

    $discount = new CartDiscount(
        model: $cartLine,
        discount: $discount
    );

    $manager->addApplied($discount);

    expect($manager->getApplied())->toHaveCount(1);
});

test('can add new types', function () {
    $manager = app(DiscountManagerInterface::class);

    $testType = $manager->getTypes()->first(function ($type) {
        return get_class($type) == TestDiscountType::class;
    });

    expect($testType)->toBeNull();

    $manager->addType(TestDiscountType::class);

    $testType = $manager->getTypes()->first(function ($type) {
        return get_class($type) == TestDiscountType::class;
    });

    expect($testType)->toBeInstanceOf(TestDiscountType::class);
});

test('can validate coupons', function () {
    $manager = app(DiscountManagerInterface::class);

    Discount::factory()->create([
        'type' => AmountOff::class,
        'name' => 'Test Coupon',
        'coupon' => '10OFF',
        'data' => [
            'fixed_value' => false,
            'percentage' => 10,
        ],
    ]);

    expect($manager->validateCoupon('10OFF'))->toBeTrue();

    expect($manager->validateCoupon('20OFF'))->toBeFalse();
});

test('can get discount with coupon', function () {
    $currency = Currency::factory()->create([
        'default' => true,
    ]);

    $customerGroup = CustomerGroup::factory()->create([
        'default' => true,
    ]);

    $channel = Channel::factory()->create([
        'default' => true,
    ]);

    $cart = Cart::factory()->create([
        'currency_id' => $currency->id,
        'channel_id' => $channel->id,
        'coupon_code' => null,
    ]);

    $purchasableA = ProductVariant::factory()->create();

    Price::factory()->create([
        'price' => 1000, // £10
        'min_quantity' => 1,
        'currency_id' => $currency->id,
        'priceable_type' => $purchasableA->getMorphClass(),
        'priceable_id' => $purchasableA->id,
    ]);

    $cart->lines()->create([
        'purchasable_type' => $purchasableA->getMorphClass(),
        'purchasable_id' => $purchasableA->id,
        'quantity' => 2,
    ]);

    $discountA = Discount::factory()->create([
        'type' => AmountOff::class,
        'name' => 'Test Discount A',
        'coupon' => null,
        'starts_at' => now(),
        'data' => [
            'fixed_value' => true,
            'fixed_values' => [
                'GBP' => 10,
            ],
        ],
    ]);

    $discountA->channels()->attach([
        $channel->id => [
            'enabled' => true,
            'starts_at' => now(),
        ],
    ]);

    $discountA->customerGroups()->attach([
        $customerGroup->id => [
            'enabled' => true,
            'starts_at' => now(),
        ],
    ]);

    $discountB = Discount::factory()->create([
        'type' => AmountOff::class,
        'name' => 'Test Discount B',
        'coupon' => null,
        'starts_at' => now(),
        'data' => [
            'fixed_value' => true,
            'fixed_values' => [
                'GBP' => 10,
            ],
        ],
    ]);

    $discountB->channels()->attach([
        $channel->id => [
            'enabled' => true,
            'starts_at' => now(),
        ],
    ]);

    $discountB->customerGroups()->attach([
        $customerGroup->id => [
            'enabled' => true,
            'starts_at' => now(),
        ],
    ]);

    expect(Discounts::getDiscounts($cart))->toHaveCount(2);

    $discountA->update([
        'coupon' => 'ABCD',
    ]);

    $discountB->update([
        'coupon' => 'ABCDEF',
    ]);

    $cart->update([
        'coupon_code' => 'ABCDEF',
    ]);

    expect(Discounts::getDiscounts($cart->refresh()))->toHaveCount(1);
});

test('stop flag halts further discounts after a discount applies', function () {
    Currency::factory()->create([
        'code' => 'GBP',
        'decimal_places' => 2,
    ]);

    $channel = Channel::factory()->create([
        'default' => true,
    ]);

    $customerGroup = CustomerGroup::factory()->create([
        'default' => true,
    ]);

    $cart = Cart::factory()->create([
        'channel_id' => $channel->id,
        'currency_id' => Currency::getDefault()->id,
    ]);

    $purchasable = ProductVariant::factory()->create([
        'product_id' => Product::factory(),
    ]);

    Price::factory()->create([
        'price' => 1000,
        'min_quantity' => 1,
        'currency_id' => Currency::getDefault()->id,
        'priceable_type' => $purchasable->getMorphClass(),
        'priceable_id' => $purchasable->id,
    ]);

    $cart->lines()->create([
        'purchasable_type' => $purchasable->getMorphClass(),
        'purchasable_id' => $purchasable->id,
        'quantity' => 1,
    ]);

    $stopper = Discount::factory()->create([
        'type' => AmountOff::class,
        'name' => 'Stopper',
        'priority' => 10,
        'stop' => true,
        'data' => [
            'fixed_value' => false,
            'percentage' => 5,
        ],
    ]);

    $shouldNotApply = Discount::factory()->create([
        'type' => AmountOff::class,
        'name' => 'Should not apply',
        'priority' => 5,
        'stop' => false,
        'data' => [
            'fixed_value' => false,
            'percentage' => 20,
        ],
    ]);

    foreach ([$stopper, $shouldNotApply] as $discount) {
        $discount->customerGroups()->sync([
            $customerGroup->id => [
                'enabled' => true,
                'starts_at' => now(),
            ],
        ]);

        $discount->channels()->sync([
            $channel->id => [
                'enabled' => true,
                'starts_at' => now(),
            ],
        ]);
    }

    $cart->calculate();

    expect($cart->discounts)->toHaveCount(1);
    expect($cart->discounts->first()->discount->name)->toBe('Stopper');
});

test('stop flag does not halt further discounts when conditions fail', function () {
    Currency::factory()->create([
        'code' => 'GBP',
        'decimal_places' => 2,
    ]);

    $channel = Channel::factory()->create([
        'default' => true,
    ]);

    $customerGroup = CustomerGroup::factory()->create([
        'default' => true,
    ]);

    $cart = Cart::factory()->create([
        'channel_id' => $channel->id,
        'currency_id' => Currency::getDefault()->id,
    ]);

    $purchasable = ProductVariant::factory()->create([
        'product_id' => Product::factory(),
    ]);

    Price::factory()->create([
        'price' => 1000,
        'min_quantity' => 1,
        'currency_id' => Currency::getDefault()->id,
        'priceable_type' => $purchasable->getMorphClass(),
        'priceable_id' => $purchasable->id,
    ]);

    $cart->lines()->create([
        'purchasable_type' => $purchasable->getMorphClass(),
        'purchasable_id' => $purchasable->id,
        'quantity' => 1,
    ]);

    $couponed = Discount::factory()->create([
        'type' => AmountOff::class,
        'name' => 'Coupon discount that wont match',
        'priority' => 10,
        'stop' => true,
        'coupon' => 'WRONG',
        'data' => [
            'fixed_value' => false,
            'percentage' => 20,
        ],
    ]);

    $fallback = Discount::factory()->create([
        'type' => AmountOff::class,
        'name' => 'Fallback',
        'priority' => 5,
        'stop' => false,
        'data' => [
            'fixed_value' => false,
            'percentage' => 10,
        ],
    ]);

    foreach ([$couponed, $fallback] as $discount) {
        $discount->customerGroups()->sync([
            $customerGroup->id => [
                'enabled' => true,
                'starts_at' => now(),
            ],
        ]);

        $discount->channels()->sync([
            $channel->id => [
                'enabled' => true,
                'starts_at' => now(),
            ],
        ]);
    }

    $cart->calculate();

    expect($cart->discounts)->toHaveCount(1);
    expect($cart->discounts->first()->discount->name)->toBe('Fallback');
});

test('stop=false discount lets further discounts apply', function () {
    Currency::factory()->create([
        'code' => 'GBP',
        'decimal_places' => 2,
    ]);

    $channel = Channel::factory()->create([
        'default' => true,
    ]);

    $customerGroup = CustomerGroup::factory()->create([
        'default' => true,
    ]);

    $cart = Cart::factory()->create([
        'channel_id' => $channel->id,
        'currency_id' => Currency::getDefault()->id,
    ]);

    $purchasable = ProductVariant::factory()->create([
        'product_id' => Product::factory(),
    ]);

    Price::factory()->create([
        'price' => 1000,
        'min_quantity' => 1,
        'currency_id' => Currency::getDefault()->id,
        'priceable_type' => $purchasable->getMorphClass(),
        'priceable_id' => $purchasable->id,
    ]);

    $cart->lines()->create([
        'purchasable_type' => $purchasable->getMorphClass(),
        'purchasable_id' => $purchasable->id,
        'quantity' => 1,
    ]);

    $first = Discount::factory()->create([
        'type' => AmountOff::class,
        'name' => 'First',
        'priority' => 10,
        'stop' => false,
        'data' => [
            'fixed_value' => false,
            'percentage' => 10,
        ],
    ]);

    $second = Discount::factory()->create([
        'type' => AmountOff::class,
        'name' => 'Second',
        'priority' => 5,
        'stop' => false,
        'data' => [
            'fixed_value' => false,
            'percentage' => 20,
        ],
    ]);

    foreach ([$first, $second] as $discount) {
        $discount->customerGroups()->sync([
            $customerGroup->id => [
                'enabled' => true,
                'starts_at' => now(),
            ],
        ]);

        $discount->channels()->sync([
            $channel->id => [
                'enabled' => true,
                'starts_at' => now(),
            ],
        ]);
    }

    $cart->calculate();

    expect($cart->discounts)->toHaveCount(2);
});

/**
 * A retail default group, and a discount of 3 enabled only for the trade group.
 */
function tradeOnlyDiscountFixture(): array
{
    $currency = Currency::factory()->create(['code' => 'GBP', 'default' => true]);
    $channel = Channel::factory()->create(['default' => true]);
    $retail = CustomerGroup::factory()->create(['default' => true]);
    $trade = CustomerGroup::factory()->create(['default' => false]);

    $variant = ProductVariant::factory()->create();

    Price::factory()->create([
        'price' => 1000,
        'min_quantity' => 1,
        'currency_id' => $currency->id,
        'priceable_type' => $variant->getMorphClass(),
        'priceable_id' => $variant->id,
    ]);

    $discount = Discount::factory()->create([
        'type' => AmountOff::class,
        'coupon' => null,
        'starts_at' => now()->subDay(),
        'data' => ['fixed_value' => true, 'fixed_values' => ['GBP' => 3]],
    ]);

    $discount->channels()->sync([
        $channel->id => ['enabled' => true, 'starts_at' => now()->subDay()],
    ]);

    // Creating a discount attaches every group, so switch retail off.
    $discount->customerGroups()->sync([
        $trade->id => ['enabled' => true, 'starts_at' => now()->subDay()],
        $retail->id => ['enabled' => false, 'visible' => false],
    ]);

    $tradeCustomer = Customer::factory()->create();
    $tradeCustomer->customerGroups()->attach($trade);

    $makeCart = function (?Customer $customer) use ($currency, $channel, $variant) {
        $cart = Cart::factory()->create([
            'currency_id' => $currency->id,
            'channel_id' => $channel->id,
            'customer_id' => $customer?->id,
            'user_id' => null,
            'coupon_code' => null,
        ]);

        $cart->lines()->create([
            'purchasable_type' => $variant->getMorphClass(),
            'purchasable_id' => $variant->id,
            'quantity' => 1,
        ]);

        return $cart->refresh();
    };

    return [
        'trade' => $trade,
        'tradeCart' => $makeCart($tradeCustomer),
        'guestCart' => $makeCart(null),
    ];
}

test('a customer cart does not lend its customer groups to the next cart', function () {
    $fixture = tradeOnlyDiscountFixture();

    expect($fixture['tradeCart']->calculate()->discountTotal->value)->toBe(3);

    expect($fixture['guestCart']->calculate()->discountTotal->value)->toBe(0)
        ->and(Discounts::getCustomerGroups())->toHaveCount(0);
});

test('a new request or job keeps registered types but not customer groups', function () {
    $fixture = tradeOnlyDiscountFixture();

    Discounts::addType(TestDiscountType::class);
    Discounts::customerGroup($fixture['trade']);

    // What Octane does after each request and a queue worker before each job.
    app()->forgetScopedInstances();
    Facade::clearResolvedInstances();

    expect(Discounts::getCustomerGroups())->toHaveCount(0)
        ->and(Discounts::getTypes()->map(fn ($type) => get_class($type)))
        ->toContain(TestDiscountType::class, AmountOff::class);
});

test('changing the customer group recalculates the discounts for the same cart', function () {
    $fixture = tradeOnlyDiscountFixture();
    $cart = $fixture['guestCart'];

    expect($cart->recalculate()->discountTotal->value)->toBe(0);

    Discounts::customerGroup($fixture['trade']);

    expect($cart->recalculate()->discountTotal->value)->toBe(3);
});
