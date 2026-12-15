<?php

namespace App\Livewire;

use App\Models\CMEProgram;
use App\Models\CMEProgramRegistration;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class MemberCmeRecords extends Component
{
    use WithPagination;

    #[Locked]
    public string $memberId;

    public function mount(string $memberId): void
    {
        $this->memberId = $memberId;
    }

    public function render(): View
    {
        $cmeRecords = CMEProgramRegistration::query()
            ->where('member_id_no', $this->memberId)
            ->select([
                'member_id_no',
                'cme_program_code',
                'payment_ref_no',
            ])
            ->with([
                'cmeProgram' => fn ($query) => $query->select([
                    'cme_program_code',
                    'cme_title',
                    'cme_topic',
                    'cme_program_type',
                    'cme_startdate',
                    'cme_enddate',
                    'cme_venue',
                ]),
            ])
            ->orderByDesc(
                CMEProgram::query()
                    ->select('cme_startdate')
                    ->whereColumn(
                        'cme_program.cme_program_code',
                        'cme_program_registration.cme_program_code',
                    ),
            )
            ->paginate(25, ['*'], 'cmePage');

        return view('filament.members.cme.records', compact('cmeRecords'));
    }
}
