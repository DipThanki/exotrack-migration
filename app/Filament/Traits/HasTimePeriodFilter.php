<?php

namespace App\Filament\Traits;

use App\Filament\Widgets\TimePeriodFilter;

trait HasTimePeriodFilter
{
    protected ?string $timePeriod = null;

    protected function getSelectedPeriod(): string
    {
        return TimePeriodFilter::getSelectedPeriod();
    }

    public function getTimePeriod(): string
    {
        return $this->timePeriod ?? $this->getSelectedPeriod();
    }

    public function setTimePeriod(?string $period): static
    {
        $this->timePeriod = $period;
        return $this;
    }

    protected function getFilterDates(): array
    {
        $period = $this->getSelectedPeriod();

        return match ($period) {
            'day' => [
                'start' => now()->clone()->startOfDay(),
                'end' => now()->clone()->endOfDay(),
            ],
            'week' => [
                'start' => now()->clone()->startOfWeek(),
                'end' => now()->clone()->endOfWeek(),
            ],
            'month' => [
                'start' => now()->clone()->startOfMonth(),
                'end' => now()->clone()->endOfMonth(),
            ],
            'year' => [
                'start' => now()->clone()->startOfYear(),
                'end' => now()->clone()->endOfYear(),
            ],
            default => ['start' => null, 'end' => null],
        };
    }
}
