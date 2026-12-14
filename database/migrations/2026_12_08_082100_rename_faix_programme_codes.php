<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FAIX programmes use their own UTeM codes: BITI → BAXI (Artificial
 * Intelligence) and BITZ → BAXZ (Computer Security). Existing students and
 * the "eligible programmes" of internship positions are updated, and those
 * students move to FAIX.
 */
return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private const RENAMED = [
        'BITI' => 'BAXI',
        'BITZ' => 'BAXZ',
    ];

    public function up(): void
    {
        foreach (self::RENAMED as $old => $new) {
            $this->rename($old, $new, 'FAIX');
        }
    }

    public function down(): void
    {
        foreach (self::RENAMED as $old => $new) {
            $this->rename($new, $old, 'FTMK');
        }
    }

    private function rename(string $from, string $to, string $faculty): void
    {
        DB::table('STUDENT')->where('programme', $from)->update(['programme' => $to, 'faculty' => $faculty]);

        DB::table('INTERNSHIP_POSITION')
            ->where('programmes', 'like', '%"'.$from.'"%')
            ->update(['programmes' => DB::raw("REPLACE(programmes, '\"{$from}\"', '\"{$to}\"')")]);
    }
};
