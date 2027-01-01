<?php

declare(strict_types=1);

arch('no debug helpers left in application or modules')
    ->expect(['App', 'Modules'])
    ->not->toUse(['dd', 'dump', 'ray', 'var_dump', 'die', 'exit', 'eval']);

arch('all module classes declare strict types')
    ->expect('Modules')
    ->toUseStrictTypes();

arch('host application does not access module Eloquent models directly')
    ->expect('App')
    ->not->toUse([
        'Modules\Core\Models',
        'Modules\Domain\Models',
        'Modules\Moderation\Models',
        'Modules\Link\Models',
    ]);

arch('Core module does not access other modules models')
    ->expect('Modules\Core')
    ->not->toUse([
        'Modules\Domain\Models',
        'Modules\Moderation\Models',
        'Modules\Link\Models',
    ]);

arch('Domain module does not access other modules models')
    ->expect('Modules\Domain')
    ->not->toUse([
        'Modules\Core\Models',
        'Modules\Moderation\Models',
        'Modules\Link\Models',
    ]);

arch('Moderation module does not access other modules models')
    ->expect('Modules\Moderation')
    ->not->toUse([
        'Modules\Core\Models',
        'Modules\Domain\Models',
        'Modules\Link\Models',
    ]);

arch('Link module does not access other modules models')
    ->expect('Modules\Link')
    ->not->toUse([
        'Modules\Core\Models',
        'Modules\Domain\Models',
        'Modules\Moderation\Models',
    ]);

arch('controllers do not use the DB facade directly')
    ->expect([
        'App\Http\Controllers',
        'Modules\Core\Http\Controllers',
        'Modules\Domain\Http\Controllers',
        'Modules\Moderation\Http\Controllers',
        'Modules\Link\Http\Controllers',
    ])
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('module contracts are interfaces')
    ->expect([
        'Modules\Core\Contracts',
        'Modules\Domain\Contracts',
        'Modules\Moderation\Contracts',
        'Modules\Link\Contracts',
    ])
    ->toBeInterfaces();

arch('module enums are backed enums')
    ->expect([
        'Modules\Core\Enums',
        'Modules\Domain\Enums',
        'Modules\Moderation\Enums',
        'Modules\Link\Enums',
    ])
    ->toBeEnums();
