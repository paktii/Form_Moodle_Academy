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
    THROW 50125, 'This migration may run only on academy_db1447.', 1;

IF OBJECT_ID(N'[service_portal].[cc_cn_05_request_detail]', N'U') IS NOT NULL
    ALTER TABLE [service_portal].[cc_cn_05_request_detail]
        ALTER COLUMN [mac_address] varchar(255) NULL;
SQL);
    }

    public function down(): void
    {
        DB::connection($this->connection)->unprepared(<<<'SQL'
IF DB_NAME() <> N'academy_db1447'
    THROW 50126, 'This migration may run only on academy_db1447.', 1;

IF OBJECT_ID(N'[service_portal].[cc_cn_05_request_detail]', N'U') IS NOT NULL
BEGIN
    IF EXISTS (
        SELECT 1
        FROM [service_portal].[cc_cn_05_request_detail]
        WHERE LEN([mac_address]) > 17
    )
        THROW 50127, 'CC-CN-05 mac_address contains values longer than 17 characters.', 1;

    ALTER TABLE [service_portal].[cc_cn_05_request_detail]
        ALTER COLUMN [mac_address] varchar(17) NULL;
END;
SQL);
    }
};
