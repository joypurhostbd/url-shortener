<?php

declare(strict_types=1);

namespace Modules\BioPage\Enums;

enum BioBlockType: string
{
    case Link = 'link';
    case Social = 'social';
    case Heading = 'heading';
    case Text = 'text';
    case Image = 'image';
    case Video = 'video';
    case Contact = 'contact';
    case Divider = 'divider';

    public function label(): string
    {
        return match ($this) {
            self::Link => 'Link Button',
            self::Social => 'Social Profile',
            self::Heading => 'Section Heading',
            self::Text => 'Text Block',
            self::Image => 'Image Banner',
            self::Video => 'Video Embed (YouTube / Vimeo)',
            self::Contact => 'Contact Action (Email / Phone)',
            self::Divider => 'Divider Line',
        };
    }

    public function hasTrackedUrl(): bool
    {
        return in_array($this, [self::Link, self::Social], true);
    }
}
