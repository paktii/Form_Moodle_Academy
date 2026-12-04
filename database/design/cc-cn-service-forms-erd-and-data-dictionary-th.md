# แบบฟอร์ม CC-CN — ERD และ Data Dictionary

เอกสารนี้อธิบายโครงสร้างข้อมูลของแบบฟอร์ม `CC-CN-02` ถึง `CC-CN-06` ซึ่งใช้ workflow และตารางกลางใน schema `service_portal` ร่วมกับระบบเดิม โดยเพิ่มเฉพาะตารางรายละเอียดของแบบฟอร์ม 5 ตาราง

## Workflow

```text
ผู้ยื่นคำร้อง → ผู้รับรองของส่วนงาน → เจ้าหน้าที่ → ดำเนินการเสร็จสิ้น
```

สถานะที่ใช้: `PENDING_DEAN_REVIEW`, `UNDER_OFFICER_REVIEW`, `NOT_ENDORSED`, `REJECTED`, `COMPLETED`

## ERD

```mermaid
erDiagram
    FORM_TYPE ||--o{ SERVICE_REQUEST : classifies
    REQUEST_STATUS ||--o{ SERVICE_REQUEST : current_status
    SERVICE_REQUEST ||--o{ REQUEST_CONTACT : has
    SERVICE_REQUEST ||--o{ REQUEST_DOCUMENT : has
    SERVICE_REQUEST ||--o{ DEAN_REVIEW : records
    SERVICE_REQUEST ||--o{ OFFICER_REVIEW : records
    SERVICE_REQUEST ||--o{ REQUEST_STATUS_HISTORY : audits
    SERVICE_REQUEST ||--o{ NOTIFICATION_OUTBOX : queues
    SERVICE_REQUEST ||--o| CC_CN_02_REQUEST_DETAIL : has
    SERVICE_REQUEST ||--o| CC_CN_03_REQUEST_DETAIL : has
    SERVICE_REQUEST ||--o| CC_CN_04_REQUEST_DETAIL : has
    SERVICE_REQUEST ||--o| CC_CN_05_REQUEST_DETAIL : has
    SERVICE_REQUEST ||--o| CC_CN_06_REQUEST_DETAIL : has
```

## ตารางเดิมที่ใช้ร่วมกัน

| ตาราง | หน้าที่ |
|---|---|
| `form_type` | ประเภทแบบฟอร์มและลำดับแสดงผล |
| `service_request` | Header เลขที่คำร้อง ผู้ยื่น ผู้รับรอง และสถานะ |
| `request_contact` | ผู้ประสานงานหรือผู้ดูแล Group mail |
| `request_document` | ไฟล์รายการและไฟล์ผลการดำเนินการ |
| `dean_review`, `officer_review` | ผลการรับรองและผลตรวจของเจ้าหน้าที่ |
| `request_status_history` | Audit การเปลี่ยนสถานะ |
| `notification_outbox` | คิวอีเมลเดิม |
| `form_officer_assignment`, `form_head_assignment` | ผู้รับผิดชอบรายแบบฟอร์มในหน้า Admin |

## ตารางรายละเอียดใหม่

### `cc_cn_02_request_detail`

| Column | Type | Null | รายละเอียด |
|---|---|---|---|
| `request_id` | `bigint` | ไม่ | PK/FK ไป `service_request` |
| `purpose` | `nvarchar(max)` | ไม่ | วัตถุประสงค์ |
| `account_count` | `int` | ไม่ | จำนวนบัญชี ต้องมากกว่า 0 |
| `service_starts_on` | `date` | ไม่ | วันที่เริ่มใช้งาน |
| `service_ends_on` | `date` | ไม่ | วันที่สิ้นสุด |
| `execution_detail` | `nvarchar(max)` | ได้ | ผลดำเนินการของเจ้าหน้าที่ |

รายชื่อผู้ขอบัญชีเก็บเป็นไฟล์ `CN02_ACCOUNT_LIST` และผลจัดสรรบัญชีเก็บเป็น `CN02_OFFICER_RESULT`

### `cc_cn_03_request_detail`

