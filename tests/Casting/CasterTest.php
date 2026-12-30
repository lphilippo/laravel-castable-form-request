<?php

namespace Tests\Casting;

use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use LPhilippo\CastableFormRequest\Casting\Caster;
use PHPUnit\Framework\TestCase as BaseTestCase;

class CasterTest extends BaseTestCase
{
    public function testCastingOfInteger()
    {
        $caster = new Caster([
            'key' => 'integer',
        ]);

        $this->assertSame($caster->cast([
            'key' => '1',
        ]), [
            'key' => 1,
        ]);
    }

    public function testCastingOfDatetime()
    {
        $caster = new Caster([
            'key' => 'datetime',
        ]);

        $this->assertInstanceOf(Carbon::class, $caster->cast([
            'key' => '2020-01-01',
        ])['key']);
    }

    public function testCastingOnly()
    {
        $caster = new Caster([
            'key' => 'integer',
        ]);

        $this->assertSame($caster->cast([
            'key' => '1',
        ]), [
            'key' => 1,
        ]);
    }

    public function testCastingAssocOnly()
    {
        $caster = new Caster([
            'array.*' => 'integer',
        ]);

        $this->assertSame($caster->cast([
            'array' => [
                'key' => '1',
            ],
        ]), [
            'array' => [
                'key' => 1,
            ],
        ]);
    }

    public function testCastingOfListItems()
    {
        $caster = new Caster([
            'items.*.amount' => 'integer',
            'items.*.active' => 'boolean',
            'tags.*' => 'string',
        ]);

        $this->assertSame([
            'items' => [
                ['amount' => 1, 'active' => true, 'name' => '1'],
                ['amount' => null],
                [],
            ],
            'tags' => ['1', '2'],
            'other' => '1',
        ], $caster->cast([
            'items' => [
                ['amount' => '1', 'active' => '1', 'name' => '1'],
                ['amount' => null],
                [],
            ],
            'tags' => [1, 2],
            'other' => '1',
        ]));
    }

    public function testCastingOfNestedLists()
    {
        $caster = new Caster([
            'orders.*.lines.*.amount' => 'integer',
            'orders.*.customer.id' => 'integer',
        ]);

        $this->assertSame([
            'orders' => [
                ['lines' => [['amount' => 1], ['amount' => 2]], 'customer' => ['id' => 3]],
                ['lines' => [], 'customer' => ['id' => 4]],
            ],
        ], $caster->cast([
            'orders' => [
                ['lines' => [['amount' => '1'], ['amount' => '2']], 'customer' => ['id' => '3']],
                ['lines' => [], 'customer' => ['id' => '4']],
            ],
        ]));
    }

    public function testCastingOfRootList()
    {
        $caster = new Caster([
            'matrix.*.*' => 'integer',
        ]);

        $this->assertSame(
            ['matrix' => [[1, 2], [3]]],
            $caster->cast(['matrix' => [['1', '2'], ['3']]])
        );
    }

    /**
     * Class casts are cached per key by Eloquent, so items may not share a key within one caster.
     */
    public function testCastingOfListItemsToClassKeepsItemsApart()
    {
        $caster = new Caster([
            'items.*.value' => UppercaseCast::class,
        ]);

        $values = array_map(function (array $item) {
            return $item['value']->value;
        }, $caster->cast([
            'items' => [['value' => 'a'], ['value' => 'b']],
        ])['items']);

        $this->assertSame(['A', 'B'], $values);
    }

    public function testCastingOfNestedDatetimeWithDefaultFormat()
    {
        $caster = new Caster([
            'at' => 'datetime',
            'items.*.at' => 'datetime',
            'period.from' => 'datetime',
        ]);

        $result = $caster->cast([
            'at' => '2026-12-31 10:00:00',
            'items' => [['at' => '2026-12-31 11:00:00']],
            'period' => ['from' => '2026-12-31 12:00:00'],
        ]);

        $this->assertSame('2026-12-31 10:00:00', $result['at']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-31 11:00:00', $result['items'][0]['at']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-31 12:00:00', $result['period']['from']->format('Y-m-d H:i:s'));
    }

    public function testCastingOfNestedDatetimeWithCustomFormat()
    {
        $caster = (new Caster([
            'orders.*.lines.*.at' => 'datetime',
            'period.from' => 'datetime',
        ]))->setDateFormat('d/m/Y H:i');

        $result = $caster->cast([
            'orders' => [['lines' => [['at' => '31/12/2026 10:00']]]],
            'period' => ['from' => '31/12/2026 11:00'],
        ]);

        $this->assertSame('2026-12-31 10:00', $result['orders'][0]['lines'][0]['at']->format('Y-m-d H:i'));
        $this->assertSame('2026-12-31 11:00', $result['period']['from']->format('Y-m-d H:i'));
    }

    public function testCastingOfMissingAndEmptyArrays()
    {
        $caster = new Caster([
            'missing.*.id' => 'integer',
            'null.*.id' => 'integer',
            'empty.*.id' => 'integer',
        ]);

        $this->assertSame(
            ['null' => [], 'empty' => []],
            $caster->cast(['null' => null, 'empty' => []])
        );
    }

    public function testCastingWithSpecificKeyAfterWildcard()
    {
        $caster = new Caster([
            'map.*' => 'integer',
            'map.code' => 'string',
        ]);

        $this->assertSame(
            ['map' => ['code' => '1', 'other' => 2]],
            $caster->cast(['map' => ['code' => '1', 'other' => '2']])
        );
    }

    public function testCasterCanBeReused()
    {
        $caster = new Caster(['*' => 'integer']);

        $caster->cast(['a' => '1']);

        $this->assertSame(['b' => 2], $caster->cast(['b' => '2']));
    }

    /**
     * The time per item must not depend on the number of items.
     */
    public function testCastingOfLargeListScalesLinearly()
    {
        $this->assertScalesLinearly(function (int $size) {
            return array_fill(0, $size, ['amount' => '1', 'expected' => '2']);
        });
    }

    public function testCastingOfLargeMapScalesLinearly()
    {
        $this->assertScalesLinearly(function (int $size) {
            $map = [];

            for ($i = 0; $i < $size; $i++) {
                $map['key' . $i] = ['amount' => '1', 'expected' => '2'];
            }

            return $map;
        });
    }

    private function assertScalesLinearly(callable $items)
    {
        $duration = function (int $size) use ($items) {
            $data = ['items' => $items($size)];
            $durations = [];

            // The fastest of a few runs, as other processes can only make a run slower.
            for ($run = 0; $run < 3; $run++) {
                $caster = new Caster(['items.*.amount' => 'integer', 'items.*.expected' => 'integer']);
                $start = hrtime(true);
                $caster->cast($data);
                $durations[] = hrtime(true) - $start;
            }

            return min($durations);
        };

        // Ten times the items: about 10 times the work when linear, about 100 times when quadratic.
        $this->assertLessThan(30, $duration(5000) / $duration(500));
    }
}

class UppercaseCast implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes)
    {
        return (object) ['value' => strtoupper($value)];
    }

    public function set($model, string $key, $value, array $attributes)
    {
        return $value;
    }
}
