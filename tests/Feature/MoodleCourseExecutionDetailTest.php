<?php

namespace Tests\Feature;

use Tests\TestCase;

class MoodleCourseExecutionDetailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());
    }

    public function test_requester_can_see_course_id_and_execution_detail(): void
    {
        $record = [
            'id' => 6,
            'number' => 'SWU-2026-000006',
            'form_type_code' => 'CC-ITED-06',
            'project_name' => 'โครงการทดสอบ',
            'unit' => 'สำนักคอมพิวเตอร์',
            'subunit' => null,
            'course_id' => '6674',
            'execution_detail' => 'สร้างรายวิชาและกำหนดค่าพื้นฐานเรียบร้อยแล้ว',
            'status' => 'COMPLETED',
            'document_name' => 'CC-ITED-06_000006.pdf',
            'additional_files' => [],
            'requires_student_roster' => false,
            'has_student_roster' => false,
            'instructors' => [],
        ];

        $html = view('portal.request-detail', compact('record'))->render();

        $this->assertStringContainsString('ผลการสร้างรายวิชา', $html);
        $this->assertStringContainsString('<dt>Course ID</dt>', $html);
        $this->assertStringContainsString('6674', $html);
        $this->assertStringContainsString('<dt>รายละเอียดการดำเนินการ</dt>', $html);
        $this->assertStringContainsString('สร้างรายวิชาและกำหนดค่าพื้นฐานเรียบร้อยแล้ว', $html);
    }

    public function test_officer_approval_requires_course_id_but_execution_detail_is_optional(): void
    {
        $record = [
            'id' => 6,
            'number' => 'SWU-2026-000006',
            'form_type_code' => 'CC-ITED-06',
            'project_name' => 'โครงการทดสอบ',
            'unit' => 'สำนักคอมพิวเตอร์',
            'subunit' => null,
            'status' => 'UNDER_OFFICER_REVIEW',
            'document_name' => 'CC-ITED-06_000006.pdf',
            'additional_files' => [],
            'requires_student_roster' => false,
            'has_student_roster' => false,
            'student_roster_version_count' => 0,
            'instructors' => [],
        ];

        $html = view('portal.detail', ['record' => $record, 'role' => 'officer'])->render();
        preg_match('/<textarea[^>]*name="execution_detail"[^>]*>/', $html, $executionDetail);
        preg_match('/<input[^>]*name="course_id"[^>]*>/', $html, $courseId);

        $this->assertStringContainsString('รายละเอียดการดำเนินการ (ถ้ามี)', $html);
        $this->assertStringNotContainsString('required', $executionDetail[0] ?? '');
        $this->assertStringContainsString('required', $courseId[0] ?? '');
    }

    public function test_requester_roster_upload_form_is_hidden_after_new_file_is_saved(): void
    {
        $record = $this->requesterRosterRecord([
            'has_student_roster' => true,
            'student_roster_acknowledged' => false,
            'student_roster_is_old_file' => false,
        ]);

        $html = view('portal.request-detail', compact('record'))->render();

        $this->assertStringContainsString('แนบรายชื่อแล้วและรอเจ้าหน้าที่รับทราบ', $html);
        $this->assertStringNotContainsString('id="student-roster-form-6"', $html);
    }

    public function test_requester_roster_upload_form_is_shown_after_officer_reopens_it(): void
    {
        $record = $this->requesterRosterRecord([
            'has_student_roster' => true,
            'student_roster_acknowledged' => false,
            'student_roster_is_old_file' => true,
        ]);

        $html = view('portal.request-detail', compact('record'))->render();

        $this->assertStringContainsString('id="student-roster-form-6"', $html);
        $this->assertStringContainsString('data-remove-after-success', $html);
        $this->assertStringContainsString('เลือกไฟล์รายชื่อใหม่', $html);
    }

    private function requesterRosterRecord(array $overrides = []): array
    {
        return array_replace([
            'id' => 6,
            'number' => 'SWU-2026-000006',
            'form_type_code' => 'CC-ITED-06',
            'project_name' => 'โครงการทดสอบ',
            'unit' => 'สำนักคอมพิวเตอร์',
            'subunit' => null,
            'status' => 'COMPLETED',
            'document_name' => 'CC-ITED-06_000006.pdf',
            'additional_files' => [],
            'requires_student_roster' => true,
            'has_student_roster' => true,
            'student_roster_name' => 'students.xlsx',
            'student_roster_version_count' => 2,
            'student_roster_uploaded_at' => '30 พ.ย. 2569',
            'student_roster_acknowledged' => false,
            'student_roster_reopen_requested' => false,
            'student_roster_is_old_file' => false,
            'instructors' => [],
        ], $overrides);
    }
}
