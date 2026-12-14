<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class CMEAttendanceRecords
{
    public static function forProgram(string $programCode, string $programYear): Builder
    {
        $columns = [
            'cme_year',
            'cme_program_code',
            'member_id_no',
            'first_name',
            'middle_name',
            'last_name',
            'mem_type',
            'time_in',
            'time_out',
            'date',
            'remarks',
        ];

        return DB::connection('sqlsrv')
            ->table('cme_attendance')
            ->where('cme_program_code', $programCode)
            ->where('cme_year', $programYear)
            ->select($columns)
            ->selectRaw("'cme_attendance' AS source_table, id AS source_id");
    }

    public static function uniqueAttendeesForProgram(string $programCode, string $programYear): Builder
    {
        $rankedAttendees = DB::connection('sqlsrv')
            ->query()
            ->fromSub(self::forProgram($programCode, $programYear), 'attendance_records')
            ->select('attendance_records.*')
            ->selectRaw(<<<'SQL'
                ROW_NUMBER() OVER (
                    PARTITION BY attendance_records.member_id_no
                    ORDER BY
                        attendance_records.[date],
                        attendance_records.time_in,
                        attendance_records.source_table,
                        attendance_records.source_id
                ) AS attendee_rank
            SQL);

        return DB::connection('sqlsrv')
            ->query()
            ->fromSub($rankedAttendees, 'ranked_attendees')
            ->where('attendee_rank', 1)
            ->select([
                'member_id_no',
                'first_name',
                'middle_name',
                'last_name',
                'mem_type',
            ])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('member_id_no');
    }

    public static function uniqueAttendeesForDate(
        string $programCode,
        string $programYear,
        string $attendanceDate
    ): Builder {
        $rankedAttendees = DB::connection('sqlsrv')
            ->query()
            ->fromSub(
                self::forProgram($programCode, $programYear)
                    ->where('date', $attendanceDate),
                'attendance_records'
            )
            ->select('attendance_records.*')
            ->selectRaw(<<<'SQL'
                ROW_NUMBER() OVER (
                    PARTITION BY attendance_records.member_id_no
                    ORDER BY
                        CASE WHEN attendance_records.source_table = 'cme_attendance' THEN 0 ELSE 1 END,
                        attendance_records.source_id
                ) AS attendee_rank
            SQL);

        return DB::connection('sqlsrv')
            ->query()
            ->fromSub($rankedAttendees, 'ranked_attendees')
            ->where('attendee_rank', 1)
            ->select([
                'member_id_no',
                'first_name',
                'middle_name',
                'last_name',
                'mem_type',
            ])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('member_id_no');
    }
}
