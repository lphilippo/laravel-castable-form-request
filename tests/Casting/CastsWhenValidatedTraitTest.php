<?php

namespace Tests\Casting;

use Carbon\Carbon;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use LPhilippo\CastableFormRequest\Http\Requests\FormRequest;
use PHPUnit\Framework\TestCase as BaseTestCase;

class CastsWhenValidatedTraitTest extends BaseTestCase
{
    public function testSanitisedReturnsCastedValidatedData()
    {
        $request = $this->validatedRequest([
            'id' => '1',
            'items' => [['at' => '31/12/2026 10:00', 'secret' => 'x']],
            'unknown' => 'x',
        ]);

        $sanitised = $request->sanitised();

        $this->assertSame(['id', 'items'], array_keys($sanitised));
        $this->assertSame(1, $sanitised['id']);
        $this->assertSame(['at'], array_keys($sanitised['items'][0]));
        $this->assertInstanceOf(Carbon::class, $sanitised['items'][0]['at']);
        $this->assertSame('2026-12-31 10:00', $sanitised['items'][0]['at']->format('Y-m-d H:i'));
        $this->assertSame('1', $request->validated()['id']);
    }

    public function testSanitisedWithKeyAndDefault()
    {
        $request = $this->validatedRequest(['id' => '1']);

        $this->assertSame(1, $request->sanitised('id'));
        $this->assertSame('fallback', $request->sanitised('missing', 'fallback'));
    }

    private function validatedRequest(array $data): FormRequest
    {
        $request = new class($data) extends FormRequest {
            protected $dateFormat = 'd/m/Y H:i';

            public function casts()
            {
                return ['id' => 'integer', 'items.*.at' => 'datetime'];
            }
        };

        $validator = (new Factory(new Translator(new ArrayLoader(), 'en')))->make($data, [
            'id' => 'integer',
            'items.*.at' => 'date_format:d/m/Y H:i',
        ]);

        return $request->setValidator($validator);
    }
}
