<?php

declare(strict_types=1);

namespace Modules\Analytics\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Analytics\Contracts\GeoIpResolver;
use Modules\Analytics\Contracts\UserAgentParser;
use Modules\Analytics\Data\TrackHitData;
use Modules\Analytics\Models\AnalyticsDailyStat;
use Modules\Analytics\Models\AnalyticsHit;

final class RecordAnalyticsHitJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly TrackHitData $hit,
    ) {}

    public function handle(GeoIpResolver $geoIp, UserAgentParser $uaParser): void
    {
        $occurredAt = Carbon::parse($this->hit->occurredAtIso);
        $statDate = $occurredAt->toDateString();

        $device = $uaParser->parse($this->hit->userAgent);
        $geo = $device->isBot ? null : $geoIp->resolve($this->hit->ipAddress);

        $appKey = (string) config('app.key', 'fallback-key');
        $visitorHash = hash_hmac(
            'sha256',
            $statDate.'|'.((string) $this->hit->ipAddress).'|'.((string) $this->hit->userAgent),
            $appKey,
        );

        $refererHost = $this->extractRefererHost($this->hit->referer);

        DB::transaction(function () use ($occurredAt, $statDate, $device, $geo, $visitorHash, $refererHost): void {
            $isUnique = ! $device->isBot && ! AnalyticsHit::query()
                ->where('subject_type', $this->hit->subjectType->value)
                ->where('subject_id', $this->hit->subjectId)
                ->where('visitor_hash', $visitorHash)
                ->exists();

            AnalyticsHit::query()->create([
                'subject_type' => $this->hit->subjectType,
                'subject_id' => $this->hit->subjectId,
                'owner_user_id' => $this->hit->ownerUserId,
                'visitor_hash' => $visitorHash,
                'is_bot' => $device->isBot,
                'country_code' => $geo?->countryCode,
                'region' => $geo?->region,
                'city' => $geo?->city,
                'device_type' => $device->deviceType,
                'os_name' => $device->osName,
                'browser_name' => $device->browserName,
                'referer_host' => $refererHost,
                'clicked_at' => $occurredAt,
            ]);

            DB::table('analytics_daily_stats')->insertOrIgnore([
                'subject_type' => $this->hit->subjectType->value,
                'subject_id' => $this->hit->subjectId,
                'stat_date' => $statDate,
                'total_hits' => 0,
                'unique_hits' => 0,
                'bot_hits' => 0,
            ]);

            $totalInc = $device->isBot ? 0 : 1;
            $uniqueInc = $isUnique ? 1 : 0;
            $botInc = $device->isBot ? 1 : 0;

            AnalyticsDailyStat::query()
                ->where('subject_type', $this->hit->subjectType->value)
                ->where('subject_id', $this->hit->subjectId)
                ->where('stat_date', $statDate)
                ->update([
                    'total_hits' => DB::raw("total_hits + {$totalInc}"),
                    'unique_hits' => DB::raw("unique_hits + {$uniqueInc}"),
                    'bot_hits' => DB::raw("bot_hits + {$botInc}"),
                ]);
        });
    }

    private function extractRefererHost(?string $referer): ?string
    {
        $trimmed = trim((string) $referer);

        if ($trimmed === '') {
            return null;
        }

        $host = parse_url($trimmed, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? strtolower(substr($host, 0, 255)) : null;
    }
}
