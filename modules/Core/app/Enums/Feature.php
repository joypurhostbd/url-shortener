<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

enum Feature: string
{
    case Registration = 'registration';
    case AnonymousShortening = 'anonymous_shortening';
    case AnonymousHistory = 'anonymous_history';
    case PrivateMode = 'private_mode';
    case Api = 'api';
    case MaintenanceNotice = 'maintenance_notice';

    public function settingKey(): string
    {
        return 'features.'.$this->value;
    }

    public function defaultState(): bool
    {
        return match ($this) {
            self::Registration => true,
            self::AnonymousShortening => true,
            self::AnonymousHistory => true,
            self::PrivateMode => false,
            self::Api => true,
            self::MaintenanceNotice => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Registration => 'Public User Registration',
            self::AnonymousShortening => 'Anonymous Link Shortening',
            self::AnonymousHistory => 'Anonymous Last-10 History',
            self::PrivateMode => 'Private Service Mode',
            self::Api => 'Public REST API',
            self::MaintenanceNotice => 'Maintenance Notice Banner',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Registration => 'Allow new visitors to register self-service accounts.',
            self::AnonymousShortening => 'Permit guests to shorten URLs without signing in.',
            self::AnonymousHistory => 'Track the last 10 shortened links for anonymous browser sessions.',
            self::PrivateMode => 'Restrict service usage to administrator-created accounts only.',
            self::Api => 'Enable authenticated developer API access via Sanctum tokens.',
            self::MaintenanceNotice => 'Display a non-blocking scheduled maintenance banner to users.',
        };
    }
}
