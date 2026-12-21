<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Lunar\Models\Cart;
use Lunar\Models\Discount;
use Lunar\Models\Product;
use Lunar\Models\ProductOption;
use Lunar\Tests\Core\TestCase;

use function Pest\Laravel\artisan;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;

uses(TestCase::class)->group('migrations');

test('all migrations can run rollback', function () {
    artisan('migrate');

    $migrationsList = collect(File::allFiles(
        __DIR__.'/../../../packages/core/database/migrations'
    ))->map(fn ($file) => pathinfo($file->getFilename(), PATHINFO_FILENAME));

    foreach ($migrationsList as $migration) {
        assertDatabaseHas('migrations', [
            'migration' => $migration,
        ]);
    }

    artisan('migrate:rollback');

    // Restore the schema for subsequent tests — RefreshDatabase only migrates
    // once per process on a file-backed connection.
    artisan('migrate');
});

test('migrations roll back and re-apply', function () {
    $migrationsList = collect(File::allFiles(
        __DIR__.'/../../../packages/core/database/migrations'
    ))->map(fn ($file) => pathinfo($file->getFilename(), PATHINFO_FILENAME));

    artisan('migrate');
    artisan('migrate:rollback');

    foreach ($migrationsList as $migration) {
        assertDatabaseMissing('migrations', ['migration' => $migration]);
    }

    artisan('migrate');

    foreach ($migrationsList as $migration) {
        assertDatabaseHas('migrations', ['migration' => $migration]);
    }
});

test('product_product_option unique migration removes duplicates', function () {
    $table = config('lunar.database.table_prefix').'product_product_option';

    artisan('migrate');
    // Roll back this specific migration — `--step 1` would silently target
    // whichever migration happens to be newest.
    artisan('migrate:rollback', [
        '--path' => realpath(__DIR__.'/../../../packages/core/database/migrations/2026_04_30_100000_add_unique_lunar_product_product_option.php'),
        '--realpath' => true,
    ]);

    expect(Schema::hasIndex($table, ['product_id', 'product_option_id'], 'unique'))->toBeFalse();

    [$productA, $productB] = Product::factory()->count(2)->create()->all();
    [$optionA, $optionB] = ProductOption::factory()->count(2)->create()->all();

    DB::table($table)->insert([
        ['product_id' => $productA->id, 'product_option_id' => $optionA->id, 'position' => 1],
        ['product_id' => $productA->id, 'product_option_id' => $optionA->id, 'position' => 2],
        ['product_id' => $productA->id, 'product_option_id' => $optionA->id, 'position' => 3],
        ['product_id' => $productA->id, 'product_option_id' => $optionB->id, 'position' => 1],
        ['product_id' => $productB->id, 'product_option_id' => $optionA->id, 'position' => 1],
    ]);

    $survivorId = DB::table($table)
        ->where('product_id', $productA->id)
        ->where('product_option_id', $optionA->id)
        ->min('id');

    artisan('migrate');

    expect(Schema::hasIndex($table, ['product_id', 'product_option_id'], 'unique'))->toBeTrue();

    $remainingPairs = DB::table($table)
        ->where('product_id', $productA->id)
        ->where('product_option_id', $optionA->id)
        ->pluck('id');

    expect($remainingPairs)->toHaveCount(1)
        ->and($remainingPairs->first())->toBe($survivorId);

    expect(DB::table($table)->count())->toBe(3);

    // Factory rows created here are committed (DDL inside the test breaks the
    // RefreshDatabase transaction), so explicitly clean them up to avoid
    // leaking into subsequent tests.
    DB::table($table)->delete();
    DB::table(config('lunar.database.table_prefix').'product_options')
        ->whereIn('id', [$optionA->id, $optionB->id])->delete();
    DB::table(config('lunar.database.table_prefix').'products')
        ->whereIn('id', [$productA->id, $productB->id])->delete();
    DB::table(config('lunar.database.table_prefix').'product_types')
        ->whereIn('id', [$productA->product_type_id, $productB->product_type_id])->delete();
    DB::table(config('lunar.database.table_prefix').'brands')
        ->whereIn('id', [$productA->brand_id, $productB->brand_id])->delete();
});

test('cart_line_discount migration points cart_line_id at cart_lines and removes orphans', function () {
    $prefix = config('lunar.database.table_prefix');
    $table = $prefix.'cart_line_discount';
    // down() is a no-op, so forgetting the migration is the same as rolling it back.
    $forget = fn () => DB::table('migrations')
        ->where('migration', '2026_12_21_100000_fix_cart_line_id_foreign_on_cart_line_discount_table')
        ->delete();
    $cartLineKey = fn () => collect(Schema::getForeignKeys($table))
        ->first(fn ($foreignKey) => $foreignKey['columns'] === ['cart_line_id']);

    artisan('migrate');

    // Restore the key every 1.x install has had since 2022.
    $forget();
    Schema::table($table, function (Blueprint $blueprint) use ($prefix) {
        $blueprint->dropForeign(['cart_line_id']);
        $blueprint->foreign('cart_line_id')->references('id')->on($prefix.'carts')->cascadeOnDelete();
    });

    artisan('migrate');

    expect($cartLineKey())
        ->foreign_table->toBe($prefix.'cart_lines')
        ->on_delete->toBe('cascade');

    // A failed key swap on MySQL leaves no key, and orphans from the old key
    // may still be in the table.
    $forget();
    Schema::table($table, function (Blueprint $blueprint) {
        $blueprint->dropForeign(['cart_line_id']);
    });

    $discount = Discount::factory()->create();
    $cart = Cart::factory()->create();
    [$keptId, $deletedId] = collect([1, 2])->map(fn () => DB::table($prefix.'cart_lines')->insertGetId([
        'cart_id' => $cart->id,
        'purchasable_type' => 'product_variant',
        'purchasable_id' => 1,
        'quantity' => 1,
    ]))->all();
    DB::table($prefix.'cart_lines')->where('id', $deletedId)->delete();

    DB::table($table)->insert([
        ['cart_line_id' => $keptId, 'discount_id' => $discount->id],
        ['cart_line_id' => $deletedId, 'discount_id' => $discount->id],
    ]);

    artisan('migrate');

    expect($cartLineKey())->foreign_table->toBe($prefix.'cart_lines')
        ->and(DB::table($table)->pluck('cart_line_id')->all())->toBe([$keptId]);

    // Rows created here are committed, so clean them up for later tests.
    DB::table($table)->delete();
    DB::table($prefix.'cart_lines')->where('id', $keptId)->delete();
    DB::table($prefix.'carts')->where('id', $cart->id)->delete();
    DB::table($prefix.'currencies')->where('id', $cart->currency_id)->delete();
    DB::table($prefix.'channels')->where('id', $cart->channel_id)->delete();
    DB::table($prefix.'discounts')->where('id', $discount->id)->delete();
});
