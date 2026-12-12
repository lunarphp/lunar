<?php

namespace Lunar\Core\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Lunar\Core\Contracts\Actions\Products\ResolvesInventory;
use Lunar\Core\Contracts\HasThumbnailImage;
use Lunar\Core\Contracts\Purchasable;
use Lunar\Core\Contracts\TracksStock;
use Lunar\Core\Database\Factories\ProductVariantFactory;
use Lunar\Core\Models\Concerns\HasAttributeData;
use Lunar\Core\Models\Concerns\HasDimensions;
use Lunar\Core\Models\Concerns\HasMacros;
use Lunar\Core\Models\Concerns\HasPrices;
use Lunar\Core\Models\Concerns\HasPublicId;
use Lunar\Core\Models\Concerns\HasStock;
use Lunar\Core\Models\Concerns\HasTranslations;
use Lunar\Core\Models\Concerns\InvalidatesRelatedCache;
use Lunar\Core\Models\Concerns\LogsActivity;
use Spatie\LaravelBlink\BlinkFacade as Blink;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $public_id
 * @property int $product_id
 * @property bool $enabled
 * @property int $tax_class_id
 * @property ?Collection $attribute_data
 * @property ?string $tax_ref
 * @property int $unit_quantity
 * @property int $min_quantity
 * @property int $quantity_increment
 * @property ?string $sku
 * @property ?string $gtin
 * @property ?string $mpn
 * @property ?string $ean
 * @property ?float $length_value
 * @property ?string $length_unit
 * @property ?float $width_value
 * @property ?string $width_unit
 * @property ?float $height_value
 * @property ?string $height_unit
 * @property ?float $weight_value
 * @property ?string $weight_unit
 * @property ?float $volume_value
 * @property ?string $volume_unit
 * @property bool $shippable
 * @property ?list<string> $fulfilment_methods
 * @property bool $continue_selling
 * @property bool $sell_against_incoming
 * @property int $stock_on_hand
 * @property int $stock_incoming
 * @property int $stock_committed
 * @property int $stock_reserved
 * @property int $stock_unavailable
 * @property int $stock_available
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 */
class ProductVariant extends Base implements HasThumbnailImage, Purchasable, TracksStock
{
    use HasAttributeData;
    use HasDimensions;
    use HasFactory;
    use HasMacros;
    use HasPrices;
    use HasPublicId;
    use HasStock;
    use HasTranslations;
    use InvalidatesRelatedCache;
    use LogsActivity;

    /**
     * Define the guarded attributes.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * {@inheritDoc}
     */
    protected $casts = [
        'enabled' => 'bool',
        'shippable' => 'bool',
        'fulfilment_methods' => 'array',
        'continue_selling' => 'bool',
        'sell_against_incoming' => 'bool',
        'stock_on_hand' => 'integer',
        'stock_incoming' => 'integer',
        'stock_committed' => 'integer',
        'stock_reserved' => 'integer',
        'stock_unavailable' => 'integer',
        'stock_available' => 'integer',
    ];

    /**
     * Return a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return ProductVariantFactory::new();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * A variant's applicable attributes are the ones its product's type maps
     * onto variants (spec 0056), not the global variant-morph set.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Attribute>
     */
    public function mappedAttributes(): \Illuminate\Database\Eloquent\Collection
    {
        $this->loadMissing('product.productType');

        return $this->product->productType->variantAttributes()->orderBy('position')->get();
    }

    public function cacheInvalidationTargets(): iterable
    {
        $this->loadMissing('product');

        return [$this->product];
    }

    public function taxClass(): BelongsTo
    {
        return $this->belongsTo(TaxClass::class);
    }

