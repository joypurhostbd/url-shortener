<?php

declare(strict_types=1);

namespace Modules\Appearance\Enums;

enum AdPlacement: string
{
    case HomeTop = 'home_top';
    case HomeBottom = 'home_bottom';
    case SplashBanner = 'splash_banner';
    case BioFooter = 'bio_footer';
    case BlogSidebar = 'blog_sidebar';

    public function label(): string
    {
        return match ($this) {
            self::HomeTop => 'Homepage Top Banner',
            self::HomeBottom => 'Homepage Bottom Banner',
            self::SplashBanner => 'Splash Interstitial Banner',
            self::BioFooter => 'Bio Page Footer Slot',
            self::BlogSidebar => 'Blog Sidebar Banner',
        };
    }
}
