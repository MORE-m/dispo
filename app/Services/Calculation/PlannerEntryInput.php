<?php

namespace App\Services\Calculation;

use App\Enums\DayGroup;

final readonly class PlannerEntryInput
{
    public function __construct(
        public string $date,
        public int $hour,
        public int $spotCount,
        public DayGroup $dayGroup,
        public string $secondPrice,
        public int $sort = 0,
        public ?int $endHourExclusive = null,
        public ?int $swfScheduleId = null,
        public ?string $swfScheduleName = null,
        public bool $swfScheduleDeviates = false,
    ) {}

    /** Zeitschiene-Eintrag (SWF-01 Option A) vs. historischer Stunden-Slot. */
    public function isScheduleEntry(): bool
    {
        return $this->swfScheduleId !== null || $this->endHourExclusive !== null;
    }
}
