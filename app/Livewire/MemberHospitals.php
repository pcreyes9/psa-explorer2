<?php

namespace App\Livewire;

use App\Models\MemberHospital;
use Livewire\Attributes\Locked;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class MemberHospitals extends Component
{
    #[Locked]
    public string $memberId;

    public function mount(string $memberId): void
    {
        $this->memberId = $memberId;
    }

    public function render(): View
    {
        $hospitals = MemberHospital::query()
            ->where('member_id_no', $this->memberId)
            ->select([
                'member_id_no',
                'hospital',
                'hosp_designation',
                'hosp_address',
                'hosp_days',
                'hosp_hours',
                'hosp_tel_no',
                'hosp_primary',
            ])
            ->orderByDesc('hosp_primary')
            ->orderBy('hospital')
            ->get();

        return view('filament.members.hospitals', compact('hospitals'));
    }
}
