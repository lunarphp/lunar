<?php

namespace Lunar\Actions\Carts;

use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Lunar\Actions\AbstractAction;
use Lunar\Exceptions\Carts\DiscountUsageLimitReachedException;
use Lunar\Exceptions\DisallowMultipleCartOrdersException;
use Lunar\Facades\DB;
use Lunar\Jobs\Orders\MarkAsNewCustomer;
use Lunar\Models\Cart;
use Lunar\Models\Contracts\Cart as CartContract;
use Lunar\Models\Contracts\Discount as DiscountContract;
use Lunar\Models\Contracts\Order as OrderContract;
use Lunar\Models\Discount;
use Lunar\Models\Order;

final class CreateOrder extends AbstractAction
{
    /**
     * Execute the action.
     */
    public function execute(
        CartContract $cart,
        bool $allowMultipleOrders = false,
        ?int $orderIdToUpdate = null
    ): self {
        $this->passThrough = DB::transaction(function () use ($cart, $allowMultipleOrders, $orderIdToUpdate) {
            /** @var Cart $cart */
            // Lock before any other read: under MySQL's REPEATABLE READ the
            // first read fixes the snapshot, and the per-user count below must
            // see uses committed by checkouts that held these locks before us.
            $lockedDiscounts = $this->lockDiscounts($cart);

            /** @var Order $order */
            $order = $cart->draftOrder($orderIdToUpdate)->first() ?: App::make(OrderContract::class);

            // Read before the creation pipeline runs: MapDiscountBreakdown
            // rewrites the order's breakdown, so afterwards every discount would
            // look as though it had already been consumed.
            $alreadyConsumed = $cart->consumedDiscountIds();

            if ($cart->hasCompletedOrders() && ! $allowMultipleOrders) {
                throw new DisallowMultipleCartOrdersException;
            }

            // The cart was priced before this transaction, so another checkout
            // may have spent the last use since.
            $cart->discounts?->each(function ($discount) use ($cart, $alreadyConsumed, $lockedDiscounts) {
                if ($alreadyConsumed->contains($discount->discount->id)) {
                    return;
                }

                $this->ensureDiscountIsUsable($cart, $lockedDiscounts->get($discount->discount->id));
            });

            $order->fill([
                'cart_id' => $cart->id,
                'fingerprint' => $cart->fingerprint(),
            ]);

            $order = app(Pipeline::class)
                ->send($order)
                ->through(
                    config('lunar.orders.pipelines.creation', [])
                )->thenReturn(function ($order) {
                    return $order;
                });

            // Creating the order again for the same cart - a declined card and a
            // retry - must not consume a second use of the same discount.
            $cart->discounts?->each(function ($discount) use ($cart, $alreadyConsumed, $lockedDiscounts) {
                if ($alreadyConsumed->contains($discount->discount->id)) {
                    return;
                }

                // Count on from the locked row, not the copy loaded when the
                // cart was priced, or concurrent checkouts overwrite each other.
                $discount->discount->uses = $lockedDiscounts->get($discount->discount->id)->uses;

                $discount->markAsUsed($cart)->discount->save();
            });

            // The breakdown has been rewritten, so anything still holding this
            // cart must not read a set memoised before the order existed.
            $cart->forgetConsumedDiscountIds();

            $cart->save();

            MarkAsNewCustomer::dispatch($order->id);

            $order->refresh();

            return $order;
        });

        return $this;
    }

    /**
     * Lock the rows of the discounts on the cart, in id order so two carts
     * sharing several discounts cannot deadlock.
     */
    private function lockDiscounts(CartContract $cart): Collection
    {
        /** @var Cart $cart */
        $ids = collect($cart->discounts)->map(fn ($discount) => $discount->discount->id)->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return Discount::modelClass()::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * Throw when the locked discount has no use left for this cart.
     */
    private function ensureDiscountIsUsable(CartContract $cart, DiscountContract $discount): void
    {
        /** @var Cart $cart */
        /** @var Discount $discount */
        $exhausted = $discount->max_uses && $discount->uses >= $discount->max_uses;

        if (! $exhausted && $discount->max_uses_per_user) {
            $exhausted = ! $cart->user || $discount->users()
                ->whereUserId($cart->user->getKey())
                ->count() >= $discount->max_uses_per_user;
        }

        if ($exhausted) {
            throw new DiscountUsageLimitReachedException($discount);
        }
    }
}
