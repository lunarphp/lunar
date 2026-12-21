<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Core\Exceptions\InvalidMoneyAmountException;
use Lunar\Core\Models\Currency;
use Lunar\Core\Models\Language;
use Lunar\Core\Models\Order;
use Lunar\Core\Models\Transaction;
use Lunar\Tests\Core\TestCase;

uses(TestCase::class)->group('cross-db');

uses(RefreshDatabase::class);

beforeEach(function () {
    Language::factory()->create([
        'default' => true,
        'code' => 'en',
    ]);

    Currency::factory()->create([
        'default' => true,
        'decimal_places' => 2,
    ]);
});

test('can make transaction', function () {
    Currency::factory()->create([
        'default' => true,
    ]);

    $order = Order::factory()->create([
        'user_id' => null,
    ]);

    $transaction = Transaction::factory()->create([
        'order_id' => $order->id,
    ]);

    $this->assertDatabaseHas((new Order)->getTable(), [
        'id' => $order->id,
        'reference' => $order->reference,
    ]);

    $this->assertDatabaseHas((new Transaction)->getTable(), [
        'id' => $transaction->id,
        'order_id' => $order->id,
        'type' => $transaction->type,
    ]);
});

test('can store last four correctly', function () {
    $checks = [
        '0000',
        '0001',
        '1234',
        '1000',
        '0101',
    ];

    foreach ($checks as $check) {
        $transaction = Transaction::factory()->create([
            'last_four' => $check,
        ]);

        $this->assertDatabaseHas(
            (new Transaction)->getTable(),
            [
                'id' => $transaction->id,
                'last_four' => $check,
            ]
        );
    }
});

test('refuses an amount that is not a whole number of minor units', function () {
    $order = Order::factory()->create([
        'user_id' => null,
    ]);

    expect(fn () => Transaction::factory()->create([
        'order_id' => $order->id,
        'amount' => 12.99,
    ]))->toThrow(InvalidMoneyAmountException::class);
});
