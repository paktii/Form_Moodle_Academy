<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'course133';

    public function up(): void
    {
        DB::connection($this->connection)->unprepared(<<<'SQL'
IF DB_NAME() <> N'academy_db1447'
    THROW 50123, 'This migration may run only on academy_db1447.', 1;

IF OBJECT_ID(N'[service_portal].[cc_cn_05_request_detail]', N'U') IS NOT NULL
    ALTER TABLE [service_portal].[cc_cn_05_request_detail]
        ALTER COLUMN [purpose_code] varchar(30) NULL;
SQL);
    }

    public function down(): void
    {
        DB::connection($this->connection)->unprepared(<<<'SQL'
IF DB_NAME() <> N'academy_db1447'
    THROW 50124, 'This migration may run only on academy_db1447.', 1;

IF OBJECT_ID(N'[service_portal].[cc_cn_05_request_detail]', N'U') IS NOT NULL
BEGIN
    UPDATE [service_portal].[cc_cn_05_request_detail]
    SET [purpose_code] = 'OTHER',
        [purpose_other] = COALESCE([purpose_other], N'รายการอุปกรณ์ตามไฟล์แนบ')
    WHERE [purpose_code] IS NULL;

    ALTER TABLE [service_portal].[cc_cn_05_request_detail]
        ALTER COLUMN [purpose_code] varchar(30) NOT NULL;
END;
SQL);
    }
};
