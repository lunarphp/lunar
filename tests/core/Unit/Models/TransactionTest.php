<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Exceptions\InvalidDataTypeValueException;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Order;
use Lunar\Models\Transaction;
use Lunar\Tests\Core\TestCase;

uses(TestCase::class);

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

    $this->assertDatabaseHas((new Order)->getTable(), $order->getRawOriginal());

    $this->assertDatabaseHas((new Transaction)->getTable(), $transaction->getRawOriginal());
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
    ]))->toThrow(InvalidDataTypeValueException::class);
});
