<?php

namespace App\Livewire\Concerns;

use App\Services\ActivityQuery;
use Carbon\Carbon;
use Carbon\CarbonInterface;

trait HasTimeRange
{
    public string $preset = 'week';

    public string $fromDate = '';

    public string $toDate = '';

    /**
     * @return array{0: ?CarbonInterface, 1: ?CarbonInterface}
     */
    protected function range(): array
    {
        if ($this->preset !== 'custom') {
            return ActivityQuery::preset($this->preset);
        }

        $from = $this->fromDate !== ''
            ? Carbon::parse($this->fromDate)->startOfDay()
            : now()->startOfMonth();
        $to = $this->toDate !== ''
            ? Carbon::parse($this->toDate)->endOfDay()
            : now()->endOfDay();

        if ($from->gt($to)) {
            return [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }
}
