<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\ComparesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use UnexpectedValueException;

/**
 * A jsonb column as a PHP array, compared by its content.
 *
 * PostgreSQL keeps the keys of a jsonb object in an order of its own, not in
 * the order they were written. Laravel's array cast compares with ===, which
 * looks at that order: a model would see a change in every jsonb object it
 * saves again, and touch updated_at. This cast compares objects by their keys
 * and values, and lists by their order.
 *
 * @implements CastsAttributes<array<array-key, mixed>, array<array-key, mixed>>
 */
final class Jsonb implements CastsAttributes, ComparesCastableAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     * @return array<array-key, mixed>|null
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        return $value === null ? null : self::decode($value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        // 1.0 stays 1.0: written as 1 it would come back as an int, and differ.
        return $value === null
            ? null
            : json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Eloquent gives the two values as stored: JSON text.
     */
    public function compare(Model $model, string $key, mixed $firstValue, mixed $secondValue): bool
    {
        if ($firstValue === null || $secondValue === null) {
            return $firstValue === $secondValue;
        }

        return self::sortKeys(self::decode($firstValue)) === self::sortKeys(self::decode($secondValue));
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function decode(mixed $json): array
    {
        $value = json_decode(is_string($json) ? $json : '', true, flags: JSON_THROW_ON_ERROR);

        return is_array($value)
            ? $value
            : throw new UnexpectedValueException('A jsonb column of this model holds an object or a list.');
    }

    /** The keys of every object sorted, at every depth; lists keep their order. */
    private static function sortKeys(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $value = array_map(self::sortKeys(...), $value);
        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return $value;
    }
}
