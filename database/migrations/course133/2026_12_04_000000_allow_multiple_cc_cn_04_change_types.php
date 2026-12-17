<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'course133';

    public function up(): void
    {
        $database = DB::connection($this->connection);

        $database->unprepared(<<<'SQL'
IF DB_NAME() <> N'academy_db1447'
    THROW 50131, 'This migration may run only on academy_db1447.', 1;

IF OBJECT_ID(N'[service_portal].[cc_cn_04_request_detail]', N'U') IS NOT NULL
BEGIN
    IF EXISTS (SELECT 1 FROM sys.check_constraints WHERE [name] = N'CK_sp_cn04_cancel_mail')
        ALTER TABLE [service_portal].[cc_cn_04_request_detail] DROP CONSTRAINT [CK_sp_cn04_cancel_mail];
    IF EXISTS (SELECT 1 FROM sys.check_constraints WHERE [name] = N'CK_sp_cn04_new_mail')
        ALTER TABLE [service_portal].[cc_cn_04_request_detail] DROP CONSTRAINT [CK_sp_cn04_new_mail];
    IF EXISTS (SELECT 1 FROM sys.check_constraints WHERE [name] = N'CK_sp_cn04_change_type')
        ALTER TABLE [service_portal].[cc_cn_04_request_detail] DROP CONSTRAINT [CK_sp_cn04_change_type];
END;
SQL);

        // SQL Server compiles a whole batch before executing it, so adding the
        // column must complete before a later batch can reference the column.
        $database->unprepared(<<<'SQL'
IF OBJECT_ID(N'[service_portal].[cc_cn_04_request_detail]', N'U') IS NOT NULL
   AND COL_LENGTH(N'service_portal.cc_cn_04_request_detail', N'cancel_group_mail') IS NULL
    ALTER TABLE [service_portal].[cc_cn_04_request_detail] ADD [cancel_group_mail] varchar(100) NULL;
SQL);

        $database->unprepared(<<<'SQL'
IF OBJECT_ID(N'[service_portal].[cc_cn_04_request_detail]', N'U') IS NOT NULL
BEGIN
    UPDATE [service_portal].[cc_cn_04_request_detail]
    SET [cancel_group_mail] = [current_group_mail], [current_group_mail] = NULL
    WHERE [change_type] = 'CANCEL' AND [cancel_group_mail] IS NULL;

    ALTER TABLE [service_portal].[cc_cn_04_request_detail] ALTER COLUMN [change_type] varchar(100) NOT NULL;

    ALTER TABLE [service_portal].[cc_cn_04_request_detail] ADD
        CONSTRAINT [CK_sp_cn04_change_type] CHECK ([change_type] IN ('RENAME', 'CHANGE_ADMIN', 'CANCEL', 'RENAME,CHANGE_ADMIN', 'RENAME,CANCEL', 'CHANGE_ADMIN,CANCEL', 'RENAME,CHANGE_ADMIN,CANCEL')),
        CONSTRAINT [CK_sp_cn04_new_mail] CHECK ([change_type] NOT LIKE '%RENAME%' OR ([current_group_mail] IS NOT NULL AND [new_group_mail] IS NOT NULL)),
        CONSTRAINT [CK_sp_cn04_cancel_mail] CHECK ([change_type] NOT LIKE '%CANCEL%' OR [cancel_group_mail] IS NOT NULL);
END;
SQL);
    }

    public function down(): void
    {
        DB::connection($this->connection)->unprepared(<<<'SQL'
IF DB_NAME() <> N'academy_db1447'
    THROW 50132, 'This migration may run only on academy_db1447.', 1;

IF OBJECT_ID(N'[service_portal].[cc_cn_04_request_detail]', N'U') IS NOT NULL
BEGIN
    IF EXISTS (SELECT 1 FROM [service_portal].[cc_cn_04_request_detail] WHERE [change_type] LIKE '%,%')
        THROW 50133, 'Cannot roll back while CC-CN-04 requests contain multiple change types.', 1;

    IF EXISTS (SELECT 1 FROM sys.check_constraints WHERE [name] = N'CK_sp_cn04_cancel_mail')
        ALTER TABLE [service_portal].[cc_cn_04_request_detail] DROP CONSTRAINT [CK_sp_cn04_cancel_mail];
    IF EXISTS (SELECT 1 FROM sys.check_constraints WHERE [name] = N'CK_sp_cn04_new_mail')
        ALTER TABLE [service_portal].[cc_cn_04_request_detail] DROP CONSTRAINT [CK_sp_cn04_new_mail];
    IF EXISTS (SELECT 1 FROM sys.check_constraints WHERE [name] = N'CK_sp_cn04_change_type')
        ALTER TABLE [service_portal].[cc_cn_04_request_detail] DROP CONSTRAINT [CK_sp_cn04_change_type];

    UPDATE [service_portal].[cc_cn_04_request_detail]
    SET [current_group_mail] = [cancel_group_mail]
    WHERE [change_type] = 'CANCEL' AND [current_group_mail] IS NULL;

    ALTER TABLE [service_portal].[cc_cn_04_request_detail] DROP COLUMN [cancel_group_mail];
    ALTER TABLE [service_portal].[cc_cn_04_request_detail] ALTER COLUMN [change_type] varchar(30) NOT NULL;
    ALTER TABLE [service_portal].[cc_cn_04_request_detail] ADD
        CONSTRAINT [CK_sp_cn04_change_type] CHECK ([change_type] IN ('RENAME', 'CHANGE_ADMIN', 'CANCEL')),
        CONSTRAINT [CK_sp_cn04_new_mail] CHECK ([change_type] <> 'RENAME' OR [new_group_mail] IS NOT NULL);
END;
SQL);
    }
};
