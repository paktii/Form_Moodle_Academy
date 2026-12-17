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
    THROW 50120, 'This migration may run only on academy_db1447.', 1;

BEGIN TRANSACTION;
BEGIN TRY
    IF NOT EXISTS (SELECT 1 FROM [service_portal].[form_type] WHERE [form_type_code] = 'CC-CN-02')
        INSERT INTO [service_portal].[form_type]
            ([form_type_code], [form_name_th], [short_name_th], [route_name], [current_version], [sort_order], [is_active])
        VALUES
            ('CC-CN-02', N'แบบฟอร์มขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)', N'ขอบัญชี Internet ID', 'network.internet-id.create', 1, 60, 'Y'),
            ('CC-CN-03', N'แบบฟอร์มขอใช้งาน Group mail', N'ขอใช้งาน Group mail', 'network.group-mail.create', 1, 70, 'Y'),
            ('CC-CN-04', N'แบบฟอร์มขอเปลี่ยนแปลงการใช้งาน Group mail', N'เปลี่ยนแปลง Group mail', 'network.group-mail-change.create', 1, 80, 'Y'),
            ('CC-CN-05', N'แบบฟอร์มขอ IP Address สำหรับอุปกรณ์ไอที', N'ขอ IP Address สำหรับอุปกรณ์', 'network.device-ip.create', 1, 90, 'Y'),
            ('CC-CN-06', N'แบบฟอร์มขอ IP Address สำหรับเครื่องคอมพิวเตอร์แม่ข่าย', N'ขอ IP Address สำหรับ Server', 'network.server-ip.create', 1, 100, 'Y');

    IF NOT EXISTS (SELECT 1 FROM [service_portal].[contact_role] WHERE [contact_role_code] = 'NETWORK_COORDINATOR')
        INSERT INTO [service_portal].[contact_role] ([contact_role_code], [contact_role_name_th], [is_active])
        VALUES
            ('NETWORK_COORDINATOR', N'ผู้ประสานงานบริการเครือข่าย', 'Y'),
            ('GROUP_MAIL_ADMIN', N'ผู้ดูแล Group mail', 'Y');

    IF NOT EXISTS (SELECT 1 FROM [service_portal].[document_type] WHERE [document_type_code] = 'CN02_ACCOUNT_LIST')
        INSERT INTO [service_portal].[document_type]
            ([document_type_code], [document_type_name_th], [allowed_mime_types], [max_file_size_bytes], [is_active])
        VALUES
            ('CN02_ACCOUNT_LIST', N'รายชื่อผู้ขอบัญชี Internet ID', N'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv', 10485760, 'Y'),
            ('CN02_OFFICER_RESULT', N'ผลการจัดสรรบัญชี Internet ID', N'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv', 10485760, 'Y'),
            ('CN05_DEVICE_LIST', N'รายการอุปกรณ์ที่ขอ IP Address', N'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv', 10485760, 'Y'),
            ('CN05_OFFICER_RESULT', N'ผลการจัดสรร IP Address สำหรับอุปกรณ์', N'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv', 10485760, 'Y'),
            ('CN06_SERVER_LIST', N'รายการเครื่องคอมพิวเตอร์แม่ข่ายที่ขอ IP Address', N'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv', 10485760, 'Y'),
            ('CN06_OFFICER_RESULT', N'ผลการจัดสรร IP Address สำหรับเครื่องคอมพิวเตอร์แม่ข่าย', N'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv', 10485760, 'Y');

    CREATE TABLE [service_portal].[cc_cn_02_request_detail]
    (
        [request_id] bigint NOT NULL,
        [purpose] nvarchar(max) NOT NULL,
        [account_count] int NOT NULL,
        [service_starts_on] date NOT NULL,
        [service_ends_on] date NOT NULL,
        [execution_detail] nvarchar(max) NULL,
        [created_at] datetime2 NOT NULL CONSTRAINT [DF_sp_cn02_created] DEFAULT (SYSDATETIME()),
        [updated_at] datetime2 NOT NULL CONSTRAINT [DF_sp_cn02_updated] DEFAULT (SYSDATETIME()),
        CONSTRAINT [PK_sp_cn02_detail] PRIMARY KEY ([request_id]),
        CONSTRAINT [CK_sp_cn02_count] CHECK ([account_count] > 0),
        CONSTRAINT [CK_sp_cn02_period] CHECK ([service_ends_on] >= [service_starts_on]),
        CONSTRAINT [FK_sp_cn02_request] FOREIGN KEY ([request_id]) REFERENCES [service_portal].[service_request] ([request_id]) ON DELETE CASCADE
    );

    CREATE TABLE [service_portal].[cc_cn_03_request_detail]
    (
        [request_id] bigint NOT NULL,
        [purpose] nvarchar(max) NOT NULL,
        [group_mail_local_part] varchar(100) NOT NULL,
        [service_starts_on] date NOT NULL,
        [service_ends_on] date NULL,
        [execution_detail] nvarchar(max) NULL,
        [created_at] datetime2 NOT NULL CONSTRAINT [DF_sp_cn03_created] DEFAULT (SYSDATETIME()),
        [updated_at] datetime2 NOT NULL CONSTRAINT [DF_sp_cn03_updated] DEFAULT (SYSDATETIME()),
        CONSTRAINT [PK_sp_cn03_detail] PRIMARY KEY ([request_id]),
        CONSTRAINT [CK_sp_cn03_period] CHECK ([service_ends_on] IS NULL OR [service_ends_on] >= [service_starts_on]),
        CONSTRAINT [FK_sp_cn03_request] FOREIGN KEY ([request_id]) REFERENCES [service_portal].[service_request] ([request_id]) ON DELETE CASCADE
    );

    CREATE TABLE [service_portal].[cc_cn_04_request_detail]
    (
        [request_id] bigint NOT NULL,
        [change_type] varchar(100) NOT NULL,
        [current_group_mail] varchar(100) NULL,
        [new_group_mail] varchar(100) NULL,
        [cancel_group_mail] varchar(100) NULL,
        [reason] nvarchar(max) NOT NULL,
        [execution_detail] nvarchar(max) NULL,
        [created_at] datetime2 NOT NULL CONSTRAINT [DF_sp_cn04_created] DEFAULT (SYSDATETIME()),
        [updated_at] datetime2 NOT NULL CONSTRAINT [DF_sp_cn04_updated] DEFAULT (SYSDATETIME()),
        CONSTRAINT [PK_sp_cn04_detail] PRIMARY KEY ([request_id]),
        CONSTRAINT [CK_sp_cn04_change_type] CHECK ([change_type] IN ('RENAME', 'CHANGE_ADMIN', 'CANCEL', 'RENAME,CHANGE_ADMIN', 'RENAME,CANCEL', 'CHANGE_ADMIN,CANCEL', 'RENAME,CHANGE_ADMIN,CANCEL')),
        CONSTRAINT [CK_sp_cn04_new_mail] CHECK ([change_type] NOT LIKE '%RENAME%' OR ([current_group_mail] IS NOT NULL AND [new_group_mail] IS NOT NULL)),
        CONSTRAINT [CK_sp_cn04_cancel_mail] CHECK ([change_type] NOT LIKE '%CANCEL%' OR [cancel_group_mail] IS NOT NULL),
        CONSTRAINT [FK_sp_cn04_request] FOREIGN KEY ([request_id]) REFERENCES [service_portal].[service_request] ([request_id]) ON DELETE CASCADE
    );

    CREATE TABLE [service_portal].[cc_cn_05_request_detail]
    (
        [request_id] bigint NOT NULL,
        [item_mode] varchar(10) NOT NULL,
        [item_count] int NOT NULL,
        [purpose_code] varchar(30) NOT NULL,
        [purpose_other] nvarchar(500) NULL,
        [device_brand] nvarchar(200) NULL,
        [mac_address] varchar(17) NULL,
        [location] nvarchar(500) NULL,
        [assigned_ip_address] varchar(45) NULL,
        [execution_detail] nvarchar(max) NULL,
        [created_at] datetime2 NOT NULL CONSTRAINT [DF_sp_cn05_created] DEFAULT (SYSDATETIME()),
        [updated_at] datetime2 NOT NULL CONSTRAINT [DF_sp_cn05_updated] DEFAULT (SYSDATETIME()),
        CONSTRAINT [PK_sp_cn05_detail] PRIMARY KEY ([request_id]),
        CONSTRAINT [CK_sp_cn05_mode] CHECK ([item_mode] IN ('SINGLE', 'BATCH')),
        CONSTRAINT [CK_sp_cn05_count] CHECK (([item_mode] = 'SINGLE' AND [item_count] = 1) OR ([item_mode] = 'BATCH' AND [item_count] > 1)),
        CONSTRAINT [CK_sp_cn05_purpose] CHECK ([purpose_code] IN ('SWITCH', 'PRINTER', 'CCTV', 'FINGER_SCANNER', 'PROJECTOR', 'UPS', 'OTHER')),
        CONSTRAINT [CK_sp_cn05_other] CHECK ([purpose_code] <> 'OTHER' OR [purpose_other] IS NOT NULL),
        CONSTRAINT [CK_sp_cn05_single_fields] CHECK ([item_mode] <> 'SINGLE' OR ([device_brand] IS NOT NULL AND [mac_address] IS NOT NULL AND [location] IS NOT NULL)),
        CONSTRAINT [FK_sp_cn05_request] FOREIGN KEY ([request_id]) REFERENCES [service_portal].[service_request] ([request_id]) ON DELETE CASCADE
    );

    CREATE TABLE [service_portal].[cc_cn_06_request_detail]
    (
        [request_id] bigint NOT NULL,
        [item_mode] varchar(10) NOT NULL,
        [item_count] int NOT NULL,
        [purpose] nvarchar(max) NOT NULL,
        [server_brand] nvarchar(200) NULL,
        [mac_address] varchar(17) NULL,
        [location] nvarchar(500) NULL,
        [bypass_ipass_required] bit NULL,
        [bypass_ipass_reason] nvarchar(max) NULL,
        [domain_url] varchar(500) NULL,
        [public_ip_required] bit NULL,
        [tcp_port] int NULL,
        [udp_port] int NULL,
        [assigned_ip_address] varchar(45) NULL,
        [execution_detail] nvarchar(max) NULL,
        [created_at] datetime2 NOT NULL CONSTRAINT [DF_sp_cn06_created] DEFAULT (SYSDATETIME()),
        [updated_at] datetime2 NOT NULL CONSTRAINT [DF_sp_cn06_updated] DEFAULT (SYSDATETIME()),
        CONSTRAINT [PK_sp_cn06_detail] PRIMARY KEY ([request_id]),
        CONSTRAINT [CK_sp_cn06_mode] CHECK ([item_mode] IN ('SINGLE', 'BATCH')),
        CONSTRAINT [CK_sp_cn06_count] CHECK (([item_mode] = 'SINGLE' AND [item_count] = 1) OR ([item_mode] = 'BATCH' AND [item_count] > 1)),
        CONSTRAINT [CK_sp_cn06_single_fields] CHECK ([item_mode] <> 'SINGLE' OR ([server_brand] IS NOT NULL AND [mac_address] IS NOT NULL AND [location] IS NOT NULL)),
        CONSTRAINT [CK_sp_cn06_bypass_reason] CHECK ([bypass_ipass_required] <> 1 OR [bypass_ipass_reason] IS NOT NULL),
        CONSTRAINT [CK_sp_cn06_public_ports] CHECK ([public_ip_required] <> 1 OR [tcp_port] IS NOT NULL OR [udp_port] IS NOT NULL),
        CONSTRAINT [CK_sp_cn06_tcp_port] CHECK ([tcp_port] IS NULL OR [tcp_port] BETWEEN 1 AND 65535),
        CONSTRAINT [CK_sp_cn06_udp_port] CHECK ([udp_port] IS NULL OR [udp_port] BETWEEN 1 AND 65535),
        CONSTRAINT [FK_sp_cn06_request] FOREIGN KEY ([request_id]) REFERENCES [service_portal].[service_request] ([request_id]) ON DELETE CASCADE
    );

    COMMIT TRANSACTION;
