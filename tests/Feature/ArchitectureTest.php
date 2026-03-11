<?php

declare(strict_types=1);

arch('controllers')
    ->expect('App\Http\Controllers\Api')
    ->toOnlyBeUsedIn('App\Http\Controllers\Api'); // Adjusting expectation

arch('debug statements')
    ->expect(['dd', 'dump', 'die', 'var_dump'])
    ->not->toBeUsed();

arch('models')
    ->expect('App\Models')
    ->toUseStrictTypes();