    /**
     * The option values that make up this variant, in the order the product
     * lists its options (Size before Colour), then by each value's position
     * within its option. Labels such as getOption() join them in this order.
     */
    public function values(): BelongsToMany
    {
        $prefix = config('lunar.database.table_prefix');
        $pivot = "{$prefix}product_option_value_product_variant";

        $optionPosition = $this->getConnection()
            ->table("{$prefix}product_product_option as option_order")
            ->join("{$prefix}product_variants as option_order_variant", 'option_order_variant.product_id', '=', 'option_order.product_id')
            ->whereColumn('option_order_variant.id', "{$pivot}.variant_id")
            ->whereColumn('option_order.product_option_id', "{$prefix}product_option_values.product_option_id")
            ->select('option_order.position')
            ->limit(1);

        return $this->belongsToMany(
            ProductOptionValue::class,
            $pivot,
            'variant_id',
            'value_id'
        )->withTimestamps()
            ->orderBy($optionPosition)
            ->orderBy('position')
            ->orderByPivot('id');
    }

    public function getPrices(): Collection
    {
        $this->loadMissing(['prices.currency', 'prices.priceable']);

        return $this->prices;
    }

    /**
     * Return the unit quantity for the variant.
     */
    public function getUnitQuantity(): int
    {
        return $this->unit_quantity;
    }

    /**
     * Return the tax class.
     */
    public function getTaxClass(): TaxClass
    {
        return Blink::once("tax_class_{$this->tax_class_id}", function () {
            $this->loadMissing('taxClass');

            return $this->taxClass;
        });
    }

    public function getTaxReference(): ?string
    {
        return $this->tax_ref;
    }

    /**
     * {@inheritDoc}
     */
    public function getType(): string
    {
        return $this->shippable ? 'physical' : 'digital';
    }

    /**
     * {@inheritDoc}
     */
    public function isShippable(): bool
    {
        return $this->shippable;
    }

    /**
     * {@inheritDoc}
     */
    public function allowedFulfilmentMethods(): ?array
    {
        return $this->fulfilment_methods ?: null;
    }

    /**
     * A shippable variant always needs fulfilling. A variant that doesn't ship
     * needs it only when it names the methods that fulfil it, such as
     * `['digital']` for a licence key staff provision by hand; with no methods
     * there is nothing to fulfil.
     */
    public function requiresFulfilment(): bool
    {
        return $this->isShippable() || $this->allowedFulfilmentMethods() !== null;
    }

    /**
     * {@inheritDoc}
     */
    public function getDescription(): string
    {
        return $this->product->translate('name');
    }

    /**
     * {@inheritDoc}
     */
    public function getOption(): string
    {
        return $this->values->map(fn ($value) => $value->translate('name'))->join(', ');
    }

    /**
     * {@inheritDoc}
     */
    public function getOptions(): Collection
    {
        $this->loadMissing('values');

        return $this->values->map(fn ($value) => $value->translate('name'));
    }

    /**
     * {@inheritDoc}
     */
    public function getIdentifier(): string
    {
        return $this->sku;
    }

    public function images(): BelongsToMany
    {
        $prefix = config('lunar.database.table_prefix');

        return $this->belongsToMany(Media::class, "{$prefix}media_product_variant")
            ->withPivot(['primary', 'position'])
            ->orderBy('position')
            ->withTimestamps();
    }

    public function getThumbnail(): ?Media
    {
        $this->loadMissing(['images', 'product']);

        return $this->images->first(function ($media) {
            return (bool) $media->pivot?->primary;
        }) ?: $this->product->thumbnail;
    }

    public function canBeFulfilledAtQuantity(int $quantity): bool
    {
        return app(ResolvesInventory::class)->execute($this)->allows($quantity);
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('enabled', true);
    }

    public function isPurchasable(): bool
    {
        return $this->enabled
            && $this->product
            && (string) $this->product->status === 'published';
    }

    /**
     * Whether this variant appears on any historical order line. Used to gate
     * hard deletion — a variant with order history must stay so the merchant
     * can still drill into old orders (disable it instead).
     */
    public function hasOrderHistory(): bool
    {
        return OrderLine::query()
            ->where('purchasable_type', $this->getMorphClass())
            ->where('purchasable_id', $this->id)
            ->exists();
    }

    public function getTotalInventory(): int
    {
        return app(ResolvesInventory::class)->execute($this)->available;
    }

    public function getThumbnailImage(): ?string
    {
        return $this->getThumbnail()?->getUrl('small');
    }
}
