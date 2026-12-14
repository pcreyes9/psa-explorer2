<?php

namespace App\Exports;

use App\Support\CMEAttendanceRecords;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithTitle;

class CMEAttendanceSummarySheet extends CMEAttendanceSheet implements WithTitle
{
    public function __construct(
        protected string $programCode,
        protected string $programYear
    ) {
    }

    public function collection(): Collection
    {
        return CMEAttendanceRecords::uniqueAttendeesForProgram($this->programCode, $this->programYear)
            ->get()
            ->map(fn ($attendee) => [
                (string) $attendee->member_id_no,
                self::memberName($attendee),
                $attendee->mem_type ?? '',
            ]);
    }
    public function headings(): array
    {
        return ['Member ID No.', 'Name', 'Member Type'];
    }

    public function title(): string
    {
        return 'Summary';
    }
}
