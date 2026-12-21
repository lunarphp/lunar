<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Session;
use Lunar\Core\Facades\CartSession;
use Lunar\Core\Managers\CartSessionManager;
use Lunar\Core\Models\Cart;
use Lunar\Core\Models\CartAddress;
use Lunar\Core\Models\Channel;
use Lunar\Core\Models\Currency;
use Lunar\Core\Models\Order;
use Lunar\Core\Models\Region;
use Lunar\Tests\Core\Stubs\User;
use Lunar\Tests\Core\TestCase;

uses(TestCase::class)->group('cart_session');

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseMissing;

uses(RefreshDatabase::class);

test('can instantiate manager', function () {
    $manager = app(CartSessionManager::class);
    expect($manager)->toBeInstanceOf(CartSessionManager::class);
});

test('can fetch current cart', function () {
    $manager = app(CartSessionManager::class);

    Currency::factory()->create([
        'default' => true,
    ]);

    Channel::factory()->create([
        'default' => true,
    ]);

    Config::set('lunar.cart_session.auto_create', false);

    $cart = $manager->current();

    expect($cart)->toBeNull();

    Config::set('lunar.cart_session.auto_create', true);

    $cart = $manager->current();

    expect($cart)->toBeInstanceOf(Cart::class);

    $sessionCart = Session::get(config('lunar.cart_session.session_key'));

    expect($sessionCart)->not->toBeNull();
    expect($sessionCart)->toEqual($cart->id);
});

test('can fetch current cart if session exist', function () {
    $manager = app(CartSessionManager::class);

    Currency::factory()->create([
        'default' => true,
    ]);

    Channel::factory()->create([
        'default' => true,
    ]);

    Config::set('lunar.cart_session.auto_create', false);
    Session::put(config('lunar.cart_session.session_key'), 1);

    $cart = $manager->current();

    expect($cart)->toBeNull();
});

test('can create order from session cart and cleanup', function () {
    Currency::factory()->create([
        'default' => true,
    ]);

    Channel::factory()->create([
        'default' => true,
    ]);

    Config::set('lunar.cart_session.auto_create', true);

    $cart = CartSession::current();

    $shipping = CartAddress::factory()->create([
        'cart_id' => $cart->id,
        'type' => 'shipping',
    ]);

    $billing = CartAddress::factory()->create([
        'cart_id' => $cart->id,
        'type' => 'billing',
    ]);

    $cart->setShippingAddress($shipping);
    $cart->setBillingAddress($billing);

    $sessionCart = Session::get(config('lunar.cart_session.session_key'));

    expect($sessionCart)->not->toBeNull();
    expect($sessionCart)->toEqual($cart->id);

    $order = CartSession::createOrder();

    expect($order)->toBeInstanceOf(Order::class);
    expect($cart->id)->toEqual($order->cart_id);

    expect(Session::get(config('lunar.cart_session.session_key')))->toBeNull();
});

test('can create order from session cart and retain cart', function () {
    Currency::factory()->create([
        'default' => true,
    ]);

    Channel::factory()->create([
        'default' => true,
    ]);

    Config::set('lunar.cart_session.auto_create', true);

    $cart = CartSession::current();

    $shipping = CartAddress::factory()->create([
        'cart_id' => $cart->id,
        'type' => 'shipping',
    ]);

    $billing = CartAddress::factory()->create([
        'cart_id' => $cart->id,
        'type' => 'billing',
    ]);

    $cart->setShippingAddress($shipping);
    $cart->setBillingAddress($billing);

    $sessionCart = Session::get(config('lunar.cart_session.session_key'));

    expect($sessionCart)->not->toBeNull();
    expect($sessionCart)->toEqual($cart->id);

    $order = CartSession::createOrder(
        forget: false
    );

    expect($order)->toBeInstanceOf(Order::class);
    expect($cart->id)->toEqual($order->cart_id);

    expect(Session::get(config('lunar.cart_session.session_key')))->toEqual($cart->id);
});

