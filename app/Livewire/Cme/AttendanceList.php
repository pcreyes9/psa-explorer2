<?php

namespace App\Livewire\Cme;

use App\Exports\CMEAttendanceExport;
use App\Support\CMEAttendanceRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceList extends Component
{
    use WithPagination;

    public string $programCode;

    public string $programYear;

    public string $search = '';
    public ?string $attendanceDate = null;

    public function updatedAttendanceDate(): void
    {
        if ($this->attendanceDate === '') {
            $this->attendanceDate = null;
        }

        $this->resetPage();
    }

    public function clearDateFilter(): void
    {
        $this->attendanceDate = null;
        $this->resetPage();
    }

    public function exportExcel()
    {
        return Excel::download(
            new CMEAttendanceExport($this->programCode, $this->programYear),
            "CME_Attendance_{$this->programCode}_{$this->programYear}.xlsx"
        );
    }

    public function mount(string $programCode, string $programYear): void
    {
        $this->programCode = $programCode;
        $this->programYear = $programYear;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $programAttendance = CMEAttendanceRecords::forProgram($this->programCode, $this->programYear);
        if ($this->attendanceDate) {
            $programAttendance->where('date', $this->attendanceDate);
        }

        $dailySummary = (clone $programAttendance)
            ->select('date')
            ->selectRaw('COUNT(*) AS attendance_records, COUNT(DISTINCT member_id_no) AS unique_attendees, COUNT(time_out) AS recorded_time_outs')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $summary = [
            'attendance_records' => (int) $dailySummary->sum('attendance_records'),
            'unique_attendees' => (int) (clone $programAttendance)->distinct()->count('member_id_no'),
            'attendance_days' => $dailySummary->count(),
            'recorded_time_outs' => (int) $dailySummary->sum('recorded_time_outs'),
        ];

        $query = clone $programAttendance;

        $search = trim($this->search);

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query
                    ->where('member_id_no', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('middle_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        $attendances = $query
            ->orderBy('date')
            ->orderBy('time_in')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('member_id_no')
            ->orderBy('source_table')
            ->orderBy('source_id')
            ->paginate(50);

        return view('livewire.cme.attendance-list', [
            'attendances' => $attendances,
            'summary' => $summary,
            'dailySummary' => $dailySummary,
        ]);
    }
}
