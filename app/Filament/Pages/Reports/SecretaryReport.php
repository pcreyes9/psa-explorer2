<?php

namespace App\Filament\Pages\Reports;

use BackedEnum;
use App\Exports\SecretaryChapterMembershipStatusExport;
use Carbon\Carbon;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Actions\Action;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class SecretaryReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.pages.reports.secretary-report';

    protected static ?string $title = "Secretary's Report";

    protected static ?string $navigationLabel = "Secretary's Report";

    protected static ?string $slug = 'secretary-report';

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 3;

    public string $reportMonth = '';

    public array $membershipStatus = [];
    public array $chapterMembershipStatus = [];

    public array $statusTotals = [];

    public array $statusPercentages = [];

    public array $reclassification = [];

    public int $reclassificationTotal = 0;
    public int $newMembersCount = 0;
    public ?string $selectedReclassification = null;
    public array $reclassificationMembers = [];
    public bool $showReclassificationModal = false;
    public string $selectedReclassificationLabel = '';
    public int $qualifiedFiscalYear = 2027;

    public function showReclassificationMembers(string $classCode): void
    {
        $classification = collect($this->reclassification)
            ->firstWhere('class_code', $classCode);

        if (! $classification) {
            return;
        }

        $monthStart = Carbon::createFromFormat('Y-m', $this->reportMonth)->startOfMonth();

        $this->selectedReclassification = $classCode;
        $this->selectedReclassificationLabel = $classification['class_label'] ?? $classCode;
        $this->reclassificationMembers = DB::connection('sqlsrv')
            ->table('member_classification as mc')
            ->join('member as m', 'm.member_id_no', '=', 'mc.member_id_no')
            ->distinct()
            ->where('mc.class_code', $classCode)
            ->where('mc.class_date', '>=', $monthStart->toDateString())
            ->where('mc.class_date', '<', $monthStart->copy()->addMonth()->toDateString())
            ->select([
                'm.member_id_no',
                'm.mem_last_name',
                'm.mem_first_name',
                'm.mem_middle_name',
            ])
            ->orderBy('m.mem_last_name')
            ->orderBy('m.mem_first_name')
            ->get()
            ->map(fn ($member) => [
                'member_id_no' => $member->member_id_no,
                'name' => trim(implode(' ', array_filter([
                    $member->mem_last_name,
                    $member->mem_first_name,
                    $member->mem_middle_name,
                ]))),
            ])
            ->all();

        $this->showReclassificationModal = true;
    }

    public function showNewMembers(): void
    {
        $monthStart = Carbon::createFromFormat('Y-m', $this->reportMonth)->startOfMonth();
        $monthEnd = $monthStart->copy()->addMonth();

        $this->selectedReclassification = null;
        $this->selectedReclassificationLabel = 'New Members (datejoin)';
        $this->reclassificationMembers = DB::connection('sqlsrv')
            ->table('member')
            ->where('datejoin', '>=', $monthStart->toDateString())
            ->where('datejoin', '<', $monthEnd->toDateString())
            ->whereIn('psa_mem_type', ['EM', 'HM', 'LM', 'RM', 'TM'])
            ->whereNotIn('mem_last_name', ['Invalid', 'TEST'])
            ->where('psa_chapter_code', '<>', '-')
            ->select([
                'member_id_no',
                'mem_last_name',
                'mem_first_name',
                'mem_middle_name',
            ])
            ->orderBy('mem_last_name')
            ->orderBy('mem_first_name')
            ->get()
            ->map(fn ($member) => [
                'member_id_no' => $member->member_id_no,
                'name' => trim(implode(' ', array_filter([
                    $member->mem_last_name,
                    $member->mem_first_name,
                    $member->mem_middle_name,
                ]))),
            ])
            ->all();

        $this->showReclassificationModal = true;
    }

    public function closeReclassificationModal(): void
    {
        $this->showReclassificationModal = false;
        $this->selectedReclassification = null;
        $this->selectedReclassificationLabel = '';
        $this->reclassificationMembers = [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportChapterMembershipStatus')
                ->label('Export Chapter Membership Status')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => Excel::download(
                    new SecretaryChapterMembershipStatusExport(
                        $this->chapterMembershipStatus,
                        $this->reportMonth
                    ),
                    "Secretary Chapter Membership Status {$this->reportMonth}.xlsx"
                )),
        ];
    }

    public function mount(): void
    {
        $this->reportMonth = Carbon::now()->format('Y-m');
        $this->generateReport();
    }

    public function updatedReportMonth(): void
    {
        $this->generateReport();
    }

    public function generateReport(): void
    {
        $this->validate([
            'reportMonth' => ['required', 'date_format:Y-m'],
        ]);
        $this->closeReclassificationModal();

        $reportMonthStart = Carbon::createFromFormat('Y-m', $this->reportMonth)->startOfMonth();
        $reportMonthEnd = $reportMonthStart->copy()->addMonth();
        $paymentCutoff = $reportMonthEnd;
        $this->qualifiedFiscalYear = $reportMonthStart->month >= 10
            ? $reportMonthStart->year + 1
            : $reportMonthStart->year;

        $this->loadMembershipStatus(
            $reportMonthStart,
            $reportMonthEnd,
            $paymentCutoff,
            $this->qualifiedFiscalYear
        );
        $this->loadReclassification($reportMonthStart, $reportMonthEnd);
        $this->loadNewMembersCount($reportMonthStart, $reportMonthEnd);
    }

    protected function loadMembershipStatus(
        Carbon $monthStart,
        Carbon $nextMonthStart,
        Carbon $paymentCutoff,
        int $fiscalYear
    ): void {
        $rows = DB::connection('sqlsrv')->select(
            <<<'SQL'
                WITH month_reclassification AS (
                    SELECT DISTINCT member_id_no
                    FROM member_classification WITH (NOLOCK)
                    WHERE class_code = 'TMTORM'
                    AND class_date >= ?
                    AND class_date < ?
                ),
                prior_status_change AS (
                    SELECT member_id_no, class_code
                    FROM (
                        SELECT
                            member_id_no,
                            class_code,
                            ROW_NUMBER() OVER (
                                PARTITION BY member_id_no
                                ORDER BY class_date DESC, class_code
                            ) AS change_order
                        FROM member_classification WITH (NOLOCK)
                        WHERE class_code IN ('TORETD', 'TODECE', 'INTOAC', 'ACTOIN')
                        AND class_date < ?
                    ) AS changes
                    WHERE change_order = 1
                ),
                future_status_change AS (
                    SELECT member_id_no, class_code
                    FROM (
                        SELECT
                            member_id_no,
                            class_code,
                            ROW_NUMBER() OVER (
                                PARTITION BY member_id_no
                                ORDER BY class_date, class_code
                            ) AS change_order
                        FROM member_classification WITH (NOLOCK)
                        WHERE class_code IN ('TORETD', 'TODECE', 'INTOAC', 'ACTOIN')
                        AND class_date >= ?
                    ) AS changes
                    WHERE change_order = 1
                ),
                member_base AS (
                    SELECT
                        m.member_id_no,
                        m.mem_dbfstat,
                        m.psa_chapter_code AS chapter_code,
                        CASE
                            WHEN m.psa_mem_type = 'TM'
                                AND reclassification.member_id_no IS NOT NULL
                            THEN 'RM'
                            ELSE m.psa_mem_type
                        END AS membership_type_code,
                        CASE
                            WHEN prior_change.class_code IS NOT NULL THEN
                                CASE prior_change.class_code
                                    WHEN 'TORETD' THEN 'RETIRED'
                                    WHEN 'TODECE' THEN 'DECEASED'
                                    WHEN 'INTOAC' THEN 'ACTIVE'
                                    WHEN 'ACTOIN' THEN 'INACTIVE'
                                END
                            WHEN future_change.class_code IS NOT NULL THEN
                                CASE future_change.class_code
                                    WHEN 'TORETD' THEN 'ACTIVE'
                                    WHEN 'TODECE' THEN 'ACTIVE'
                                    WHEN 'INTOAC' THEN 'INACTIVE'
                                    WHEN 'ACTOIN' THEN 'ACTIVE'
                                END
                            ELSE UPPER(LTRIM(RTRIM(COALESCE(m.mem_stat, ''))))
                        END AS report_status
                    FROM member AS m WITH (NOLOCK)
                    LEFT JOIN month_reclassification AS reclassification
                        ON reclassification.member_id_no = m.member_id_no
                    LEFT JOIN prior_status_change AS prior_change
                        ON prior_change.member_id_no = m.member_id_no
                    LEFT JOIN future_status_change AS future_change
                        ON future_change.member_id_no = m.member_id_no
                    WHERE m.psa_mem_type IN ('EM', 'HM', 'LM', 'RM', 'TM')
                    AND m.mem_last_name NOT IN ('Invalid', 'TEST')
                    AND m.psa_chapter_code <> '-'
                ),
                qualifying_payments AS (
                    SELECT mb.member_id_no
                    FROM member_base AS mb
                    INNER JOIN payment_items AS pi WITH (NOLOCK)
                        ON pi.member_id_no = mb.member_id_no
                    INNER JOIN payments AS p WITH (NOLOCK)
                        ON p.payment_ref_no = pi.payment_ref_no
                    WHERE pi.tran_code = 'MEMF'
                    AND pi.fiscal_year = ?
                    AND pi.stat = 1
                    AND p.payment_date < ?
                    GROUP BY mb.member_id_no, mb.membership_type_code, mb.mem_dbfstat
                    HAVING SUM(pi.amount_due) >= CASE
                        WHEN mb.membership_type_code = 'RM' AND mb.mem_dbfstat = 1 THEN 4000
                        WHEN mb.membership_type_code = 'RM' THEN 4300
                        WHEN mb.membership_type_code = 'LM' AND mb.mem_dbfstat = 1 THEN 750
                        WHEN mb.membership_type_code = 'LM' THEN 1050
                        WHEN mb.membership_type_code = 'TM' THEN 3800
                        ELSE 4300
                    END
                )
                SELECT
                    mb.chapter_code,
                    COALESCE(NULLIF(ch.psa_chapter_desc, ''), mb.chapter_code) AS chapter_name,
                    mb.membership_type_code,
                    SUM(CASE
                        WHEN mb.report_status = 'ACTIVE'
                            AND qp.member_id_no IS NOT NULL
                            AND mb.mem_dbfstat = 1
                        THEN 1 ELSE 0
                    END) AS active_good_standing_dbf,
                    SUM(CASE
                        WHEN mb.report_status = 'ACTIVE'
                            AND qp.member_id_no IS NOT NULL
                            AND (mb.mem_dbfstat IS NULL OR mb.mem_dbfstat <> 1)
                        THEN 1 ELSE 0
                    END) AS active_good_standing_non_dbf,
                    SUM(CASE
                        WHEN mb.report_status = 'ACTIVE'
                            AND qp.member_id_no IS NOT NULL
                        THEN 1 ELSE 0
                    END) AS active_good_standing,
                    SUM(CASE
                        WHEN mb.report_status = 'ACTIVE'
                            AND qp.member_id_no IS NULL
                        THEN 1 ELSE 0
                    END) AS active_delinquent,
                    SUM(CASE
                        WHEN mb.report_status = 'RETIRED'
                        THEN 1 ELSE 0
                    END) AS retired,
                    SUM(CASE
                        WHEN mb.report_status = 'DECEASED'
                        THEN 1 ELSE 0
                    END) AS deceased,
                    SUM(CASE
                        WHEN mb.report_status = 'INACTIVE'
                        THEN 1 ELSE 0
                    END) AS inactive,
                    SUM(CASE
                        WHEN mb.report_status IN ('ACTIVE', 'RETIRED', 'DECEASED', 'INACTIVE')
                        THEN 1 ELSE 0
                    END) AS total
                FROM member_base AS mb
                LEFT JOIN qualifying_payments AS qp
                    ON qp.member_id_no = mb.member_id_no
                LEFT JOIN chapters AS ch WITH (NOLOCK)
                    ON ch.psa_chapter_code = mb.chapter_code
                GROUP BY mb.chapter_code, ch.psa_chapter_desc, mb.membership_type_code
                ORDER BY mb.chapter_code,
                    CASE mb.membership_type_code
                        WHEN 'EM' THEN 1
                        WHEN 'HM' THEN 2
                        WHEN 'LM' THEN 3
                        WHEN 'RM' THEN 4
                        WHEN 'TM' THEN 5
                        ELSE 6
                    END
            SQL,
            [
                $monthStart->toDateString(),
                $nextMonthStart->toDateString(),
                $nextMonthStart->toDateString(),
                $nextMonthStart->toDateString(),
                $fiscalYear,
                $paymentCutoff->toDateString(),
            ]
        );

        $typeLabels = [
            'EM' => 'Emeritus Member',
            'HM' => 'Honorary Member',
            'LM' => 'Life Member',
            'RM' => 'Regular Member',
            'TM' => 'Trainee Member',
        ];
        $sumColumns = [
            'active_good_standing_dbf',
            'active_good_standing_non_dbf',
            'active_good_standing',
            'active_delinquent',
            'retired',
            'deceased',
            'inactive',
            'total',
        ];
        $rowsByType = collect($rows)
            ->groupBy('membership_type_code')
            ->map(fn ($typeRows) => (object) collect($sumColumns)
                ->mapWithKeys(fn (string $column) => [$column => $typeRows->sum($column)])
                ->all());

        $this->chapterMembershipStatus = collect($rows)
            ->groupBy('chapter_code')
            ->map(function ($chapterRows) use ($typeLabels): array {
                $firstRow = $chapterRows->first();
                $rowsByChapterType = $chapterRows->keyBy('membership_type_code');

                return [
                    'code' => (string) $firstRow->chapter_code,
                    'name' => (string) $firstRow->chapter_name,
                    'membership_types' => collect($typeLabels)
                        ->map(function (string $name, string $code) use ($rowsByChapterType): array {
                            $row = $rowsByChapterType->get($code);

                            return [
                                'code' => $code,
                                'name' => $name,
                                'active_good_standing_dbf' => (int) ($row->active_good_standing_dbf ?? 0),
                                'active_good_standing_non_dbf' => (int) ($row->active_good_standing_non_dbf ?? 0),
                                'active_good_standing' => (int) ($row->active_good_standing ?? 0),
                                'active_delinquent' => (int) ($row->active_delinquent ?? 0),
                                'retired' => (int) ($row->retired ?? 0),
                                'deceased' => (int) ($row->deceased ?? 0),
                                'inactive' => (int) ($row->inactive ?? 0),
                                'total' => (int) ($row->total ?? 0),
                            ];
                        })
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();

        $this->membershipStatus = collect($typeLabels)
            ->map(fn (string $name, string $code) => [
                'code' => $code,
                'name' => $name,
                'active_good_standing_dbf' => (int) ($rowsByType->get($code)->active_good_standing_dbf ?? 0),
                'active_good_standing_non_dbf' => (int) ($rowsByType->get($code)->active_good_standing_non_dbf ?? 0),
                'active_good_standing' => (int) ($rowsByType->get($code)->active_good_standing ?? 0),
                'active_delinquent' => (int) ($rowsByType->get($code)->active_delinquent ?? 0),
                'retired' => (int) ($rowsByType->get($code)->retired ?? 0),
                'deceased' => (int) ($rowsByType->get($code)->deceased ?? 0),
                'inactive' => (int) ($rowsByType->get($code)->inactive ?? 0),
                'total' => (int) ($rowsByType->get($code)->total ?? 0),
            ])
            ->values()
            ->all();
 
        $columns = [
            'active_delinquent',
            'active_good_standing',
            'active_good_standing_dbf',
            'active_good_standing_non_dbf',
            'retired',
            'deceased',
            'inactive',
            'total',
        ];
        $this->statusTotals = array_fill_keys($columns, 0);

        foreach ($this->membershipStatus as $row) {
            foreach ($columns as $column) {
                $this->statusTotals[$column] += $row[$column];
            }
        }

        $denominator = $this->statusTotals['total'];
        $this->statusPercentages = array_map(
            fn (string $column): float => $denominator > 0
                ? ($this->statusTotals[$column] / $denominator) * 100
                : 0,
            $columns
        );
        $this->statusPercentages = array_combine($columns, $this->statusPercentages);
    }

    protected function loadReclassification(Carbon $from, Carbon $to): void
    {
        $classLabels = [
            'TMTORM' => 'Trainee to Regular',
            'TORETD' => 'Member to Retired',
            'TODECE' => 'Member to Deceased',
            'INTOAC' => 'Inactive to Active',
            'ACTOIN' => 'Active to Inactive',
        ];

        $this->reclassification = DB::connection('sqlsrv')
            ->table('member_classification')
            ->selectRaw('class_code, COUNT(*) AS total_count')
            ->where('class_date', '>=', $from->toDateString())
            ->where('class_date', '<', $to->toDateString())
            ->groupBy('class_code')
            ->orderByDesc('total_count')
            ->get()
            ->map(fn ($row) => [
                'class_code' => $row->class_code ?: 'Unspecified',
                'class_label' => $classLabels[$row->class_code] ?? null,
                'total_count' => (int) $row->total_count,
            ])
            ->all();

        $this->reclassificationTotal = (int) collect($this->reclassification)->sum('total_count');
    }

    protected function loadNewMembersCount(Carbon $from, Carbon $to): void
    {
        $this->newMembersCount = DB::connection('sqlsrv')
            ->table('member')
            ->where('datejoin', '>=', $from->toDateString())
            ->where('datejoin', '<', $to->toDateString())
            ->whereIn('psa_mem_type', ['EM', 'HM', 'LM', 'RM', 'TM'])
            ->whereNotIn('mem_last_name', ['Invalid', 'TEST'])
            ->where('psa_chapter_code', '<>', '-')
            ->count();
    }
}
