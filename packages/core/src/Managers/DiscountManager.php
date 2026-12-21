<?php

namespace Lunar\Managers;

use Illuminate\Support\Collection;
use InvalidArgumentException;
use Lunar\Base\DataTransferObjects\CartDiscount;
use Lunar\Base\DiscountManagerInterface;
use Lunar\Base\DiscountTypeRegistry;
use Lunar\Base\Validation\CouponValidator;
use Lunar\DiscountTypes\AmountOff;
use Lunar\DiscountTypes\BuyXGetY;
use Lunar\Models\Cart;
use Lunar\Models\Channel;
use Lunar\Models\Contracts\Cart as CartContract;
use Lunar\Models\Contracts\Channel as ChannelContract;
use Lunar\Models\Contracts\CustomerGroup as CustomerGroupContract;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Discount;

class DiscountManager implements DiscountManagerInterface
{
    /**
     * The current channels.
     *
     * @var null|Collection<Channel>
     */
    protected ?Collection $channels = null;

    /**
     * The current customer groups
     *
     * @var null|Collection<CustomerGroup>
     */
    protected ?Collection $customerGroups = null;

    /**
     * The available discounts
     */
    protected ?Collection $discounts = null;

    /**
     * Identifies the cart state $discounts was built from.
     */
    protected ?string $discountsKey = null;

    /**
     * The available discount types
     *
     * @var array
     */
    protected $types = [
        AmountOff::class,
        BuyXGetY::class,
    ];

    /**
     * The applied discounts.
     */
    protected Collection $applied;

    /**
     * Instantiate the class.
     */
    public function __construct()
    {
        $this->applied = collect();
        $this->channels = collect();
        $this->customerGroups = collect();
    }

    /**
     * Set a single channel or a collection.
     */
    public function channel(ChannelContract|iterable $channel): self
    {
        $channels = collect(
            ! is_iterable($channel) ? [$channel] : $channel
        );

        if ($nonChannel = $channels->filter(fn ($channel) => ! $channel instanceof ChannelContract)->first()) {
            throw new InvalidArgumentException(
                __('lunar::exceptions.discounts.invalid_type', [
                    'expected' => ChannelContract::class,
                    'actual' => $nonChannel->getMorphClass(),
                ])
            );
        }

        $this->channels = $channels;

        return $this;
    }

    /**
     * Set a single customer group or a collection.
     */
    public function customerGroup(CustomerGroupContract|iterable $customerGroups): self
    {
        $customerGroups = collect(
            ! is_iterable($customerGroups) ? [$customerGroups] : $customerGroups
        );

        if ($nonGroup = $customerGroups->filter(fn ($channel) => ! $channel instanceof CustomerGroupContract)->first()) {
            throw new InvalidArgumentException(
                __('lunar::exceptions.discounts.invalid_type', [
                    'expected' => CustomerGroupContract::class,
                    'actual' => $nonGroup->getMorphClass(),
                ])
            );
        }
        $this->customerGroups = $customerGroups;

        return $this;
    }

    /**
     * Return the applied channels.
     */
    public function getChannels(): Collection
    {
        return $this->channels;
    }

