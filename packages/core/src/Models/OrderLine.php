<?php

namespace Lunar\Core\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Lunar\Core\Casts\MoneyAmount;
use Lunar\Core\Casts\TaxBreakdown;
use Lunar\Core\Contracts\HasCurrency;
use Lunar\Core\Database\Factories\OrderLineFactory;
use Lunar\Core\Models\Concerns\FormatsPrices;
use Lunar\Core\Models\Concerns\HasMacros;
use Lunar\Core\Models\Concerns\HasPublicId;
use Lunar\Core\Models\Concerns\LogsActivity;
use Lunar\Core\Pricing\PriceFormatterInterface;

/**
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property ?int $parent_line_id
 * @property string $purchasable_type
 * @property int $purchasable_id
 * @property string $type
 * @property bool $requires_shipping
 * @property bool $requires_fulfilment
 * @property ?string $fulfilment_method
 * @property string $description
 * @property ?string $option
 * @property string $identifier
 * @property int $unit_price
 * @property int $unit_quantity
 * @property int $quantity
 * @property int $sub_total
 * @property int $discount_total
 * @property array $tax_breakdown
 * @property ?int $added_by_discount_id
 * @property int $tax_total
 * @property int $total
 * @property int $refunded_quantity
 * @property ?string $notes
 * @property ?array $meta
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 */
class OrderLine extends Base implements HasCurrency
{
    use FormatsPrices;
    use HasFactory;
    use HasMacros;
    use HasPublicId;
    use LogsActivity;

    /**
     * Return a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return OrderLineFactory::new();
    }

    /**
     * Define which attributes should be
     * protected from mass assignment.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'requires_shipping' => 'boolean',
        'requires_fulfilment' => 'boolean',
        'unit_quantity' => 'integer',
        'quantity' => 'integer',
        'meta' => AsArrayObject::class,
        'tax_breakdown' => TaxBreakdown::class,
        'unit_price' => MoneyAmount::class,
        'sub_total' => MoneyAmount::class,
        'tax_total' => MoneyAmount::class,
        'discount_total' => MoneyAmount::class,
        'total' => MoneyAmount::class,
        'refunded_quantity' => 'integer',
    ];

    public function resolveCurrency(): Currency
    {
        $this->loadMissing('order.currency');

        return $this->order?->currency ?? Currency::getDefault();
    }

    /**
     * Format the given money column divided by the line's `unit_quantity`. A line
     * stores the pack price, so `unitFormat('unit_price')` is the per-single-unit price.
     */
    public function unitFormat(string $field, ?string $locale = null, ?int $decimalPlaces = null, bool $trimTrailingZeros = true): ?string
    {
        $value = $this->getAttribute($field);

        if ($value === null) {
            return null;
        }

        return app(PriceFormatterInterface::class, [
            'value' => (int) $value,
            'currency' => $this->resolveCurrency(),
            'unitQty' => max(1, (int) $this->unit_quantity),
        ])->unitFormatted($locale, decimalPlaces: $decimalPlaces, trimTrailingZeros: $trimTrailingZeros);
    }

    /**
     * Decimal form of {@see unitFormat()}.
     */
    public function unitDecimal(string $field, bool $rounding = true): ?float
    {
        $value = $this->getAttribute($field);

        if ($value === null) {
            return null;
        }

        return app(PriceFormatterInterface::class, [
            'value' => (int) $value,
            'currency' => $this->resolveCurrency(),
            'unitQty' => max(1, (int) $this->unit_quantity),
        ])->unitDecimal($rounding);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** The discount whose reward core added the cart line this came from. */
    public function addedByDiscount(): BelongsTo
    {
        return $this->belongsTo(Discount::class, 'added_by_discount_id');
    }

    /**
     * The line this one is a component of. Component lines are the parts of a
     * composite purchasable (a bundle) recorded so fulfilment and stock see them;
     * the parent holds the money.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(OrderLine::class, 'parent_line_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(OrderLine::class, 'parent_line_id')->orderBy('id');
    }

    public function isComponent(): bool
    {
        return $this->parent_line_id !== null;
    }

    /**
     * Limit the query to lines that are not components of another line.
     */
    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_line_id');
    }

    public function fulfilmentLines(): HasMany
    {
        return $this->hasMany(FulfilmentLine::class);
    }

    public function refundLines(): HasMany
    {
        return $this->hasMany(RefundLine::class);
    }

    /**
     * Quantity still available to refund — the line's quantity minus
     * whatever refund_lines have already claimed against it. Component lines
     * carry no money, so they are refunded through their parent.
     */
    public function refundableQuantity(): int
    {
        if ($this->isComponent()) {
            return 0;
        }

        return max(0, $this->quantity - $this->refunded_quantity);
    }

    /**
     * Limit the query to order lines not yet allocated to any fulfilment.
     */
    public function scopeWithoutFulfilment(Builder $query): Builder
    {
        return $query->whereDoesntHave('fulfilmentLines');
    }

    public function purchasable(): MorphTo
    {
        return $this->morphTo();
    }

    public function currency(): HasOneThrough
    {
        return $this->hasOneThrough(
            Currency::class,
            Order::class,
            'id',
            'code',
            'order_id',
            'currency_code'
        );
    }
}
