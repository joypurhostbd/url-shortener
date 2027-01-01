<?php

declare(strict_types=1);

namespace Modules\Analytics\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\Analytics\Contracts\AnalyticsReader;
use Modules\Analytics\Enums\AnalyticsSubjectType;

class SubjectStats extends Component
{
    public string $subjectType;

    public int $subjectId;

    public string $title = 'Analytics';

    public ?string $subtitle = null;

    public ?string $exportUrl = null;

    public int $days = 30;

    public function mount(
        string $subjectType,
        int $subjectId,
        string $title = 'Analytics',
        ?string $subtitle = null,
        ?string $exportUrl = null,
    ): void {
        $this->subjectType = $subjectType;
        $this->subjectId = $subjectId;
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->exportUrl = $exportUrl;
        $this->days = (int) config('analytics.default_range_days', 30);
    }

    public function setDays(int $days): void
    {
        /** @var list<int> $allowed */
        $allowed = array_map(static fn (mixed $v): int => (int) $v, (array) config('analytics.allowed_ranges', [7, 30, 90]));

        if (in_array($days, $allowed, true)) {
            $this->days = $days;
        }
    }

    public function render(AnalyticsReader $reader): View
    {
        $type = AnalyticsSubjectType::from($this->subjectType);
        $summary = $reader->summary($type, $this->subjectId, $this->days);

        $maxDaily = 1;
        foreach ($summary->dailySeries as $point) {
            if ($point->totalHits > $maxDaily) {
                $maxDaily = $point->totalHits;
            }
        }

        return view('analytics::livewire.subject-stats', [
            'summary' => $summary,
            'maxDaily' => $maxDaily,
        ]);
    }
}