    /**
     * Returns the available discounts.
     */
    public function getDiscounts(?CartContract $cart = null): Collection
    {
        // Resolve the groups and channels for this call without storing them,
        // so one cart's customer groups are not applied to the next cart.
        $channels = $this->channels;

        if ($channels->isEmpty() && $defaultChannel = Channel::getDefault()) {
            $channels = collect([$defaultChannel]);
        }

        $customerGroups = $this->customerGroups;

        if ($cart && $cartCustomerGroups = $cart->customer?->customerGroups) {
            $customerGroups = $cartCustomerGroups;
        }

        if ($customerGroups->isEmpty() && $defaultGroup = CustomerGroup::getDefault()) {
            $customerGroups = collect([$defaultGroup]);
        }

        /** @var Cart $cart */
        return Discount::active()
            ->usable($cart?->consumedDiscountIds() ?? [])
            ->channel($channels)
            ->customerGroup($customerGroups)
            ->with([
                'discountables',
            ])
            ->when(
                $cart,
                function ($query, $value) {
                    return $query->where(function ($query) use ($value) {

                        return $query->where(fn ($query) => $query->products(
                            $value->lines->pluck('purchasable.product_id')->filter()->values(),
                            ['condition', 'limitation']
                        )
                        )
                            ->orWhere(fn ($query) => $query->productVariants(
                                $value->lines->pluck('purchasable.id')->filter()->values(),
                                ['condition', 'limitation']
                            )
                            )
                            ->orWhere(fn ($query) => $query->collections(
                                $value->lines->map(fn ($line) => $line->purchasable?->product?->collections?->pluck('id'))->flatten()->filter()->values(),
                                ['condition']
                            )
                            )
                            ->orWhere(fn ($query) => $query->brands(
                                $value->lines->map(fn ($line) => $line->purchasable?->product?->brand_id)->flatten()->filter()->values(),
                                ['condition']
                            )
                            );
                    });
                }
            )
            ->when(
                $cart?->coupon_code,
                function ($query, $value) {
                    return $query->where(function ($query) use ($value) {
                        $query->where('coupon', $value)
                            ->orWhereNull('coupon')
                            ->orWhere('coupon', '');
                    });
                },
                fn ($query, $value) => $query->whereNull('coupon')->orWhere('coupon', '')
            )->orderBy('priority', 'desc')
            ->orderBy('id')
            ->get();
    }

    /**
     * Return the applied customer groups.
     */
    public function getCustomerGroups(): Collection
    {
        return $this->customerGroups;
    }

    public function addType($classname): self
    {
        app(DiscountTypeRegistry::class)->add($classname);

        return $this;
    }

    public function getTypes(): Collection
    {
        return collect($this->types)->merge(
            app(DiscountTypeRegistry::class)->getTypes()
        )->map(function ($class) {
            return app($class);
        });
    }

    public function addApplied(CartDiscount $cartDiscount): self
    {
        $this->applied->push($cartDiscount);

        return $this;
    }

    public function getApplied(): Collection
    {
        return $this->applied;
    }

    public function apply(CartContract $cart): CartContract
    {
        $key = $this->getDiscountsCacheKey($cart);

        if ($this->discounts === null || $this->discountsKey !== $key) {
            $this->discounts = $this->getDiscounts($cart);
            $this->discountsKey = $key;
        }

        foreach ($this->discounts as $discount) {
            $cart = $discount->getType()->apply($cart);

            $wasApplied = (bool) $cart->discounts?->contains(
                fn ($applied) => $applied->discount->is($discount)
            );

            if ($wasApplied && $discount->stop) {
                break;
            }
        }

        return $cart;
    }

    /**
     * Build the cache key for the memoised discounts.
     *
     * getDiscounts() filters on the cart's coupon code and on the purchasables
     * in its lines, so a set built for one cart state is not valid for another.
     */
    protected function getDiscountsCacheKey(CartContract $cart): string
    {
        return implode('|', [
            $cart->id,
            $cart->coupon_code ?? '',
            $cart->customer_id ?? '',
            $this->customerGroups->pluck('id')->sort()->implode(','),
            $this->channels->pluck('id')->sort()->implode(','),
            $cart->lines->map(fn ($line) => $line->purchasable_type.':'.$line->purchasable_id)->sort()->implode(','),
        ]);
    }

    public function resetDiscounts(): self
    {
        $this->discounts = null;
        $this->discountsKey = null;

        return $this;
    }

    public function validateCoupon(string $coupon): bool
    {
        return app(
            config('lunar.discounts.coupon_validator', CouponValidator::class)
        )->validate($coupon);
    }
}
