<?php

namespace App\Livewire;

use App\Services\ActivityQuery;
use App\Services\StatsReport;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Stats')]
class Stats extends Component
{
    #[Url]
    public string $preset = 'last7';

    public function mount(): void
    {
        if (! in_array($this->preset, ['last7', 'last30', 'last365', 'all'], true)) {
            $this->preset = 'last7';
        }
    }

    public function render()
    {
        if (! in_array($this->preset, ['last7', 'last30', 'last365', 'all'], true)) {
            $this->preset = 'last7';
        }

        [$from, $to] = ActivityQuery::preset($this->preset);
        $report = new StatsReport(new ActivityQuery(from: $from, to: $to));

        return view('livewire.stats', [
            'from' => $from,
            'to' => $to,
            'snapshot' => $report->snapshot(),
            'period' => $report->period(),
            'charts' => $report->charts(),
            'movements' => $report->movements(),
            'reports' => $report->reports(),
        ]);
    }
}
