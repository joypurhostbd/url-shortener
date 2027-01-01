<?php

declare(strict_types=1);

namespace Modules\QrCode\Data;

use Modules\QrCode\Enums\QrBlockShape;
use Modules\QrCode\Enums\QrErrorCorrection;

final readonly class QrStyleData
{
    public function __construct(
        public string $foregroundColor = '#0F172A',
        public string $backgroundColor = '#FFFFFF',
        public int $size = 320,
        public int $margin = 12,
        public QrErrorCorrection $errorCorrection = QrErrorCorrection::Medium,
        public QrBlockShape $blockShape = QrBlockShape::Margin,
        public ?string $labelText = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'foreground_color' => self::normalizeHex($this->foregroundColor, '#0F172A'),
            'background_color' => self::normalizeHex($this->backgroundColor, '#FFFFFF'),
            'size' => max(128, min(1024, $this->size)),
            'margin' => max(0, min(40, $this->margin)),
            'error_correction' => $this->errorCorrection->value,
            'block_shape' => $this->blockShape->value,
            'label_text' => $this->labelText !== null && trim($this->labelText) !== '' ? trim($this->labelText) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            foregroundColor: self::normalizeHex((string) ($data['foreground_color'] ?? '#0F172A'), '#0F172A'),
            backgroundColor: self::normalizeHex((string) ($data['background_color'] ?? '#FFFFFF'), '#FFFFFF'),
            size: max(128, min(1024, (int) ($data['size'] ?? 320))),
            margin: max(0, min(40, (int) ($data['margin'] ?? 12))),
            errorCorrection: QrErrorCorrection::tryFrom((string) ($data['error_correction'] ?? 'M')) ?? QrErrorCorrection::Medium,
            blockShape: QrBlockShape::tryFrom((string) ($data['block_shape'] ?? 'margin')) ?? QrBlockShape::Margin,
            labelText: isset($data['label_text']) && trim((string) $data['label_text']) !== '' ? trim((string) $data['label_text']) : null,
        );
    }

    /**
     * @return array{0: int<0, 255>, 1: int<0, 255>, 2: int<0, 255>}
     */
    public static function hexToRgb(string $hex, string $fallback = '#000000'): array
    {
        $clean = ltrim(self::normalizeHex($hex, $fallback), '#');

        return [
            max(0, min(255, (int) hexdec(substr($clean, 0, 2)))),
            max(0, min(255, (int) hexdec(substr($clean, 2, 2)))),
            max(0, min(255, (int) hexdec(substr($clean, 4, 2)))),
        ];
    }

    public static function normalizeHex(string $hex, string $fallback): string
    {
        $trimmed = strtoupper(trim($hex));

        if (preg_match('/^#[0-9A-F]{6}$/', $trimmed) === 1) {
            return $trimmed;
        }

        return $fallback;
    }
}
