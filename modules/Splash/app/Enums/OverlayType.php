<?php

declare(strict_types=1);

namespace Modules\Splash\Enums;

enum OverlayType: string
{
    case Message = 'message';
    case Contact = 'contact';
    case Poll = 'poll';
    case Newsletter = 'newsletter';
    case Coupon = 'coupon';

    public function label(): string
    {
        return match ($this) {
            self::Message => 'CTA Message Popup',
            self::Contact => 'Contact Form Overlay',
            self::Poll => 'Quick Poll Overlay',
            self::Newsletter => 'Newsletter Signup Overlay',
            self::Coupon => 'Promo Coupon Overlay',
        };
    }
}
