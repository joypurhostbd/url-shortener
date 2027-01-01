<?php

declare(strict_types=1);

namespace Modules\BioPage\Data;

use Modules\BioPage\Enums\BioButtonStyle;

final readonly class BioThemeData
{
    public function __construct(
        public string $preset = 'midnight',
        public string $backgroundColor = '#0F172A',
        public string $gradientEndColor = '#1E1B4B',
        public bool $useGradient = true,
        public string $cardColor = '#1E293B',
        public string $textColor = '#F8FAFC',
        public string $buttonColor = '#4F46E5',
        public string $buttonTextColor = '#FFFFFF',
        public BioButtonStyle $buttonStyle = BioButtonStyle::Rounded,
    ) {}

    /**
     * @return array<string, self>
     */
    public static function presets(): array
    {
        return [
            'midnight' => new self('midnight', '#0F172A', '#1E1B4B', true, '#1E293B', '#F8FAFC', '#4F46E5', '#FFFFFF', BioButtonStyle::Rounded),
            'ocean' => new self('ocean', '#0C4A6E', '#134E4A', true, '#0F172A', '#F0FDFA', '#0EA5E9', '#FFFFFF', BioButtonStyle::Pill),
            'emerald' => new self('emerald', '#064E3B', '#0F172A', true, '#065F46', '#ECFDF5', '#10B981', '#022C22', BioButtonStyle::Rounded),
            'sunset' => new self('sunset', '#7C2D12', '#581C87', true, '#431407', '#FFF7ED', '#F97316', '#FFFFFF', BioButtonStyle::Pill),
            'minimal' => new self('minimal', '#F8FAFC', '#E2E8F0', false, '#FFFFFF', '#0F172A', '#0F172A', '#FFFFFF', BioButtonStyle::Square),
        ];
    }

    public static function forPreset(string $preset): self
    {
        return self::presets()[$preset] ?? self::presets()['midnight'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'preset' => $this->preset,
            'background_color' => self::normalizeHex($this->backgroundColor, '#0F172A'),
            'gradient_end_color' => self::normalizeHex($this->gradientEndColor, '#1E1B4B'),
            'use_gradient' => $this->useGradient,
            'card_color' => self::normalizeHex($this->cardColor, '#1E293B'),
            'text_color' => self::normalizeHex($this->textColor, '#F8FAFC'),
            'button_color' => self::normalizeHex($this->buttonColor, '#4F46E5'),
            'button_text_color' => self::normalizeHex($this->buttonTextColor, '#FFFFFF'),
            'button_style' => $this->buttonStyle->value,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            preset: (string) ($data['preset'] ?? 'midnight'),
            backgroundColor: self::normalizeHex((string) ($data['background_color'] ?? '#0F172A'), '#0F172A'),
            gradientEndColor: self::normalizeHex((string) ($data['gradient_end_color'] ?? '#1E1B4B'), '#1E1B4B'),
            useGradient: (bool) ($data['use_gradient'] ?? true),
            cardColor: self::normalizeHex((string) ($data['card_color'] ?? '#1E293B'), '#1E293B'),
            textColor: self::normalizeHex((string) ($data['text_color'] ?? '#F8FAFC'), '#F8FAFC'),
            buttonColor: self::normalizeHex((string) ($data['button_color'] ?? '#4F46E5'), '#4F46E5'),
            buttonTextColor: self::normalizeHex((string) ($data['button_text_color'] ?? '#FFFFFF'), '#FFFFFF'),
            buttonStyle: BioButtonStyle::tryFrom((string) ($data['button_style'] ?? 'rounded')) ?? BioButtonStyle::Rounded,
        );
    }

    public function backgroundCss(): string
    {
        if ($this->useGradient) {
            return sprintf('linear-gradient(145deg, %s 0%%, %s 100%%)', $this->backgroundColor, $this->gradientEndColor);
        }

        return $this->backgroundColor;
    }

    private static function normalizeHex(string $hex, string $fallback): string
    {
        $trimmed = strtoupper(trim($hex));

        return preg_match('/^#[0-9A-F]{6}$/', $trimmed) === 1 ? $trimmed : $fallback;
    }
}
