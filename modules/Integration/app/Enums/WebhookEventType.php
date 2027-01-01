<?php

declare(strict_types=1);

namespace Modules\Integration\Enums;

enum WebhookEventType: string
{
    case LinkCreated = 'link.created';
    case LinkClicked = 'link.clicked';

    public function label(): string
    {
        return match ($this) {
            self::LinkCreated => 'Link Created',
            self::LinkClicked => 'Link Clicked',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $e): string => $e->value, self::cases());
    }
}
