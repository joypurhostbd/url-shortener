<?php

declare(strict_types=1);

$modules = [
    'Core',
    'Domain',
    'Moderation',
    'Link',
    'Analytics',
    'QrCode',
    'BioPage',
    'Team',
    'Pixel',
    'Splash',
    'Campaign',
    'Billing',
    'Identity',
    'Developer',
    'Integration',
    'AiCopilot',
    'Localization',
    'Appearance',
    'Cms',
    'System',
];

arch('no debug helpers left in application or modules')
    ->expect(['App', 'Modules'])
    ->not->toUse(['dd', 'dump', 'ray', 'var_dump', 'die', 'exit', 'eval']);

arch('all module classes declare strict types')
    ->expect('Modules')
    ->toUseStrictTypes();

arch('host application does not access any module Eloquent models directly')
    ->expect('App')
    ->not->toUse(array_map(
        static fn (string $module): string => "Modules\\{$module}\\Models",
        $modules,
    ));

foreach ($modules as $current) {
    $otherModelNamespaces = array_values(array_map(
        static fn (string $module): string => "Modules\\{$module}\\Models",
        array_filter($modules, static fn (string $module): bool => $module !== $current),
    ));

    arch("{$current} module does not access other modules models")
        ->expect("Modules\\{$current}")
        ->not->toUse($otherModelNamespaces);
}

arch('controllers do not use the DB facade directly')
    ->expect([
        'App\Http\Controllers',
        ...array_map(static fn (string $module): string => "Modules\\{$module}\\Http\\Controllers", $modules),
    ])
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('module contracts are interfaces')
    ->expect(array_map(static fn (string $module): string => "Modules\\{$module}\\Contracts", $modules))
    ->toBeInterfaces();

arch('module enums are backed enums')
    ->expect(array_map(static fn (string $module): string => "Modules\\{$module}\\Enums", $modules))
    ->toBeEnums();
