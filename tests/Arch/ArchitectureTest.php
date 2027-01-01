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
    ->not->toUse('Modules\Core\Models');

arch('controllers do not use the DB facade directly')
    ->expect(['App\Http\Controllers', 'Modules\Core\Http\Controllers'])
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('core contracts are interfaces')
    ->expect('Modules\Core\Contracts')
    ->toBeInterfaces();

arch('core enums are backed enums')
    ->expect('Modules\Core\Enums')
    ->toBeEnums();