| Column | Type | Null | รายละเอียด |
|---|---|---|---|
| `request_id` | `bigint` | ไม่ | PK/FK |
| `purpose` | `nvarchar(max)` | ไม่ | วัตถุประสงค์ |
| `group_mail_local_part` | `varchar(100)` | ไม่ | ส่วนหน้าของ `@g.swu.ac.th` |
| `service_starts_on` | `date` | ไม่ | วันที่เริ่มใช้งาน |
| `service_ends_on` | `date` | ได้ | วันที่สิ้นสุด |
| `execution_detail` | `nvarchar(max)` | ได้ | ผลดำเนินการ |

### `cc_cn_04_request_detail`

| Column | Type | Null | รายละเอียด |
|---|---|---|---|
| `request_id` | `bigint` | ไม่ | PK/FK |
| `change_type` | `varchar(30)` | ไม่ | `RENAME`, `CHANGE_ADMIN`, `CANCEL` |
| `current_group_mail` | `varchar(100)` | ได้ | Group mail ปัจจุบัน (ไม่ใช้เมื่อ `CHANGE_ADMIN`) |
| `new_group_mail` | `varchar(100)` | ได้ | บังคับเมื่อ `RENAME` |
| `reason` | `nvarchar(max)` | ไม่ | เหตุผล |
| `execution_detail` | `nvarchar(max)` | ได้ | ผลดำเนินการ |

### `cc_cn_05_request_detail`

| Column | Type | Null | รายละเอียด |
|---|---|---|---|
| `request_id` | `bigint` | ไม่ | PK/FK |
| `item_mode` | `varchar(10)` | ไม่ | `SINGLE` หรือ `BATCH` |
| `item_count` | `int` | ไม่ | `SINGLE=1`, `BATCH>1` |
| `purpose_code` | `varchar(30)` | ไม่ | ประเภทอุปกรณ์ |
| `purpose_other` | `nvarchar(500)` | ได้ | ประเภทอื่น ๆ |
| `device_brand` | `nvarchar(200)` | ได้ | บังคับเมื่อรายการเดียว |
| `mac_address` | `varchar(17)` | ได้ | บังคับเมื่อรายการเดียว |
| `location` | `nvarchar(500)` | ได้ | บังคับเมื่อรายการเดียว |
| `assigned_ip_address` | `varchar(45)` | ได้ | IP ที่เจ้าหน้าที่จัดสรร |
| `execution_detail` | `nvarchar(max)` | ได้ | ผลดำเนินการ |

กรณี `BATCH` ใช้ไฟล์ `CN05_DEVICE_LIST` และ `CN05_OFFICER_RESULT`

### `cc_cn_06_request_detail`

| Column | Type | Null | รายละเอียด |
|---|---|---|---|
| `request_id` | `bigint` | ไม่ | PK/FK |
| `item_mode`, `item_count` | `varchar(10)`, `int` | ไม่ | รูปแบบและจำนวนรายการ |
| `purpose` | `nvarchar(max)` | ไม่ | วัตถุประสงค์ |
| `server_brand`, `mac_address`, `location` | หลายชนิด | ได้ | ข้อมูลเครื่องเมื่อรายการเดียว |
| `bypass_ipass_required` | `bit` | ได้ | ไม่ต้อง login I-Pass |
| `bypass_ipass_reason` | `nvarchar(max)` | ได้ | เหตุผล |
| `domain_url` | `varchar(500)` | ได้ | Domain |
| `public_ip_required` | `bit` | ได้ | ต้องการ Public IP |
| `tcp_port`, `udp_port` | `int` | ได้ | Port 1–65535 |
| `assigned_ip_address` | `varchar(45)` | ได้ | IP ที่จัดสรร |
| `execution_detail` | `nvarchar(max)` | ได้ | ผลดำเนินการ |

กรณี `BATCH` ใช้ไฟล์ `CN06_SERVER_LIST` และ `CN06_OFFICER_RESULT`

## Master data ที่เพิ่ม

- `form_type`: `CC-CN-02` ถึง `CC-CN-06`
- `contact_role`: `NETWORK_COORDINATOR`, `GROUP_MAIL_ADMIN`
- `document_type`: ประเภทไฟล์ต้นทางและผลลัพธ์ของ CC-CN-02/05/06

ไฟล์รายการรับเฉพาะ `.xlsx` และ `.csv` ขนาดไม่เกิน 10 MB และเก็บใน private storage เดิมของระบบ
