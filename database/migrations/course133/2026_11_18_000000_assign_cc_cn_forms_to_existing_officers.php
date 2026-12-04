<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'course133';

    public function up(): void
    {
        if (! app()->environment(['local', 'uat'])) {
            return;
        }

        $connection = DB::connection($this->connection);
        $databaseName = $connection->selectOne('SELECT DB_NAME() AS [name]')->name ?? null;

        if ($databaseName !== 'academy_db1447') {
            throw new RuntimeException('This migration may run only on academy_db1447.');
        }

        $testOfficerPersonIds = collect((array) config('course-workflow.notifications.test_recipients', []))
            ->keys()
            ->map(fn ($personId) => (int) $personId)
            ->filter(fn ($personId) => $personId > 0)
            ->unique()
            ->values();
        $formTypeCodes = $connection->table('service_portal.form_type')
            ->whereIn('form_type_code', ['CC-CN-02', 'CC-CN-03', 'CC-CN-04', 'CC-CN-05', 'CC-CN-06'])
            ->where('is_active', 'Y')
            ->pluck('form_type_code');

        foreach ($testOfficerPersonIds as $personId) {
            foreach ($formTypeCodes as $formTypeCode) {
                $connection->table('service_portal.form_officer_assignment')->updateOrInsert([
                    'form_type_code' => $formTypeCode,
                    'officer_pers_id' => $personId,
                ], [
                    'is_active' => 'Y',
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep responsibility assignments because administrators may update them after this backfill.
    }
};
