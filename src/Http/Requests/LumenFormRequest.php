<?php

namespace LPhilippo\CastableFormRequest\Http\Requests;

use LPhilippo\CastableFormRequest\Casting\CastsWhenValidatedTrait;
use LPhilippo\CastableFormRequest\Http\Requests\Lumen\AbstractFormRequest;

/**
 * @deprecated Lumen support will be removed in 0.4.0.
 */
class LumenFormRequest extends AbstractFormRequest
{
    use CastsWhenValidatedTrait;
}