END TRY
BEGIN CATCH
    IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
    THROW;
END CATCH;
SQL);
    }

    public function down(): void
    {
        DB::connection($this->connection)->unprepared(<<<'SQL'
IF EXISTS (SELECT 1 FROM [service_portal].[service_request] WHERE [form_type_code] LIKE 'CC-CN-%')
    THROW 50121, 'Cannot roll back CC-CN tables while CC-CN requests exist.', 1;

DROP TABLE IF EXISTS [service_portal].[cc_cn_06_request_detail];
DROP TABLE IF EXISTS [service_portal].[cc_cn_05_request_detail];
DROP TABLE IF EXISTS [service_portal].[cc_cn_04_request_detail];
DROP TABLE IF EXISTS [service_portal].[cc_cn_03_request_detail];
DROP TABLE IF EXISTS [service_portal].[cc_cn_02_request_detail];

DELETE FROM [service_portal].[document_type] WHERE [document_type_code] IN (
    'CN02_ACCOUNT_LIST', 'CN02_OFFICER_RESULT', 'CN05_DEVICE_LIST',
    'CN05_OFFICER_RESULT', 'CN06_SERVER_LIST', 'CN06_OFFICER_RESULT'
);
DELETE FROM [service_portal].[contact_role] WHERE [contact_role_code] IN ('NETWORK_COORDINATOR', 'GROUP_MAIL_ADMIN');
DELETE FROM [service_portal].[form_type] WHERE [form_type_code] LIKE 'CC-CN-%';
SQL);
    }
};
