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
    THROW 50121, 'This migration may run only on academy_db1447.', 1;

IF OBJECT_ID(N'[service_portal].[cc_cn_04_request_detail]', N'U') IS NOT NULL
    ALTER TABLE [service_portal].[cc_cn_04_request_detail]
        ALTER COLUMN [current_group_mail] varchar(100) NULL;
SQL);
    }

    public function down(): void
    {
        DB::connection($this->connection)->unprepared(<<<'SQL'
IF DB_NAME() <> N'academy_db1447'
    THROW 50122, 'This migration may run only on academy_db1447.', 1;

IF OBJECT_ID(N'[service_portal].[cc_cn_04_request_detail]', N'U') IS NOT NULL
BEGIN
    UPDATE [service_portal].[cc_cn_04_request_detail]
    SET [current_group_mail] = ''
    WHERE [current_group_mail] IS NULL;

    ALTER TABLE [service_portal].[cc_cn_04_request_detail]
        ALTER COLUMN [current_group_mail] varchar(100) NOT NULL;
END;
SQL);
    }
};