test('can fetch authenticated users cart and set in session', function () {
    Currency::factory()->create([
        'default' => true,
    ]);

    Channel::factory()->create([
        'default' => true,
    ]);

    Config::set('lunar.cart_session.auto_create', false);

    $cart = CartSession::current();

    $sessionCart = Session::get(config('lunar.cart_session.session_key'));

    expect($sessionCart)->toBeNull();
    expect($cart)->toBeNull();

    actingAs(
        $user = User::factory()->create()
    );

    $userCart = Cart::factory()->create([
        'user_id' => $user->id,
    ]);

    $cart = CartSession::current();
    $sessionCart = Session::get(config('lunar.cart_session.session_key'));

    expect($cart)->not->toBeNull();
    expect($cart->id)->toBe($userCart->id);
    expect($sessionCart)->not->toBeNull();
    expect($sessionCart)->toEqual($cart->id);

});

test('can forget a cart and soft delete it', function () {
    Currency::factory()->create([
        'default' => true,
    ]);

    Channel::factory()->create([
        'default' => true,
    ]);

    Config::set('lunar.cart_session.auto_create', true);

    $cart = CartSession::current();

    $shipping = CartAddress::factory()->create([
        'cart_id' => $cart->id,
        'type' => 'shipping',
    ]);

    $billing = CartAddress::factory()->create([
        'cart_id' => $cart->id,
        'type' => 'billing',
    ]);

    $cart->setShippingAddress($shipping);
    $cart->setBillingAddress($billing);

    $sessionCart = Session::get(config('lunar.cart_session.session_key'));

    expect($sessionCart)
        ->not
        ->toBeNull()
        ->and($sessionCart)
        ->toEqual($cart->id);

    CartSession::forget();

    expect(
        Session::get(config('lunar.cart_session.session_key'))
    )
        ->toBeNull()
        ->and($cart->refresh()->deleted_at)
        ->not
        ->toBeNull();

});

test('can forget a cart an optionally prevent soft deleting', function () {
    Currency::factory()->create([
        'default' => true,
    ]);

    Channel::factory()->create([
        'default' => true,
    ]);

    Config::set('lunar.cart_session.auto_create', true);

    $cart = CartSession::current();

    $shipping = CartAddress::factory()->create([
        'cart_id' => $cart->id,
        'type' => 'shipping',
    ]);

    $billing = CartAddress::factory()->create([
        'cart_id' => $cart->id,
        'type' => 'billing',
    ]);

    $cart->setShippingAddress($shipping);
    $cart->setBillingAddress($billing);

    $sessionCart = Session::get(config('lunar.cart_session.session_key'));

    expect($sessionCart)
        ->not
        ->toBeNull()
        ->and($sessionCart)
        ->toEqual($cart->id);

    CartSession::forget(delete: false);

    expect(
        Session::get(config('lunar.cart_session.session_key'))
    )
        ->toBeNull()
        ->and($cart->refresh()->deleted_at)
        ->toBeNull();

});

test('can set shipping estimate meta', function () {
    CartSession::estimateShippingUsing([
        'postcode' => 'NP1 1TX',
    ]);

    $meta = CartSession::getShippingEstimateMeta();
    expect($meta)->toBeArray();
    expect($meta['postcode'])->toEqual('NP1 1TX');
});

test('can return new instance when current cart has completed order', function () {
    Currency::factory()->create([
        'default' => true,
    ]);

    Channel::factory()->create([
        'default' => true,
    ]);

    Config::set('lunar.cart_session.auto_create', true);
    Config::set('lunar.cart_session.allow_multiple_orders_per_cart', false);

    $cart = CartSession::current();

    $shipping = CartAddress::factory()->create([
        'cart_id' => $cart->id,
        'type' => 'shipping',
    ]);

    $billing = CartAddress::factory()->create([
        'cart_id' => $cart->id,
        'type' => 'billing',
    ]);

    $cart->setShippingAddress($shipping);
    $cart->setBillingAddress($billing);

    $sessionCart = Session::get(config('lunar.cart_session.session_key'));

    expect($sessionCart)->not->toBeNull();
    expect($sessionCart)->toEqual($cart->id);

    $order = CartSession::createOrder(
        forget: false
    );

    expect($order)
        ->toBeInstanceOf(Order::class)
        ->and($cart->id)
        ->toEqual($order->cart_id)
        ->and(Session::get(config('lunar.cart_session.session_key')))
        ->toEqual($cart->id);

    $order->update([
        'placed_at' => now(),
    ]);

    // No manual calculate(): the replacement cart must come back already
    // calculated, or consumers projecting the current cart right after an
    // order completes hit null Money accessors.
    $cart = CartSession::current();

    expect($order->cart_id)->not->toBe($cart->id)
        ->and($cart->subTotal->value)->toBe(0)
        ->and(Session::get(config('lunar.cart_session.session_key')))
        ->toBe($cart->id);

    assertDatabaseMissing(Order::class, [
        'cart_id' => $cart->id,
    ]);
});

