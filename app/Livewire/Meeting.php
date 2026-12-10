<?php

namespace App\Livewire;

use App\Livewire\Concerns\CreatesMentions;
use App\Livewire\Concerns\ManagesTasks;
use App\Models\ShareLink;
use App\Services\MeetingReport;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Meeting')]
class Meeting extends Component
{
    use CreatesMentions;
    use ManagesTasks;

    public ?string $shareUrl = null;

    #[Url]
    public string $window = 'last7';

    public function mount(): void
    {
        $this->window = $this->window === 'last14' ? 'last14' : 'last7';
        $this->refreshShareUrl();
    }

    public function updatedWindow(): void
    {
        $this->window = $this->window === 'last14' ? 'last14' : 'last7';
        $this->refreshShareUrl();
    }

    #[On('tasks-changed')]
    public function refreshMeeting(): void {}

    public function share(): void
    {
        ShareLink::open() ?? ShareLink::issue();
        $this->refreshShareUrl();
        $this->dispatch('copy-share-url', url: $this->shareUrl);
    }

    public function regenerate(): void
    {
        ShareLink::issue();
        $this->refreshShareUrl();
    }

    public function revoke(): void
    {
        ShareLink::query()->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $this->shareUrl = null;
    }

    public function render()
    {
        return view('livewire.meeting', [
            'report' => app(MeetingReport::class)->payload($this->window),
        ]);
    }

    private function refreshShareUrl(): void
    {
        $link = ShareLink::open();
        $this->shareUrl = $link
            ? route('presentation.show', ['token' => $link->token, 'window' => $this->window])
            : null;
    }
}
