<?php

namespace App\Exports;

use App\Support\CMEAttendanceRecords;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class CMEAttendanceExport implements WithMultipleSheets
{
    public function __construct(
        protected string $programCode,
        protected string $programYear
    ) {
    }

    public function sheets(): array
    {
        $sheets = [new CMEAttendanceSummarySheet($this->programCode, $this->programYear)];


        $dates = DB::connection('sqlsrv')
            ->query()
            ->fromSub(CMEAttendanceRecords::forProgram($this->programCode, $this->programYear), 'attendance')
            ->select('date')
            ->distinct()
            ->orderBy('date')
            ->pluck('date');
        foreach ($dates as $date) {
            $sheets[] = new CMEAttendanceDateSheet(
                $this->programCode,
                $this->programYear,
                (string) $date
            );
        }

        return $sheets;
    }
}
