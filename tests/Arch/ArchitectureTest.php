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

$internalLayers = [
    'Models',
    'Actions',
    'Services',
    'Repositories',
    'Support',
    'Http',
    'Jobs',
    'Listeners',
    'Policies',
    'Database\\Seeders',
];

arch('no debug helpers left in application or modules')
    ->expect(['App', 'Modules'])
    ->not->toUse(['dd', 'dump', 'ray', 'var_dump', 'die', 'exit', 'eval']);

arch('all module classes declare strict types')
    ->expect('Modules')
    ->toUseStrictTypes();

arch('host application does not access any module internals directly')
    ->expect('App')
    ->not->toUse(array_merge(...array_map(
        static fn (string $module): array => array_map(
            static fn (string $layer): string => "Modules\\{$module}\\{$layer}",
            $internalLayers,
        ),
        $modules,
    )));

foreach ($modules as $current) {
    $otherInternalNamespaces = array_values(array_merge(...array_map(
        static fn (string $module): array => array_map(
            static fn (string $layer): string => "Modules\\{$module}\\{$layer}",
            $internalLayers,
        ),
        array_filter($modules, static fn (string $module): bool => $module !== $current),
    )));

    arch("{$current} module does not access other modules internals")
        ->expect("Modules\\{$current}")
        ->not->toUse($otherInternalNamespaces);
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
    ->toBeEnums()
    ->toExtend(BackedEnum::class);
