<?php

namespace Tests\Feature;

use App\Models\CourseRequest;
use Tests\TestCase;

class DeanReviewPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());
    }
    public function test_dean_review_page_shows_student_roster_with_other_attachments(): void
    {
        $mockRequest = new CourseRequest();
        $mockRequest->request_no = 'CC-TEST-01';
        $mockRequest->status = 'PENDING_DEAN_REVIEW';

        $record = [
            'request_no' => 'CC-TEST-01',
            'form_type_code' => 'CC-ITED-06',
            'document_name' => 'CC-TEST-01_FORM.pdf',
            'requires_student_roster' => true,
            'has_student_roster' => true,
            'student_roster_name' => 'roster-2026.xlsx',
            'student_roster_version_count' => 1,
            'student_roster_uploaded_at' => '14 ตุลาคม 2569',
            'student_roster_acknowledged' => false,
            'additional_files' => [
                ['document_id' => 99, 'additional_name' => 'attached-syllabus.pdf'],
            ],
            'instructors' => [],
        ];

        $html = view('portal.dean-review', [
            'courseRequest' => $mockRequest,
            'record' => $record,
            'decisionUrl' => 'http://localhost/decide',
            'documentUrl' => 'http://localhost/document',
            'additionalDocumentUrls' => [99 => 'http://localhost/attachment/99'],
            'studentRosterUrl' => 'http://localhost/attachment/roster',
            'alreadyProcessed' => false,
            'linkInvalidated' => false,
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('id="dean-student-roster"', $html);
        $this->assertStringContainsString('roster-2026.xlsx', $html);
        $this->assertStringContainsString('http://localhost/attachment/roster', $html);
        $this->assertStringContainsString('ดาวน์โหลดไฟล์รายชื่อผู้เรียน roster-2026.xlsx', $html);
        $this->assertStringContainsString('SWU Moodle Academy', $html);

        // Document PDF is excluded from attachments list
        $this->assertStringNotContainsString('CC-TEST-01_FORM.pdf', $html);

        // Additional files are displayed in attachments section
        $this->assertStringContainsString('attached-syllabus.pdf', $html);

    }

    public function test_invalidated_dean_review_link_hides_request_actions_and_documents(): void
    {
        $mockRequest = new CourseRequest();
        $mockRequest->request_no = 'CC-TEST-02';
        $mockRequest->status = 'PENDING_DEAN_REVIEW';

        $html = view('portal.dean-review', [
            'courseRequest' => $mockRequest,
            'record' => [
                'request_no' => 'CC-TEST-02',
                'form_type_code' => 'CC-ITED-06',
                'additional_files' => [],
                'instructors' => [],
            ],
            'decisionUrl' => 'http://localhost/decide',
            'documentUrl' => 'http://localhost/document',
            'additionalDocumentUrls' => [],
            'studentRosterUrl' => null,
            'alreadyProcessed' => false,
            'linkInvalidated' => true,
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('ลิงก์นี้ถูกยกเลิกแล้ว', $html);
        $this->assertStringContainsString('กรุณาใช้ลิงก์จากอีเมลฉบับล่าสุด', $html);
        $this->assertStringNotContainsString('http://localhost/decide', $html);
        $this->assertStringNotContainsString('รายละเอียดคำร้องเพื่อพิจารณารับรอง', $html);
    }

    public function test_cc_cn_02_dean_review_page_uses_internet_id_heading_and_form_data(): void
    {
        $mockRequest = new CourseRequest();
        $mockRequest->request_no = 'SWU-2026-CN02001';
        $mockRequest->status = 'PENDING_DEAN_REVIEW';

        $html = view('portal.dean-review', [
            'courseRequest' => $mockRequest,
            'record' => [
                'request_no' => 'SWU-2026-CN02001',
                'form_type_code' => 'CC-CN-02',
                'unit' => 'คณะศึกษาศาสตร์',
                'subunit' => 'ภาควิชาการศึกษาผู้ใหญ่และการศึกษาตลอดชีวิต',
                'contact_name' => 'ภัคธีมา รัตนคช',
                'contact_position' => 'นักวิชาการคอมพิวเตอร์',
                'contact_email' => 'pakteema@g.swu.ac.th',
                'contact_phone' => '0864710612',
                'purpose' => 'ใช้สำหรับอบรมบุคลากร',
                'account_count' => 30,
                'service_starts_on' => '2026-11-18',
                'service_ends_on' => '2027-02-26',
                'additional_files' => [],
            ],
            'decisionUrl' => 'http://localhost/decide',
            'documentUrl' => 'http://localhost/document',
            'additionalDocumentUrls' => [],
            'studentRosterUrl' => null,
            'alreadyProcessed' => false,
            'linkInvalidated' => false,
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('ขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)', $html);
        $this->assertStringContainsString('ข้อมูลส่วนงานและผู้ประสานงาน', $html);
        $this->assertStringContainsString('หน่วยงานหลัก', $html);
        $this->assertStringContainsString('คณะศึกษาศาสตร์', $html);
        $this->assertStringContainsString('หน่วยงานย่อย', $html);
        $this->assertStringContainsString('ภาควิชาการศึกษาผู้ใหญ่และการศึกษาตลอดชีวิต', $html);
        $this->assertStringNotContainsString('คณะศึกษาศาสตร์, ภาควิชาการศึกษาผู้ใหญ่และการศึกษาตลอดชีวิต', $html);
        $this->assertStringContainsString('ภัคธีมา รัตนคช', $html);
        $this->assertStringContainsString('ใช้สำหรับอบรมบุคลากร', $html);
        $this->assertStringContainsString('30 ราย', $html);
        $this->assertStringNotContainsString('SWU Moodle Academy', $html);
        $this->assertStringNotContainsString('รายละเอียดรายวิชา', $html);
    }

    public function test_cc_cn_03_dean_review_separates_coordinator_and_group_mail_admin(): void
    {
        $mockRequest = new CourseRequest();
        $mockRequest->request_no = 'SWU-2026-CN03001';
        $mockRequest->status = 'PENDING_DEAN_REVIEW';

        $html = view('portal.dean-review', [
            'courseRequest' => $mockRequest,
            'record' => [
                'request_no' => 'SWU-2026-CN03001',
                'form_type_code' => 'CC-CN-03',
                'unit' => 'สำนักคอมพิวเตอร์',
                'subunit' => 'ส่วนเทคโนโลยีสารสนเทศ',
                'contact_name' => 'ผู้ประสานงาน ทดสอบ',
                'contact_position' => 'เจ้าหน้าที่ประสานงาน',
                'contact_email' => 'coordinator@g.swu.ac.th',
                'contact_phone' => '02-649-5001',
                'new_admin_name' => 'ผู้ดูแล ทดสอบ',
                'new_admin_position' => 'นักวิชาการคอมพิวเตอร์',
                'new_admin_email' => 'admin@g.swu.ac.th',
                'new_admin_phone' => '02-649-5000',
                'purpose' => 'ใช้สื่อสารภายในส่วนงาน',
                'group_mail_local_part' => 'computer-center',
                'service_starts_on' => '2026-11-20',
                'service_ends_on' => null,
                'additional_files' => [],
            ],
            'decisionUrl' => 'http://localhost/decide',
            'documentUrl' => 'http://localhost/document',
            'additionalDocumentUrls' => [],
            'studentRosterUrl' => null,
            'alreadyProcessed' => false,
            'linkInvalidated' => false,
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('ขอใช้งาน Group mail', $html);
        $this->assertStringContainsString('ข้อมูลส่วนงานและผู้ประสานงาน', $html);
        $this->assertStringContainsString('หน่วยงานหลัก', $html);
        $this->assertStringContainsString('สำนักคอมพิวเตอร์', $html);
        $this->assertStringContainsString('หน่วยงานย่อย', $html);
        $this->assertStringContainsString('ส่วนเทคโนโลยีสารสนเทศ', $html);
        $this->assertStringNotContainsString('สำนักคอมพิวเตอร์, ส่วนเทคโนโลยีสารสนเทศ', $html);
        $this->assertStringContainsString('ผู้ประสานงาน ทดสอบ', $html);
        $this->assertStringContainsString('ผู้ดูแล ทดสอบ', $html);
        $this->assertStringContainsString('นักวิชาการคอมพิวเตอร์', $html);
        $this->assertStringContainsString('computer-center@g.swu.ac.th', $html);
        $this->assertMatchesRegularExpression('/detail-field detail-field--wide[^>]*><dt>Group mail<\/dt>/', $html);
        $this->assertMatchesRegularExpression('/<dt>Group mail<\/dt>.*?<dt>ชื่อ-นามสกุลผู้ดูแล \(Admin\) Group mail<\/dt>.*?ผู้ดูแล ทดสอบ.*?<dt>ตำแหน่ง<\/dt>.*?<dt>E-mail<\/dt>.*?<dt>โทรศัพท์<\/dt>/s', $html);
        $this->assertMatchesRegularExpression('/<dt>วันที่เริ่มใช้งาน<\/dt>.*?<dt>วันที่สิ้นสุด<\/dt>/s', $html);
        $this->assertStringNotContainsString('รายละเอียดรายวิชา', $html);
    }

    public function test_cc_cn_04_dean_review_places_new_group_mail_admin_in_request_details(): void
    {
        $mockRequest = new CourseRequest();
        $mockRequest->request_no = 'SWU-2026-CN04001';
        $mockRequest->status = 'PENDING_DEAN_REVIEW';

        $html = view('portal.dean-review', [
            'courseRequest' => $mockRequest,
            'record' => [
                'request_no' => 'SWU-2026-CN04001',
                'form_type_code' => 'CC-CN-04',
                'unit' => 'สำนักทดสอบทางการศึกษาและจิตวิทยา',
                'subunit' => 'สำนักงานผู้อำนวยการ',
                'change_type' => 'CHANGE_ADMIN',
                'contact_name' => 'ผู้ดูแล คนใหม่',
                'contact_position' => 'นักวิชาการคอมพิวเตอร์',
                'contact_email' => 'new-admin@g.swu.ac.th',
                'contact_phone' => '02-649-5000',
                'new_admin_name' => 'ผู้ดูแล Group mail คนใหม่',
                'new_admin_position' => 'นักวิชาการคอมพิวเตอร์ชำนาญการ',
                'new_admin_email' => 'group-admin@g.swu.ac.th',
                'new_admin_phone' => '02-649-5001',
                'reason' => 'เปลี่ยนผู้รับผิดชอบ',
                'additional_files' => [],
            ],
            'decisionUrl' => 'http://localhost/decide',
            'documentUrl' => 'http://localhost/document',
            'additionalDocumentUrls' => [],
            'studentRosterUrl' => null,
            'alreadyProcessed' => false,
            'linkInvalidated' => false,
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('<h3>ข้อมูลส่วนงานและผู้ประสานงาน</h3>', $html);
        $this->assertMatchesRegularExpression('/detail-field detail-field--wide[^>]*><dt>ประเภทการเปลี่ยนแปลง<\/dt>/', $html);
        $this->assertMatchesRegularExpression(
            '/<h3>รายละเอียดคำร้อง<\/h3>.*?<dt>ประเภทการเปลี่ยนแปลง<\/dt>.*?<dt>ชื่อ-นามสกุล ผู้ดูแล Group mail ใหม่<\/dt>.*?<dt>ตำแหน่ง<\/dt>.*?<dt>E-mail<\/dt>.*?<dt>โทรศัพท์<\/dt>/s',
            $html,
        );
        $this->assertSame(1, substr_count($html, 'ผู้ดูแล คนใหม่'));
        $this->assertSame(1, substr_count($html, 'ผู้ดูแล Group mail คนใหม่'));

        $summaryHtml = view('components.request-data', [
            'variant' => 'summary',
            'showRequesterUnit' => false,
            'splitTargetUnit' => true,
            'record' => [
                'form_type_code' => 'CC-CN-04',
                'change_type' => 'CHANGE_ADMIN',
                'contact_name' => 'ผู้ประสานงาน ทดสอบ',
                'new_admin_name' => 'ผู้ดูแล Group mail คนใหม่',
                'new_admin_position' => 'นักวิชาการคอมพิวเตอร์',
                'new_admin_email' => 'group-admin@g.swu.ac.th',
                'new_admin_phone' => '02-649-5001',
            ],
        ])->render();

        $this->assertMatchesRegularExpression(
            '/<dt>ประเภทการเปลี่ยนแปลง<\/dt>.*?<dt>ชื่อ-นามสกุล ผู้ดูแล Group mail ใหม่<\/dt>.*?ผู้ดูแล Group mail คนใหม่.*?<dt>ตำแหน่ง<\/dt>.*?<dt>E-mail<\/dt>.*?<dt>โทรศัพท์<\/dt>/s',
            $summaryHtml,
        );
        $this->assertSame(1, substr_count($summaryHtml, 'ผู้ประสานงาน ทดสอบ'));
        $this->assertSame(1, substr_count($summaryHtml, 'ผู้ดูแล Group mail คนใหม่'));
    }

    public function test_cc_cn_04_rename_places_current_and_new_group_mail_on_the_next_row(): void
    {
        foreach (['dean-review', 'summary'] as $variant) {
            $html = view('components.request-data', [
                'variant' => $variant,
                'showRequesterUnit' => false,
                'splitTargetUnit' => true,
                'record' => [
                    'form_type_code' => 'CC-CN-04',
                    'change_type' => 'RENAME',
                    'current_group_mail' => 'current-name',
                    'new_group_mail' => 'new-name',
                ],
            ])->render();

            $this->assertMatchesRegularExpression(
                '/detail-field detail-field--wide[^>]*><dt>ประเภทการเปลี่ยนแปลง<\/dt>.*?<dt>Group mail ปัจจุบัน<\/dt>.*?<dt>Group mail ใหม่<\/dt>/s',
                $html,
            );
        }
    }

    public function test_server_batch_request_shows_attachment_mode_and_multiple_items(): void
    {
        $request = new CourseRequest(['request_no' => 'SWU-2026-CN06001']);

        $html = view('portal.dean-review', [
            'courseRequest' => $request,
            'record' => [
                'form_type_code' => 'CC-CN-06',
                'item_mode' => 'BATCH',
                'item_count' => 2,
            ],
            'decisionUrl' => 'http://localhost/decide',
            'documentUrl' => 'http://localhost/document',
            'additionalDocumentUrls' => [],
            'studentRosterUrl' => null,
            'alreadyProcessed' => false,
            'linkInvalidated' => false,
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();

        $this->assertMatchesRegularExpression('/<dt>รูปแบบรายการ<\/dt><dd[^>]*>แนบไฟล์<\/dd>/', $html);
        $this->assertMatchesRegularExpression('/<dt>จำนวนรายการ<\/dt><dd[^>]*>หลายรายการ<\/dd>/', $html);
    }
}
