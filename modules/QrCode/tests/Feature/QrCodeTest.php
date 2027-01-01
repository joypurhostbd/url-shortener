<?php

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Analytics\Contracts\AnalyticsReader;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;
use Modules\QrCode\Actions\CreateQrCodeAction;
use Modules\QrCode\Actions\DeleteQrCodeAction;
use Modules\QrCode\Contracts\QrRenderer;
use Modules\QrCode\Data\QrStyleData;
use Modules\QrCode\Enums\QrType;
use Modules\QrCode\Livewire\QrCodeManager;
use Modules\QrCode\Services\QrPayloadBuilder;

beforeEach(function (): void {
    Domain::query()->firstOrCreate(
        ['host' => 'short.test'],
        [
            'scheme' => 'http',
            'is_system' => true,
            'is_default' => true,
            'status' => DomainStatus::Active,
        ],
    );
});

it('builds standards-compliant QR payloads for all 9 types and renders SVG and PNG', function (): void {
    $builder = app(QrPayloadBuilder::class);
    $renderer = app(QrRenderer::class);

    expect($builder->build(QrType::Url, ['url' => 'https://joypurhost.com']))->toBe('https://joypurhost.com')
        ->and($builder->build(QrType::Text, ['text' => 'Hello JoypurHost']))->toBe('Hello JoypurHost')
        ->and($builder->build(QrType::Email, ['email' => 'hi@joypurhost.com', 'subject' => 'Hi']))->toContain('mailto:hi@joypurhost.com')
        ->and($builder->build(QrType::Sms, ['phone' => '+8801700000000', 'message' => 'Test']))->toBe('SMSTO:+8801700000000:Test')
        ->and($builder->build(QrType::Phone, ['phone' => '+8801700000000']))->toBe('tel:+8801700000000')
        ->and($builder->build(QrType::Wifi, ['ssid' => 'JoypurOffice', 'password' => 'secret', 'encryption' => 'WPA']))->toBe('WIFI:T:WPA;S:JoypurOffice;P:secret;H:false;;')
        ->and($builder->build(QrType::VCard, ['first_name' => 'Sizar', 'last_name' => 'Babu']))->toContain('BEGIN:VCARD')
        ->and($builder->build(QrType::Geo, ['latitude' => '23.8103', 'longitude' => '90.4125']))->toBe('geo:23.8103,90.4125')
        ->and($builder->build(QrType::Event, ['summary' => 'Launch', 'start' => '20270201T100000Z']))->toContain('BEGIN:VEVENT');

    $style = new QrStyleData(foregroundColor: '#1E3A8A', backgroundColor: '#FFFFFF', size: 256, labelText: 'Scan Me');

    $svg = $renderer->renderSvg('https://joypurhost.com', $style);
    $png = $renderer->renderPng('https://joypurhost.com', $style);

    expect($svg)->toContain('<svg')
        ->and(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n");
});

it('tracks dynamic QR scans, serves SVG/PNG downloads, blocks unsafe URLs, and enforces ownership isolation', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $creator = app(CreateQrCodeAction::class);

    // Unsafe URL rejected by Moderation
    expect(fn () => $creator->execute(
        user: $owner,
        name: 'Bad QR',
        type: QrType::Url,
        payload: ['url' => 'javascript:alert(1)'],
        style: new QrStyleData,
    ))->toThrow(ValidationException::class);

    $qr = $creator->execute(
        user: $owner,
        name: 'Dynamic Hosting QR',
        type: QrType::Url,
        payload: ['url' => 'https://joypurhost.com/vps'],
        style: new QrStyleData,
        isDynamic: true,
        isPublic: true,
    );

    expect($qr->link_id)->not->toBeNull();

    // Scanning dynamic QR redirects & records analytics
    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1',
    ])->get(route('qr.scan', ['publicId' => $qr->public_id]))
        ->assertRedirect('https://joypurhost.com/vps');

    expect($qr->refresh()->scans_count)->toBe(1)
        ->and(app(AnalyticsReader::class)->summary(AnalyticsSubjectType::QrCode, $qr->id, 7)->totalHits)->toBe(1);

    // Downloads return valid SVG and PNG
    $this->get(route('qr.download', ['publicId' => $qr->public_id, 'format' => 'svg']))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml');

    $this->get(route('qr.download', ['publicId' => $qr->public_id, 'format' => 'png']))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    // Cross-user isolation
    $this->actingAs($intruder)
        ->get(route('qr.analytics', ['publicId' => $qr->public_id]))
        ->assertForbidden();

    expect(fn () => app(DeleteQrCodeAction::class)->execute($intruder, $qr->public_id))
        ->toThrow(AuthorizationException::class);

    // Owner Livewire UI works
    $this->actingAs($owner);
    $this->get(route('qr.index'))->assertOk();

    Livewire::test(QrCodeManager::class)
        ->set('name', 'WiFi Lobby')
        ->set('type', 'wifi')
        ->set('payload_ssid', 'JoypurGuest')
        ->set('payload_wifi_password', 'welcome123')
        ->call('createQrCode')
        ->assertHasNoErrors()
        ->assertSee('WiFi Lobby');
});
