<?php

namespace App\Filament\Pages\Reports;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class ChapterReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected string $view = 'filament.pages.reports.chapter-report';

    protected static ?string $title = 'Chapter Report';

    protected static ?string $navigationLabel = 'Chapter Report';

    protected static ?string $slug = 'chapter-report';

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    public string $asOfDate;

    public array $chapters = [];

    public ?string $selectedChapter = null;

    public array $summary = [
        'total_members' => 0,
        'total_active' => 0,
        'total_inactive' => 0,
        'regular_members' => 0,
        'regular_active' => 0,
        'regular_inactive' => 0,
        'trainee_members' => 0,
        'trainee_active' => 0,
        'trainee_inactive' => 0,
        'life_members' => 0,
        'life_active' => 0,
        'life_inactive' => 0,
        'good_standing' => null,
        'delinquent' => null,
        'membership_types' => [],
    ];

    public function mount(): void
    {
        $this->asOfDate = now()->toDateString();
        $this->loadChapters();
    }

    protected function loadChapters(): void
    {
        $this->chapters = DB::connection('sqlsrv')
            ->table('chapters')
            ->select([
                'psa_chapter_code as code',
                'psa_chapter_desc as name',
            ])
            ->orderBy('psa_chapter_desc')
            ->get()
            ->map(fn ($chapter) => [
                'code' => $chapter->code,
                'name' => $chapter->name ?: $chapter->code,
            ])
            ->all();
    }

    public function selectChapter(string $chapter): void
    {
        if (! collect($this->chapters)->contains('code', $chapter)) {
            return;
        }

        $this->selectedChapter = $chapter;
        $this->loadSummary();
    }

    public function updatedAsOfDate(): void
    {
        $this->resetSummary();
    }

    public function generateReport(): void
    {
        $this->validate([
            'asOfDate' => ['required', 'date', 'before_or_equal:today'],
        ]);

        if ($this->selectedChapter) {
            $this->loadSummary();
        }
    }

    protected function loadSummary(): void
    {
        $rows = DB::connection('sqlsrv')->select(
            <<<'SQL'
                WITH fiscal_years AS (
                    SELECT fiscal_year
                    FROM (VALUES (2020), (2021), (2022), (2023),
                                 (2024), (2025), (2026), (2027)) AS years(fiscal_year)
                ),
                member_base AS (
                    SELECT
                        m.member_id_no,
                        m.psa_mem_type,
                        m.mem_stat,
                        mt.Memtype
                    FROM member AS m WITH (NOLOCK)
                    LEFT JOIN membership_type AS mt WITH (NOLOCK)
                        ON mt.Memtypecode = m.psa_mem_type
                    WHERE m.psa_chapter_code = ?
                    AND m.mem_last_name NOT IN ('Invalid', 'TEST')
                    AND m.psa_mem_type <> 'OT'
                ),
                annual_dues AS (
                    SELECT
                        t.fiscal_year,
                        CASE
                            WHEN t.item_code LIKE 'RM%' THEN 'RM'
                            WHEN t.item_code LIKE 'TM%' THEN 'TM'
                            WHEN t.item_code LIKE 'LM%' THEN 'LM'
                        END AS membership_type_code,
                        SUM(t.item_amount) AS total_due
                    FROM transaction_type_item AS t WITH (NOLOCK)
                    WHERE t.stat = 1
                    AND t.fiscal_year BETWEEN 2020 AND 2027
                    AND (
                        t.item_code LIKE 'RM%'
                        OR t.item_code LIKE 'TM%'
                        OR t.item_code LIKE 'LM%'
                    )
                    AND (
                        RIGHT(t.item_code, 4) IN ('MEMF', 'WFSA')
                        OR RIGHT(t.item_code, 3) IN ('DBF', 'LAF')
                    )
                    GROUP BY
                        t.fiscal_year,
                        CASE
                            WHEN t.item_code LIKE 'RM%' THEN 'RM'
                            WHEN t.item_code LIKE 'TM%' THEN 'TM'
                            WHEN t.item_code LIKE 'LM%' THEN 'LM'
                        END
                ),
                member_payments AS (
                    SELECT
                        pi.member_id_no,
                        pi.fiscal_year,
                        SUM(pi.amount_due) AS total_paid
                    FROM payment_items AS pi WITH (NOLOCK)
                    INNER JOIN payments AS p WITH (NOLOCK)
                        ON p.payment_ref_no = pi.payment_ref_no
                        AND p.member_id_no = pi.member_id_no
                    INNER JOIN member_base AS mb
                        ON mb.member_id_no = pi.member_id_no
                    WHERE pi.tran_code = 'MEMF'
                    AND pi.stat = 1
                    AND p.stat = 1
                    AND pi.fiscal_year BETWEEN 2020 AND 2027
                    AND (
                        pi.item_code LIKE 'RM%'
                        OR pi.item_code LIKE 'TM%'
                        OR pi.item_code LIKE 'LM%'
                    )
                    AND (
                        RIGHT(pi.item_code, 4) IN ('MEMF', 'WFSA')
                        OR RIGHT(pi.item_code, 3) IN ('DBF', 'LAF')
                    )
                    GROUP BY pi.member_id_no, pi.fiscal_year
                ),
                member_balances AS (
                    SELECT
                        mb.member_id_no,
                        SUM(ROUND(
                            COALESCE(ad.total_due, 0) - COALESCE(mp.total_paid, 0),
                            2
                        )) AS total_balance
                    FROM member_base AS mb
                    CROSS JOIN fiscal_years AS fy
                    LEFT JOIN annual_dues AS ad
                        ON ad.membership_type_code = mb.psa_mem_type
                        AND ad.fiscal_year = fy.fiscal_year
                    LEFT JOIN member_payments AS mp
                        ON mp.member_id_no = mb.member_id_no
                        AND mp.fiscal_year = fy.fiscal_year
                    GROUP BY mb.member_id_no
                )
                SELECT
                    mb.psa_mem_type AS membership_type_code,
                    COALESCE(NULLIF(mb.Memtype, ''), mb.psa_mem_type, 'Unknown')
                        AS membership_type_name,
                    SUM(CASE WHEN mb.mem_stat = 'Active' THEN 1 ELSE 0 END) AS active,
                    SUM(CASE
                        WHEN UPPER(LTRIM(RTRIM(COALESCE(mb.mem_stat, '')))) = 'INACTIVE'
                        THEN 1 ELSE 0
                    END) AS inactive,
                    SUM(CASE
                        WHEN UPPER(LTRIM(RTRIM(COALESCE(mb.mem_stat, '')))) = 'DECEASED'
                        THEN 1 ELSE 0
                    END) AS deceased,
                    SUM(CASE WHEN balances.total_balance <= 0.005 THEN 1 ELSE 0 END)
                        AS good_standing,
                    SUM(CASE WHEN balances.total_balance > 0.005 THEN 1 ELSE 0 END)
                        AS delinquent
                FROM member_base AS mb
                INNER JOIN member_balances AS balances
                    ON balances.member_id_no = mb.member_id_no
                GROUP BY mb.psa_mem_type, mb.Memtype
                ORDER BY mb.psa_mem_type
            SQL,
            [$this->selectedChapter]
        );

        $membershipTypes = collect($rows)->map(fn ($row) => [
            'code' => (string) $row->membership_type_code,
            'name' => (string) $row->membership_type_name,
            'active' => (int) $row->active,
            'inactive' => (int) $row->inactive,
            'deceased' => (int) $row->deceased,
            'good_standing' => (int) $row->good_standing,
            'delinquent' => (int) $row->delinquent,
        ])->all();

        $typeSummary = collect($membershipTypes);
        $countFor = fn (string $code, string $status): int => (int) (
            $typeSummary->firstWhere('code', $code)[$status] ?? 0
        );

        $this->summary = [
            'total_members' => $typeSummary->sum('active') + $typeSummary->sum('inactive'),
            'total_active' => $typeSummary->sum('active'),
            'total_inactive' => $typeSummary->sum('inactive'),
            'regular_members' => $countFor('RM', 'active') + $countFor('RM', 'inactive'),
            'regular_active' => $countFor('RM', 'active'),
            'regular_inactive' => $countFor('RM', 'inactive'),
            'trainee_members' => $countFor('TM', 'active') + $countFor('TM', 'inactive'),
            'trainee_active' => $countFor('TM', 'active'),
            'trainee_inactive' => $countFor('TM', 'inactive'),
            'life_members' => $countFor('LM', 'active') + $countFor('LM', 'inactive'),
            'life_active' => $countFor('LM', 'active'),
            'life_inactive' => $countFor('LM', 'inactive'),
            'good_standing' => $typeSummary->sum('good_standing'),
            'delinquent' => $typeSummary->sum('delinquent'),
            'membership_types' => $membershipTypes,
        ];
    }

    protected function resetSummary(): void
    {
        $this->selectedChapter = null;
        $this->summary = [
            'total_members' => 0,
            'total_active' => 0,
            'total_inactive' => 0,
            'regular_members' => 0,
            'regular_active' => 0,
            'regular_inactive' => 0,
            'trainee_members' => 0,
            'trainee_active' => 0,
            'trainee_inactive' => 0,
            'life_members' => 0,
            'life_active' => 0,
            'life_inactive' => 0,
            'good_standing' => null,
            'delinquent' => null,
            'membership_types' => [],
        ];
    }
}
