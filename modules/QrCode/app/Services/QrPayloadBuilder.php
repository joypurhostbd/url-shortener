<?php

declare(strict_types=1);

namespace Modules\QrCode\Services;

use InvalidArgumentException;
use Modules\QrCode\Enums\QrType;

final class QrPayloadBuilder
{
    /**
     * Build a standards-compliant QR payload string for any supported QrType.
     *
     * @param  array<string, mixed>  $payload
     */
    public function build(QrType $type, array $payload): string
    {
        return match ($type) {
            QrType::Url => $this->requireNonEmpty($payload, 'url', 'URL is required for URL QR codes.'),
            QrType::Text => $this->requireNonEmpty($payload, 'text', 'Text content is required.'),
            QrType::Email => $this->buildEmail($payload),
            QrType::Sms => $this->buildSms($payload),
            QrType::Phone => 'tel:'.preg_replace('/[^+0-9]/', '', $this->requireNonEmpty($payload, 'phone', 'Phone number is required.')),
            QrType::Wifi => $this->buildWifi($payload),
            QrType::VCard => $this->buildVCard($payload),
            QrType::Geo => $this->buildGeo($payload),
            QrType::Event => $this->buildEvent($payload),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function buildEmail(array $payload): string
    {
        $to = $this->requireNonEmpty($payload, 'email', 'Email address is required.');
        $params = array_filter([
            'subject' => trim((string) ($payload['subject'] ?? '')),
            'body' => trim((string) ($payload['body'] ?? '')),
        ], static fn (string $v): bool => $v !== '');

        return 'mailto:'.$to.($params !== [] ? '?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986) : '');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function buildSms(array $payload): string
    {
        $phone = preg_replace('/[^+0-9]/', '', $this->requireNonEmpty($payload, 'phone', 'Phone number is required.'));
        $message = trim((string) ($payload['message'] ?? ''));

        return sprintf('SMSTO:%s:%s', $phone, $message);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function buildWifi(array $payload): string
    {
        $ssid = $this->escapeWifi($this->requireNonEmpty($payload, 'ssid', 'Wi-Fi SSID is required.'));
        $password = $this->escapeWifi(trim((string) ($payload['password'] ?? '')));
        $encryption = strtoupper(trim((string) ($payload['encryption'] ?? 'WPA')));

        if (! in_array($encryption, ['WPA', 'WEP', 'nopass'], true)) {
            $encryption = 'WPA';
        }

        $hidden = (bool) ($payload['hidden'] ?? false) ? 'true' : 'false';

        return sprintf('WIFI:T:%s;S:%s;P:%s;H:%s;;', $encryption, $ssid, $password, $hidden);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function buildVCard(array $payload): string
    {
        $first = trim((string) ($payload['first_name'] ?? ''));
        $last = trim((string) ($payload['last_name'] ?? ''));
        $fullName = trim($first.' '.$last);

        if ($fullName === '') {
            throw new InvalidArgumentException('First or last name is required for vCard QR codes.');
        }

        $lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            "N:{$last};{$first};;;",
            "FN:{$fullName}",
        ];

        $org = trim((string) ($payload['organization'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $email = trim((string) ($payload['email'] ?? ''));
        $url = trim((string) ($payload['url'] ?? ''));

        if ($org !== '') {
            $lines[] = "ORG:{$org}";
        }
        if ($phone !== '') {
            $lines[] = "TEL:{$phone}";
        }
        if ($email !== '') {
            $lines[] = "EMAIL:{$email}";
        }
        if ($url !== '') {
            $lines[] = "URL:{$url}";
        }

        $lines[] = 'END:VCARD';

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function buildGeo(array $payload): string
    {
        $lat = $this->requireNonEmpty($payload, 'latitude', 'Latitude is required.');
        $lng = $this->requireNonEmpty($payload, 'longitude', 'Longitude is required.');

        return sprintf('geo:%s,%s', $lat, $lng);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function buildEvent(array $payload): string
    {
        $summary = $this->requireNonEmpty($payload, 'summary', 'Event title is required.');
        $start = $this->requireNonEmpty($payload, 'start', 'Event start time is required.');
        $end = trim((string) ($payload['end'] ?? $start));
        $location = trim((string) ($payload['location'] ?? ''));

        $lines = [
            'BEGIN:VEVENT',
            "SUMMARY:{$summary}",
            'DTSTART:'.preg_replace('/[^0-9TZ]/', '', $start),
            'DTEND:'.preg_replace('/[^0-9TZ]/', '', $end),
        ];

        if ($location !== '') {
            $lines[] = "LOCATION:{$location}";
        }

        $lines[] = 'END:VEVENT';

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function requireNonEmpty(array $payload, string $key, string $message): string
    {
        $value = trim((string) ($payload[$key] ?? ''));

        if ($value === '') {
            throw new InvalidArgumentException($message);
        }

        return $value;
    }

    private function escapeWifi(string $value): string
    {
        return str_replace(['\\', ';', ',', ':'], ['\\\\', '\;', '\,', '\:'], $value);
    }
}
