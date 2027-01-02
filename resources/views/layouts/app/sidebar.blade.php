@php
    $dir = app()->bound(\Modules\Localization\Contracts\TranslationManager::class)
        ? app(\Modules\Localization\Contracts\TranslationManager::class)->currentDirection()
        : 'ltr';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="link" :href="route('links.index')" :current="request()->routeIs('links.*')" wire:navigate>
                        {{ __('Short Links') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="qr-code" :href="route('qr.index')" :current="request()->routeIs('qr.*')" wire:navigate>
                        {{ __('QR Codes') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="identification" :href="route('bio.index')" :current="request()->routeIs('bio.*')" wire:navigate>
                        {{ __('Bio Pages') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="megaphone" :href="route('campaigns.index')" :current="request()->routeIs('campaigns.*')" wire:navigate>
                        {{ __('Campaigns') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('Growth & Team')" class="grid">
                    <flux:sidebar.item icon="globe-alt" :href="route('domains.index')" :current="request()->routeIs('domains.*')" wire:navigate>
                        {{ __('Custom Domains') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="signal" :href="route('pixels.index')" :current="request()->routeIs('pixels.*')" wire:navigate>
                        {{ __('Tracking Pixels') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="sparkles" :href="route('splash.index')" :current="request()->routeIs('splash.*')" wire:navigate>
                        {{ __('Splash & Overlays') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="user-group" :href="route('team.index')" :current="request()->routeIs('team.*')" wire:navigate>
                        {{ __('Team & Workspaces') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="credit-card" :href="route('billing.index')" :current="request()->routeIs('billing.*')" wire:navigate>
                        {{ __('Billing & Plans') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('AI & Developer')" class="grid">
                    <flux:sidebar.item icon="cpu-chip" :href="route('ai-copilot.index')" :current="request()->routeIs('ai-copilot.*')" wire:navigate>
                        {{ __('AI Copilot') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="command-line" :href="route('developer.index')" :current="request()->routeIs('developer.*')" wire:navigate>
                        {{ __('Developer API') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="bolt" :href="route('integrations.index')" :current="request()->routeIs('integrations.*')" wire:navigate>
                        {{ __('Integrations') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            @if (auth()->user()?->hasAnyRole(\App\Enums\RoleName::adminPanelRoles()))
                <flux:sidebar.nav>
                    <flux:sidebar.item icon="shield-check" :href="url((string) config('admin.path', 'admin'))">
                        {{ __('Admin Panel') }}
                    </flux:sidebar.item>
                </flux:sidebar.nav>
            @endif

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
