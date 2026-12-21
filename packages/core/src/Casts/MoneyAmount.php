<?php

namespace Lunar\Core\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Lunar\Core\Exceptions\InvalidMoneyAmountException;

/**
 * A money column holding a whole number of the currency's smallest unit.
 *
 * Laravel's `integer` cast only applies on read, so a decimal written to the
 * column reached the database, which rounded or truncated it. A fractional
 * value is refused instead, because a bare number can't be converted without
 * guessing whether it is in minor or major units.
 */
class MoneyAmount implements CastsAttributes
{
    /**
     * @param  Model  $model
     */
    public function get($model, string $key, mixed $value, array $attributes): ?int
    {
        return is_null($value) ? null : (int) $value;
    }

    /**
     * @param  Model  $model
     *
     * @throws InvalidMoneyAmountException
     */
    public function set($model, string $key, mixed $value, array $attributes): ?int
    {
        if (is_null($value) || is_int($value)) {
            return $value;
        }

        // Float arithmetic can land a hair off the whole number it means:
        // 19.99 * 100 is 1998.9999999999998. That is rounded, not refused.
        if (! is_numeric($value) || abs((float) $value - round((float) $value)) >= 1e-6) {
            throw new InvalidMoneyAmountException(
                "{$key} must be a whole number of the currency's smallest unit, got ".var_export($value, true)
            );
        }

        return (int) round((float) $value);
    }
}
