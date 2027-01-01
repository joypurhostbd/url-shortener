<?php

declare(strict_types=1);

namespace Modules\Localization\Data;

final readonly class LanguageData
{
    public function __construct(
        public string $code,
        public string $name,
        public string $nativeName,
        public string $direction = 'ltr',
        public bool $isDefault = false,
        public bool $isActive = true,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'native_name' => $this->nativeName,
            'direction' => $this->direction,
            'is_default' => $this->isDefault,
            'is_active' => $this->isActive,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            code: (string) $data['code'],
            name: (string) $data['name'],
            nativeName: (string) $data['native_name'],
            direction: (string) ($data['direction'] ?? 'ltr'),
            isDefault: (bool) ($data['is_default'] ?? false),
            isActive: (bool) ($data['is_active'] ?? true),
        );
    }
}
