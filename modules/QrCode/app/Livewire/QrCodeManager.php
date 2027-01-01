<?php

declare(strict_types=1);

namespace Modules\QrCode\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Modules\QrCode\Actions\CreateQrCodeAction;
use Modules\QrCode\Actions\DeleteQrCodeAction;
use Modules\QrCode\Contracts\QrRenderer;
use Modules\QrCode\Data\QrStyleData;
use Modules\QrCode\Enums\QrBlockShape;
use Modules\QrCode\Enums\QrErrorCorrection;
use Modules\QrCode\Enums\QrType;
use Modules\QrCode\Models\QrCode;
use Modules\QrCode\Services\QrPayloadBuilder;
use Throwable;

class QrCodeManager extends Component
{
    use WithFileUploads, WithPagination;

    public string $name = '';

    public string $type = 'url';

    public bool $is_dynamic = true;

    public bool $is_public = true;

    public string $payload_url = 'https://';

    public string $payload_text = '';

    public string $payload_email = '';

    public string $payload_subject = '';

    public string $payload_body = '';

    public string $payload_phone = '';

    public string $payload_message = '';

    public string $payload_ssid = '';

    public string $payload_wifi_password = '';

    public string $payload_encryption = 'WPA';

    public string $payload_first_name = '';

    public string $payload_last_name = '';

    public string $payload_organization = '';

    public string $payload_latitude = '';

    public string $payload_longitude = '';

    public string $payload_summary = '';

    public string $payload_start = '';

    public string $payload_end = '';

    public string $payload_location = '';

    public string $foreground_color = '#0F172A';

    public string $background_color = '#FFFFFF';

    public int $size = 320;

    public int $margin = 12;

    public string $block_shape = 'margin';

    public string $label_text = '';

    public ?TemporaryUploadedFile $logo = null;

    public ?string $flashMessage = null;

    public function createQrCode(CreateQrCodeAction $creator): void
    {
        $user = $this->authenticatedUser();

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string'],
            'foreground_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'background_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'size' => ['required', 'integer', 'min:128', 'max:1024'],
            'margin' => ['required', 'integer', 'min:0', 'max:40'],
            'label_text' => ['nullable', 'string', 'max:80'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:512'],
        ]);

        $qrType = QrType::from($this->type);
        $logoPath = null;

        if ($this->logo instanceof TemporaryUploadedFile) {
            $ext = strtolower($this->logo->getClientOriginalExtension() ?: 'png');
            $filename = (string) Str::ulid().'.'.$ext;
            $disk = (string) config('qrcode.logo_disk', 'public');
            $dir = (string) config('qrcode.logo_directory', 'qr-logos');
            $stored = $this->logo->storeAs($dir, $filename, $disk);
            $logoPath = is_string($stored) ? $stored : null;
        }

        $creator->execute(
            user: $user,
            name: $this->name,
            type: $qrType,
            payload: $this->collectPayload($qrType),
            style: $this->buildStyle(),
            isDynamic: $qrType === QrType::Url && $this->is_dynamic,
            isPublic: $this->is_public,
            logoPath: $logoPath,
        );

        $this->reset(['name', 'payload_text', 'label_text', 'logo']);
        $this->payload_url = 'https://';
        $this->flashMessage = 'QR code created successfully.';
    }

    public function deleteQrCode(string $publicId, DeleteQrCodeAction $deleter): void
    {
        $deleter->execute($this->authenticatedUser(), $publicId);
        $this->flashMessage = 'QR code deleted.';
    }

    public function render(QrRenderer $renderer, QrPayloadBuilder $payloadBuilder): View
    {
        $user = $this->authenticatedUser();
        $qrType = QrType::tryFrom($this->type) ?? QrType::Url;

        try {
            $previewPayload = $payloadBuilder->build($qrType, $this->collectPayload($qrType));
        } catch (Throwable) {
            $previewPayload = (string) config('app.url', 'https://joypurhost.com');
        }

        $previewSvg = $renderer->renderSvg($previewPayload, $this->buildStyle());

        $qrCodes = QrCode::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate(12);

        return view('qrcode::livewire.qr-code-manager', [
            'qrCodes' => $qrCodes,
            'qrTypes' => QrType::cases(),
            'blockShapes' => QrBlockShape::cases(),
            'previewSvg' => $previewSvg,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function collectPayload(QrType $type): array
    {
        return match ($type) {
            QrType::Url => ['url' => $this->payload_url],
            QrType::Text => ['text' => $this->payload_text],
            QrType::Email => [
                'email' => $this->payload_email,
                'subject' => $this->payload_subject,
                'body' => $this->payload_body,
            ],
            QrType::Sms => [
                'phone' => $this->payload_phone,
                'message' => $this->payload_message,
            ],
            QrType::Phone => ['phone' => $this->payload_phone],
            QrType::Wifi => [
                'ssid' => $this->payload_ssid,
                'password' => $this->payload_wifi_password,
                'encryption' => $this->payload_encryption,
            ],
            QrType::VCard => [
                'first_name' => $this->payload_first_name,
                'last_name' => $this->payload_last_name,
                'organization' => $this->payload_organization,
                'phone' => $this->payload_phone,
                'email' => $this->payload_email,
                'url' => $this->payload_url !== 'https://' ? $this->payload_url : '',
            ],
            QrType::Geo => [
                'latitude' => $this->payload_latitude,
                'longitude' => $this->payload_longitude,
            ],
            QrType::Event => [
                'summary' => $this->payload_summary,
                'start' => $this->payload_start,
                'end' => $this->payload_end,
                'location' => $this->payload_location,
            ],
        };
    }

    private function buildStyle(): QrStyleData
    {
        return new QrStyleData(
            foregroundColor: $this->foreground_color,
            backgroundColor: $this->background_color,
            size: $this->size,
            margin: $this->margin,
            errorCorrection: QrErrorCorrection::Medium,
            blockShape: QrBlockShape::tryFrom($this->block_shape) ?? QrBlockShape::Margin,
            labelText: $this->label_text !== '' ? $this->label_text : null,
        );
    }

    private function authenticatedUser(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
