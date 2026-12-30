<?php

namespace LPhilippo\CastableFormRequest;

use Illuminate\Contracts\Validation\ValidatesWhenResolved;
use Illuminate\Foundation\Providers\FormRequestServiceProvider;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use LPhilippo\CastableFormRequest\Http\Requests\LumenFormRequest;

class ServiceProvider extends BaseServiceProvider
{
    /**
     * Bootstrap the application services.
     */
    public function boot()
    {
        // Laravel validates resolved requests itself; doing it again would run every rule twice.
        if (!$this->isValidatedByLaravel()) {
            $this->app->afterResolving(ValidatesWhenResolved::class, function ($resolved) {
                $resolved->validateResolved();
            });
        }

        $this->app->resolving(LumenFormRequest::class, function ($request, $app) {
            $request = LumenFormRequest::createFrom($app['request'], $request);

            $request->setContainer($app);
        });
    }

    /**
     * Whether the provider of Laravel that validates form requests is registered.
     *
     * @return bool
     */
    protected function isValidatedByLaravel()
    {
        return method_exists($this->app, 'getProviders')
            && count($this->app->getProviders(FormRequestServiceProvider::class)) > 0;
    }
}
