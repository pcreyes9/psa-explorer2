<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RecentCmeDelegates extends Widget
{

    protected static ?int $sort = 3;
    protected string $view = 'filament.widgets.recent-cme-delegates';

    protected int|string|array $columnSpan = 'half';

    public string $programCode = '';

    public string $programTitle = 'No CME registrations yet';

    public ?string $latestRegistrationDate = null;

    public array $counts = [
        'regular_members' => 0,
        'trainee_members' => 0,
        'life_members' => 0,
        'non_members' => 0,
        'other_members' => 0,
        'total' => 0,
    ];

    public function mount(): void
    {
        $latestMemberRegistration = DB::table('cme_program_registration')
            ->select(['cme_program_code', 'cme_reg_date'])
            ->orderByDesc('cme_reg_date')
            ->first();

        $latestNonMemberRegistration = DB::table('cme_program_registrationNM')
            ->select(['cme_program_code', 'cme_reg_date'])
            ->orderByDesc('cme_reg_date')
            ->first();

        $latestRegistration = collect([
            $latestMemberRegistration,
            $latestNonMemberRegistration,
        ])
            ->filter(fn ($registration) => filled($registration?->cme_program_code))
            ->sortByDesc('cme_reg_date')
            ->first();

        if (! $latestRegistration) {
            return;
        }

        $this->programCode = $latestRegistration->cme_program_code;
        $this->programTitle = DB::table('cme_program')
            ->where('cme_program_code', $this->programCode)
            ->value('cme_title') ?: $this->programCode;
        $this->latestRegistrationDate = filled($latestRegistration->cme_reg_date)
            ? Carbon::parse($latestRegistration->cme_reg_date)->format('M d, Y')
            : null;

        $memberCounts = DB::table('cme_program_registration as r')
            ->join('member as m', 'm.member_id_no', '=', 'r.member_id_no')
            ->where('r.cme_program_code', $this->programCode)
            ->selectRaw('
                UPPER(LTRIM(RTRIM(m.psa_mem_type))) AS membership_type,
                COUNT(*) AS total
            ')
            ->groupByRaw('UPPER(LTRIM(RTRIM(m.psa_mem_type)))')
            ->pluck('total', 'membership_type');

        $regularMembers = (int) ($memberCounts['RM'] ?? 0);
        $traineeMembers = (int) ($memberCounts['TM'] ?? 0);
        $lifeMembers = (int) ($memberCounts['LM'] ?? 0);
        $otherMembers = (int) $memberCounts->except(['RM', 'TM', 'LM'])->sum();
        $nonMembers = DB::table('cme_program_registrationNM')
            ->where('cme_program_code', $this->programCode)
            ->count();

        $this->counts = [
            'regular_members' => $regularMembers,
            'trainee_members' => $traineeMembers,
            'life_members' => $lifeMembers,
            'non_members' => $nonMembers,
            'other_members' => $otherMembers,
            'total' => (int) $memberCounts->sum() + $nonMembers,
        ];
    }
}
