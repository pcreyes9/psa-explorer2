<?php

namespace Tests\Unit;

use App\Models\CMEProgram;
use App\Support\BulkRegisterCmeMembers;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BulkRegisterCmeMembersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
    }

    public function test_preview_assigns_new_references_for_existing_and_duplicate_values(): void
    {
        Schema::create('member', function (Blueprint $table): void {
            $table->string('member_id_no')->primary();
            $table->string('mem_last_name');
            $table->string('mem_first_name');
            $table->string('mem_middle_name')->nullable();
            $table->string('psa_mem_type');
        });

        Schema::create('cme_program_registration', function (Blueprint $table): void {
            $table->string('cme_program_code');
            $table->string('member_id_no');
            $table->string('payment_ref_no');
        });

        DB::table('member')->insert([
            ['member_id_no' => '101', 'mem_last_name' => 'A', 'mem_first_name' => 'One', 'psa_mem_type' => 'RM'],
            ['member_id_no' => '102', 'mem_last_name' => 'B', 'mem_first_name' => 'Two', 'psa_mem_type' => 'RM'],
            ['member_id_no' => '103', 'mem_last_name' => 'C', 'mem_first_name' => 'Three', 'psa_mem_type' => 'RM'],
            ['member_id_no' => '104', 'mem_last_name' => 'D', 'mem_first_name' => 'Four', 'psa_mem_type' => 'EM'],
        ]);

        DB::table('cme_program_registration')->insert([
            ['cme_program_code' => 'OLD', 'member_id_no' => '999', 'payment_ref_no' => 'TAKEN'],
            ['cme_program_code' => 'OLD', 'member_id_no' => '998', 'payment_ref_no' => 'V260010009'],
        ]);

        $preview = app(BulkRegisterCmeMembers::class)->preview(
            new CMEProgram([
                'cme_program_code' => 'CME001',
                'cme_year' => 2026,
            ]),
            ['103', '102', '101'],
            [
                '101' => 'TAKEN',
                '102' => 'DUPLICATE',
                '103' => 'DUPLICATE',
            ],
        );

        $referencesByMember = collect($preview['eligible'])
            ->keyBy('member_id_no')
            ->map(fn (array $member) => $member['payment_ref_no']);

        $this->assertSame('V260010010', $referencesByMember['101']);
        $this->assertSame('DUPLICATE', $referencesByMember['102']);
        $this->assertSame('V260010011', $referencesByMember['103']);
        $this->assertSame(2, $preview['payment_references_reassigned']);
        $this->assertCount(3, array_unique($referencesByMember->all()));
        $this->assertSame(2, DB::table('cme_program_registration')->count());
        $emPreview = app(BulkRegisterCmeMembers::class)->preview(
            new CMEProgram([
                'cme_program_code' => 'CME001',
                'cme_year' => 2026,
            ]),
            ['104'],
            ['104' => 'EM-REF'],
        );
        $this->assertSame('EM', $emPreview['eligible'][0]['membership_type']);
    }
}
