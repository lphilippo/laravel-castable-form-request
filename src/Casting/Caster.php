<?php

namespace LPhilippo\CastableFormRequest\Casting;

use Illuminate\Database\Eloquent\Concerns\HasAttributes;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Caster
{
    use HasAttributes;

    /**
     * Constructor.
     *
     * @param array $casts
     */
    public function __construct(array $casts)
    {
        $this->casts = $this->normaliseCastings(
            $casts
        );
    }

    /**
     * We need to define this, as the standard exceptions within `hasAttributes` requires it.
     */
    public function getModel()
    {
        return $this;
    }

    /**
     * This method is unnecessary for the implementation, but required through
     * the trait of Eloquent that we're applying.
     *
     * @return bool
     */
    public function getIncrementing()
    {
        return false;
    }

    /**
     * The standard implementation falls back on the database connection, which we don't have.
     *
     * @return string
     */
    public function getDateFormat()
    {
        return $this->dateFormat ?: 'Y-m-d H:i:s';
    }

    /**
     * Casts the given data based on the defined casting rules.
     *
     * @param array $data
     *
     * @return array
     */
    public function cast(array $data)
    {
        foreach ($data as $key => $value) {
            $castTo = Arr::get($this->casts, $key);
            $isWildcard = false;

            if ($castTo === null) {
                if (Arr::first(array_keys($this->casts)) === '*') {
                    $castTo = $this->casts['*'];

                    // Add additional cast key to satisfy the underlying casts detecting.
                    $this->casts[$key] = $castTo;
                    $isWildcard = true;
                } else {
                    continue;
                }
            }

            if ($castTo === 'array') {
                $data[$key] = $this->castArray(
                    $key,
                    Arr::wrap($value)
                );
            } else {
                $data[$key] = $this->castAttribute($key, $value);
            }

            if ($isWildcard) {
                // Otherwise every key has to go through the casts of all keys before it.
                unset($this->casts[$key]);
            }
        }

        return $data;
    }

    /**
     * Normalise the casts. Make sure that any child casting, has a parent with `array` casting.
     *
     * @param array $casts
     *
     * @return array
     */
    protected function normaliseCastings($casts)
    {
        $castKeys = array_keys($casts);

        foreach ($castKeys as $castKey) {
            while ($lastDotOccurence = mb_strrpos($castKey, '.')) {
                $castKey = mb_substr($castKey, 0, $lastDotOccurence);
                if (!Arr::has($castKeys, $castKey)) {
                    $casts = array_merge([
                        $castKey => 'array',
                    ], $casts);
                }
            }
        }

        return $casts;
    }

    /**
     * Cast the array, if casting rules are defined.
     *
     * @param string $index
     * @param array $data
     *
     * @return array
     */
    protected function castArray(string $index, array $data)
    {
        $casts = [];

        // Look for all related casting keys for the array.
        foreach ($this->casts as $key => $value) {
            foreach ([$index, '*'] as $prefix) {
                if (mb_strpos($key, $prefix . '.') === 0) {
                    $casts[mb_substr($key, mb_strlen($prefix . '.'))] = $value;

                    break;
                }
            }
        }

        if (count($casts) === 0) {
            return $data;
        }

        if (Arr::isAssoc($data)) {
            return $this->nestedCaster($casts)->cast($data);
        }

        // The casts are the same for every item, so they only need to be resolved once. We have
        // to use a textual key, to keep allowing use of `hasAttributes`.
        $itemKey = 'item';
        $itemCasts = [];

        foreach ($casts as $castKey => $castValue) {
            $itemCasts[Str::replaceFirst('*', $itemKey, $castKey)] = $castValue;
        }

        // Every item needs its own caster, as `hasAttributes` caches class casts by key.
        return array_map(function ($value) use ($itemCasts, $itemKey) {
            return $this->nestedCaster($itemCasts)->cast([$itemKey => $value])[$itemKey];
        }, array_values($data));
    }

    /**
     * Create a caster for nested data, with the same date format.
     *
     * @param array $casts
     *
     * @return self
     */
    protected function nestedCaster(array $casts)
    {
        return (new self($casts))->setDateFormat($this->getDateFormat());
    }
}
