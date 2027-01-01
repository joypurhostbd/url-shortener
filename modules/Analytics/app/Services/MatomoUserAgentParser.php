<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use DeviceDetector\DeviceDetector;
use Modules\Analytics\Contracts\UserAgentParser;
use Modules\Analytics\Data\DeviceInfoData;

final class MatomoUserAgentParser implements UserAgentParser
{
    /**
     * Bounded in-memory cache to avoid reparsing identical User-Agent strings.
     *
     * @var array<string, DeviceInfoData>
     */
    private array $memo = [];

    public function parse(?string $userAgent): DeviceInfoData
    {
        $ua = trim((string) $userAgent);

        if ($ua === '') {
            return new DeviceInfoData(
                isBot: false,
                deviceType: 'Unknown',
                osName: 'Unknown',
                browserName: 'Unknown',
            );
        }

        if (isset($this->memo[$ua])) {
            return $this->memo[$ua];
        }

        $detector = new DeviceDetector($ua);
        $detector->parse();

        if ($detector->isBot()) {
            $result = new DeviceInfoData(
                isBot: true,
                deviceType: 'Bot',
                osName: 'Bot',
                browserName: 'Bot',
            );

            return $this->remember($ua, $result);
        }

        $deviceType = match (true) {
            $detector->isTablet() => 'Tablet',
            $detector->isMobile() => 'Mobile',
            $detector->isDesktop() => 'Desktop',
            default => 'Other',
        };

        $osRaw = $detector->getOs('name');
        $browserRaw = $detector->getClient('name');

        $osName = is_string($osRaw) && $osRaw !== '' && $osRaw !== 'UNK' ? substr($osRaw, 0, 64) : 'Unknown';
        $browserName = is_string($browserRaw) && $browserRaw !== '' && $browserRaw !== 'UNK' ? substr($browserRaw, 0, 64) : 'Unknown';

        return $this->remember($ua, new DeviceInfoData(
            isBot: false,
            deviceType: $deviceType,
            osName: $osName,
            browserName: $browserName,
        ));
    }

    private function remember(string $ua, DeviceInfoData $info): DeviceInfoData
    {
        if (count($this->memo) >= 512) {
            $this->memo = [];
        }

        $this->memo[$ua] = $info;

        return $info;
    }
}
