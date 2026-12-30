<?php

namespace Tests;

use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\ValidatesWhenResolved;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Providers\FormRequestServiceProvider;
use LPhilippo\CastableFormRequest\ServiceProvider;
use PHPUnit\Framework\TestCase as BaseTestCase;

class ServiceProviderTest extends BaseTestCase
{
    protected function tearDown(): void
    {
        Container::setInstance(null);

        parent::tearDown();
    }

    /**
     * Laravel validates resolved form requests itself, so doing it again would run every rule twice.
     */
    public function testValidatesOnceInLaravel()
    {
        $app = new Application();
        $app->register(ServiceProvider::class);
        $app->register(FormRequestServiceProvider::class);
        $app->boot();

        $this->assertSame(1, $app->make(CountingRequest::class)->validations);
    }

    public function testValidatesInLaravelWithoutItsFormRequestProvider()
    {
        $app = new Application();
        $app->register(ServiceProvider::class);
        $app->boot();

        $this->assertSame(1, $app->make(CountingRequest::class)->validations);
    }

    /**
     * Lumen is a plain container, without support for form requests.
     */
    public function testValidatesInLumen()
    {
        $app = new Container();
        (new ServiceProvider($app))->boot();

        $this->assertSame(1, $app->make(CountingRequest::class)->validations);
    }
}

class CountingRequest implements ValidatesWhenResolved
{
    public $validations = 0;

    public function validateResolved()
    {
        $this->validations++;
    }
}
