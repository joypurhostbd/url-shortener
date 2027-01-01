<?php

declare(strict_types=1);

namespace Modules\Appearance\Data;

final readonly class AdSlotData
{
    public function __construct(
        public string $placement,
        public string $name,
        public ?string $imageUrl,
        public ?string $targetUrl,
        public ?string $altText,
        public string $htmlSnippet,
        public bool $hideForPaidPlans,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'placement' => $this->placement,
            'name' => $this->name,
            'image_url' => $this->imageUrl,
            'target_url' => $this->targetUrl,
            'alt_text' => $this->altText,
            'html_snippet' => $this->htmlSnippet,
            'hide_for_paid_plans' => $this->hideForPaidPlans,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            placement: (string) $data['placement'],
            name: (string) $data['name'],
            imageUrl: is_string($data['image_url'] ?? null) ? $data['image_url'] : null,
            targetUrl: is_string($data['target_url'] ?? null) ? $data['target_url'] : null,
            altText: is_string($data['alt_text'] ?? null) ? $data['alt_text'] : null,
            htmlSnippet: (string) ($data['html_snippet'] ?? ''),
            hideForPaidPlans: (bool) ($data['hide_for_paid_plans'] ?? true),
        );
    }
}