test('user cart lookup is scoped to current channel', function () {
    $manager = app(CartSessionManager::class);

    Currency::factory()->create([
        'default' => true,
    ]);

    $channelA = Channel::factory()->create([
        'default' => true,
    ]);

    $channelB = Channel::factory()->create([
        'default' => false,
    ]);

    $user = User::factory()->create();

    $cartA = Cart::factory()->create([
        'user_id' => $user->id,
        'channel_id' => $channelA->id,
    ]);

    $cartB = Cart::factory()->create([
        'user_id' => $user->id,
        'channel_id' => $channelB->id,
    ]);

    actingAs($user);

    Config::set('lunar.cart_session.auto_create', false);

    $currentCart = $manager->current();

    expect($currentCart)->not->toBeNull()
        ->and($currentCart->id)->toBe($cartA->id);

    $manager->setChannel($channelB);

    $currentCartB = $manager->current();

    expect($currentCartB)->not->toBeNull()
        ->and($currentCartB->id)->toBe($cartB->id);
});

test('changing channel forgets session cart when channel differs', function () {
    $manager = app(CartSessionManager::class);

    Currency::factory()->create([
        'default' => true,
    ]);

    $channelA = Channel::factory()->create([
        'default' => true,
    ]);

    $channelB = Channel::factory()->create([
        'default' => false,
    ]);

    Config::set('lunar.cart_session.auto_create', true);

    $cartA = $manager->current();

    expect($cartA->channel_id)->toBe($channelA->id);

    $manager->setChannel($channelB);

    $cartB = $manager->current();

    expect($cartB->id)->not->toBe($cartA->id)
        ->and($cartB->channel_id)->toBe($channelB->id)
        ->and($cartA->refresh()->channel_id)->toBe($channelA->id);
});

test('session cart resolved on a fresh manager is ignored when it belongs to another channel', function () {
    Currency::factory()->create([
        'default' => true,
    ]);

    $channelA = Channel::factory()->create([
        'default' => true,
    ]);

    $channelB = Channel::factory()->create([
        'default' => false,
    ]);

    $cartA = Cart::factory()->create([
        'channel_id' => $channelA->id,
    ]);

    // Simulate a session that already holds a channel A cart id, as would
    // happen on a real request: no cart has been loaded into memory yet.
    Session::put(config('lunar.cart_session.session_key'), $cartA->id);

    Config::set('lunar.cart_session.auto_create', false);

    // A fresh manager instance, mirroring how the container builds one per
    // request: $this->cart starts out null, so setChannel() only sets the channel.
    $manager = app(CartSessionManager::class);
    $manager->setChannel($channelB);

    $resolved = $manager->current();

    expect($resolved)->toBeNull();

    expect(Session::get(config('lunar.cart_session.session_key')))->toBeNull();
});

test('a cart created on the default region channel is kept on the next request', function () {
    $currency = Currency::factory()->create(['default' => true]);
    Channel::factory()->create(['default' => true]);
    $regionChannel = Channel::factory()->create(['default' => false]);

    Region::factory()->create([
        'default' => true,
        'channel_id' => $regionChannel->id,
        'currency_id' => $currency->id,
    ]);

    Config::set('lunar.cart_session.auto_create', true);

    $cart = app(CartSessionManager::class)->current();

    expect($cart->channel_id)->toBe($regionChannel->id)
        ->and(app(CartSessionManager::class)->current()->id)->toBe($cart->id);
});
