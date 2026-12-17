<?php

namespace Tests\Unit;

use App\Http\Controllers\PortalController;
use App\Models\CourseRequest;
use App\Models\ServicePortal\CcCn03RequestDetail;
use App\Models\ServicePortal\CcCn04RequestDetail;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use ReflectionClass;
use Tests\TestCase;

class CcCnServiceFormsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        View::share('errors', new ViewErrorBag());
    }

    public function test_course_request_exposes_each_cc_cn_detail_relation(): void
    {
        $request = new CourseRequest();

        $this->assertSame('service_portal.cc_cn_02_request_detail', $request->ccCn02Detail()->getRelated()->getTable());
        $this->assertSame('service_portal.cc_cn_03_request_detail', $request->ccCn03Detail()->getRelated()->getTable());
        $this->assertSame('service_portal.cc_cn_04_request_detail', $request->ccCn04Detail()->getRelated()->getTable());
        $this->assertSame('service_portal.cc_cn_05_request_detail', $request->ccCn05Detail()->getRelated()->getTable());
        $this->assertSame('service_portal.cc_cn_06_request_detail', $request->ccCn06Detail()->getRelated()->getTable());
    }

    public function test_internet_id_form_requires_an_xlsx_or_csv_roster(): void
    {
        $html = view('portal.network-form', [
            'formType' => 'CC-CN-02',
            'definition' => [
                'name' => 'แบบฟอร์มขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)',
                'short_name' => 'ขอบัญชี Internet ID',
            ],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('name="account_count"', $html);
        $this->assertStringContainsString('ผู้ประสานงานและคำรับรอง', $html);
        $this->assertMatchesRegularExpression('/class="col-span-full">\s*<label[^>]*>.*?name="account_count"/s', $html);
        $this->assertStringContainsString('inputmode="numeric"', $html);
        $this->assertStringContainsString('step="1"', $html);
        $this->assertStringContainsString('data-network-start-date', $html);
        $this->assertStringContainsString('min="'.now()->toDateString().'"', $html);
        $this->assertStringContainsString('data-network-end-date', $html);
        $this->assertStringNotContainsString('วันที่เริ่มใช้งาน (', $html);
        $this->assertStringNotContainsString('วันที่สิ้นสุด (ต้องเป็นหลังจากวันที่เลือกวันเริ่มใช้งาน)', $html);
        $this->assertStringContainsString('form-label--wide col-span-full', $html);
        $this->assertStringContainsString('วัตถุประสงค์ <span class="required-indicator"', $html);
        $this->assertStringContainsString('name="additional_documents[]"', $html);
        $this->assertStringContainsString('name="network_list_file"', $html);
        $this->assertStringContainsString('ใช้เป็นไฟล์รายชื่อผู้ขอบัญชี', $html);
        $this->assertStringContainsString('ดาวน์โหลด Template รายชื่อ', $html);
        $this->assertStringContainsString('กรุณาดาวน์โหลด Template และกรอกข้อมูลรายชื่อให้ครบถ้วนก่อนแนบไฟล์', $html);
        $this->assertStringContainsString('templates/Tamplate-CC-CN-02.xlsx', $html);
        $this->assertStringContainsString('download="รายชื่อผู้ขอบัญชี Internet ID.xlsx"', $html);
        $this->assertStringContainsString('img/icons/file-down.svg', $html);
        $this->assertStringContainsString('class="stepper-upload"', $html);
        $this->assertStringContainsString('data-multi-upload', $html);
        $this->assertGreaterThan(strpos($html, 'เอกสารเพิ่มเติม'), strpos($html, 'กรุณาดาวน์โหลด Template และกรอกข้อมูลรายชื่อให้ครบถ้วนก่อนแนบไฟล์'));
        $this->assertGreaterThan(strpos($html, 'กรุณาดาวน์โหลด Template และกรอกข้อมูลรายชื่อให้ครบถ้วนก่อนแนบไฟล์'), strpos($html, 'ดาวน์โหลด Template รายชื่อ'));
        $this->assertGreaterThan(strpos($html, 'ดาวน์โหลด Template รายชื่อ'), strpos($html, 'data-multi-upload'));
        $this->assertGreaterThan(strpos($html, 'class="form-card"'), strpos($html, 'class="stepper-upload"'));
        $this->assertStringContainsString('required', $html);
    }

    public function test_device_ip_form_provides_a_device_list_template_before_upload(): void
    {
        $html = view('portal.network-form', [
            'formType' => 'CC-CN-05',
            'definition' => [
                'name' => 'แบบฟอร์มขอ IP Address สำหรับอุปกรณ์ไอที',
                'short_name' => 'ขอ IP Address สำหรับอุปกรณ์',
            ],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('เอกสารเพิ่มเติม', $html);
        $this->assertStringContainsString('กรุณาดาวน์โหลด Template และกรอกข้อมูลรายการอุปกรณ์ให้ครบถ้วนก่อนแนบไฟล์', $html);
        $this->assertStringContainsString('ดาวน์โหลด Template รายการอุปกรณ์', $html);
        $this->assertStringContainsString('templates/รายการอุปกรณ์ไอทีที่ขอ IP Address.xlsx', $html);
        $this->assertStringContainsString('download="รายการอุปกรณ์ไอทีที่ขอ IP Address.xlsx"', $html);
        $this->assertStringContainsString('สำหรับกรอกข้อมูลอุปกรณ์เพื่อขอ IP Address', $html);
        $this->assertStringContainsString('เพิ่มเอกสาร', $html);
        $this->assertStringContainsString('name="additional_documents[]"', $html);
        $this->assertStringContainsString('data-roster-field-name="network_list_file"', $html);
        $this->assertStringContainsString('ใช้เป็นไฟล์รายการอุปกรณ์', $html);
        $this->assertStringContainsString('data-max-files="5"', $html);
        $this->assertStringContainsString('เลือกผู้รับรองและตรวจสอบเอกสาร', $html);
        $this->assertStringNotContainsString('name="item_count"', $html);
        $this->assertStringNotContainsString('<select id="item_mode"', $html);
        $this->assertStringContainsString('type="radio" name="item_mode" value="SINGLE"', $html);
        $this->assertStringContainsString('type="radio" name="item_mode" value="BATCH"', $html);
        $this->assertDoesNotMatchRegularExpression('/name="item_mode"[^>]*checked/', $html);
        $this->assertStringNotContainsString('<select id="purpose_code"', $html);
        $this->assertStringContainsString('type="radio" name="purpose_code" value="SWITCH"', $html);
        $this->assertStringContainsString('type="radio" name="purpose_code" value="OTHER"', $html);
        $this->assertDoesNotMatchRegularExpression('/name="purpose_code"[^>]*checked/', $html);
        $this->assertMatchesRegularExpression('/name="purpose_code"[^>]*disabled/', $html);
        $this->assertStringContainsString('data-conditional="purpose_code" data-when="OTHER"', $html);
        $this->assertStringContainsString('name="purpose_other"', $html);
        $this->assertGreaterThan(strpos($html, 'name="item_mode"'), strpos($html, 'name="purpose_code"'));
        $this->assertGreaterThan(strpos($html, 'name="purpose_code"'), strpos($html, 'name="device_brand"'));
        $this->assertMatchesRegularExpression('/<div data-network-single-item-field>\s*<label[^>]*>ยี่ห้ออุปกรณ์.*?name="device_brand"[^>]*disabled/s', $html);
        $this->assertMatchesRegularExpression('/<div data-network-single-item-field>\s*<label[^>]*>MAC Address.*?name="mac_address"[^>]*disabled/s', $html);
        $this->assertStringNotContainsString('(กรณี 1 รายการ)', $html);
        $this->assertMatchesRegularExpression('/class="col-span-full" data-network-single-item-field>\s*<label[^>]*>สถานที่ตั้ง อาคาร\/ชั้น\/ห้อง.*?name="location"[^>]*disabled/s', $html);
        $this->assertGreaterThan(strpos($html, 'ดาวน์โหลด Template รายการอุปกรณ์'), strpos($html, 'data-multi-upload'));

        $batchHtml = view('portal.network-form', [
            'formType' => 'CC-CN-05',
            'definition' => [
                'name' => 'แบบฟอร์มขอ IP Address สำหรับอุปกรณ์ไอที',
                'short_name' => 'ขอ IP Address สำหรับอุปกรณ์',
            ],
            'data' => ['item_mode' => 'BATCH'],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'errors' => new ViewErrorBag(),
        ])->render();

        foreach (['device_brand', 'mac_address', 'location'] as $singleItemField) {
            $this->assertMatchesRegularExpression('/name="'.preg_quote($singleItemField, '/').'"[^>]*disabled/', $batchHtml);
        }
        $this->assertMatchesRegularExpression('/name="purpose_code"[^>]*disabled/', $batchHtml);
        $this->assertStringContainsString('name="additional_documents[]"', $batchHtml);
        $this->assertStringContainsString('data-roster-field-name="network_list_file"', $batchHtml);

        $singleHtml = view('portal.network-form', [
            'formType' => 'CC-CN-05',
            'definition' => [
                'name' => 'แบบฟอร์มขอ IP Address สำหรับอุปกรณ์ไอที',
                'short_name' => 'ขอ IP Address สำหรับอุปกรณ์',
            ],
            'data' => ['item_mode' => 'SINGLE'],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertMatchesRegularExpression('/name="purpose_code"[^>]*required/', $singleHtml);
        $this->assertDoesNotMatchRegularExpression('/name="purpose_code"[^>]*disabled/', $singleHtml);
        $this->assertStringContainsString('placeholder="00:11:22:33:44:55"', $singleHtml);

        $batchErrorHtml = view('portal.network-form', [
            'formType' => 'CC-CN-05',
            'definition' => [
                'name' => 'แบบฟอร์มขอ IP Address สำหรับอุปกรณ์ไอที',
                'short_name' => 'ขอ IP Address สำหรับอุปกรณ์',
            ],
            'data' => ['item_mode' => 'BATCH'],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'errors' => new ViewErrorBag([
                'default' => new MessageBag(['network_list_file' => ['กรุณาเลือกไฟล์รายการอุปกรณ์']]),
            ]),
        ])->render();

        $this->assertStringContainsString('class="multi-upload has-error"', $batchErrorHtml);
        $this->assertStringContainsString('กรุณาเลือกไฟล์รายการอุปกรณ์', $batchErrorHtml);
    }

    public function test_device_ip_mac_address_uses_the_server_ip_rules_and_error_message(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $rulesMethod = new \ReflectionMethod(PortalController::class, 'networkDetailRules');
        $payloadMethod = new \ReflectionMethod(PortalController::class, 'networkDetailPayload');
        $messagesMethod = new \ReflectionMethod(PortalController::class, 'networkValidationMessages');
        $input = [
            'item_mode' => 'SINGLE',
            'item_count' => 1,
            'purpose_code' => 'CCTV',
            'purpose_other' => null,
            'device_brand' => 'Example Brand',
            'mac_address' => '00:11:22',
            'location' => 'อาคาร 1 ชั้น 2',
        ];

        $rules = $rulesMethod->invoke($controller, 'CC-CN-05', false);
        $serverRules = $rulesMethod->invoke($controller, 'CC-CN-06', false);
        $this->assertSame($serverRules['mac_address'], $rules['mac_address']);

        $messages = $messagesMethod->invoke($controller);
        $validator = Validator::make($input, $rules, $messages);
        $this->assertSame('กรุณาระบุ MAC Address ในรูปแบบ 00:11:22:33:44:55', $validator->errors()->first('mac_address'));

        View::share('errors', (new ViewErrorBag())->put('default', $validator->errors()));
        $html = view('portal.network-form', [
            'formType' => 'CC-CN-05',
            'definition' => ['name' => 'ขอ IP Address สำหรับอุปกรณ์ไอที'],
            'departments' => collect(),
            'data' => $input,
        ])->render();
        $this->assertMatchesRegularExpression('/name="mac_address"[^>]*form-field--error/', $html);
        $this->assertStringContainsString($messages['mac_address.regex'], $html);

        $input['mac_address'] = 'aa-bb-cc-dd-ee-ff';
        $validator = Validator::make($input, $rules, $messages);

        $this->assertFalse($validator->fails());
        $payload = $payloadMethod->invoke($controller, 'CC-CN-05', $validator->validated());
        $this->assertSame('AA:BB:CC:DD:EE:FF', $payload['mac_address']);

        $batch = Validator::make(['item_mode' => 'BATCH', 'item_count' => 2], $rules, $messages);
        $this->assertFalse($batch->fails());
    }

    public function test_ip_address_forms_use_the_dean_review_step(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(PortalController::class, 'networkUsesDeanReviewStep');
        $this->assertTrue($method->invoke($controller, 'CC-CN-05'));
        $this->assertTrue($method->invoke($controller, 'CC-CN-06'));

        $html = view('portal.network-form', [
            'formType' => 'CC-CN-05',
            'definition' => [
                'name' => 'แบบฟอร์มขอ IP Address สำหรับอุปกรณ์ไอที',
                'short_name' => 'ขอ IP Address สำหรับอุปกรณ์',
            ],
            'step' => 3,
            'data' => [
                'form_type_code' => 'CC-CN-05',
                'dean_pers_id' => 999,
                'additional_files' => [[
                    'additional_path' => 'additional/device-list.xlsx',
                    'additional_name' => 'device-list.xlsx',
                    'additional_size' => 1024,
                    'additional_is_network_list' => true,
                ]],
            ],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'deanOptions' => [999 => 'ผู้รับรอง ทดสอบ'],
            'documentDownloadFilename' => 'CC-CN-05_000123.pdf',
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('เลือกผู้รับรองและตรวจสอบเอกสาร', $html);
        $this->assertStringContainsString('name="dean_pers_id"', $html);
        $this->assertStringContainsString('CC-CN-05_000123.pdf', $html);
        $this->assertStringContainsString('data-pdf-preview', $html);
        $this->assertStringContainsString('id="finish-dialog"', $html);
        $this->assertStringContainsString('device-list.xlsx', $html);
        $this->assertMatchesRegularExpression('/name="network_list_file"[^>]*value="existing:0"[^>]*checked/', $html);
        $this->assertStringContainsString('ใช้เป็นไฟล์รายการอุปกรณ์', $html);
    }

    public function test_device_ip_pdf_renders_when_the_optional_device_type_detail_is_absent(): void
    {
        $html = view('portal.network-device-ip-document-pdf', [
            'record' => [
                'form_type_code' => 'CC-CN-05',
                'number' => 'SWU-2026-000123',
                'project_name' => 'แบบฟอร์มขอ IP Address สำหรับอุปกรณ์ไอที',
                'unit' => 'คณะวิทยาศาสตร์',
                'subunit' => 'ภาควิชาชีววิทยา',
                'contact_name' => 'ผู้ประสานงาน ทดสอบ',
                'contact_position' => 'นักวิชาการคอมพิวเตอร์',
                'contact_email' => 'coordinator@g.swu.ac.th',
                'contact_phone' => '02-649-5000',
                'item_mode' => 'BATCH',
                'purpose_code' => 'PRINTER',
                'submitted_at' => '2026-11-20',
                'dean_name' => 'ผู้รับรอง ทดสอบ',
                'dean_position' => 'คณบดี',
                'dean_decision' => null,
            ],
        ])->render();

        $this->assertStringContainsString('CC-CN-05', $html);
        $this->assertStringContainsString('บริการขอ IP Address สำหรับอุปกรณ์ไอที', $html);
        $this->assertStringContainsString('มากกว่า 1 รายการ - แนบไฟล์รายการอุปกรณ์', $html);
        $this->assertStringNotContainsString('ประเภทอุปกรณ์', $html);
        $this->assertStringNotContainsString('Printer', $html);
        $this->assertStringContainsString('.account-document--device-ip .account-signatures { border-top: .25mm solid #222; }', $html);
        $this->assertStringContainsString('class="account-signatures"', $html);
        $this->assertStringContainsString('สำหรับผู้รับรอง คณบดี/ผู้อำนวยการ', $html);
        $this->assertStringContainsString('class="account-staff"', $html);
        $this->assertStringContainsString('สำหรับเจ้าหน้าที่รับเอกสาร', $html);
        $this->assertStringContainsString('สำหรับผู้พิจารณา', $html);
        $this->assertStringContainsString('สำหรับเจ้าหน้าที่ดำเนินการ', $html);
    }

    public function test_device_ip_review_detail_uses_requested_item_mode_labels_and_hides_device_type(): void
    {
        $html = view('components.request-data', [
            'record' => [
                'form_type_code' => 'CC-CN-05',
                'item_mode' => 'BATCH',
                'item_count' => 2,
                'purpose_code' => 'PRINTER',
            ],
        ])->render();

        $this->assertStringContainsString('รูปแบบรายการ', $html);
        $this->assertStringContainsString('แนบไฟล์', $html);
        $this->assertStringContainsString('จำนวนรายการ', $html);
        $this->assertStringContainsString('หลายรายการ', $html);
        $this->assertStringNotContainsString('ประเภทอุปกรณ์', $html);
        $this->assertStringNotContainsString('Printer', $html);

        $singleHtml = view('components.request-data', [
            'record' => [
                'form_type_code' => 'CC-CN-05',
                'item_mode' => 'SINGLE',
                'purpose_code' => 'OTHER',
                'purpose_other' => 'Access Point',
                'device_brand' => 'Example Brand',
                'mac_address' => '00:11:22:33:44:55',
                'location' => 'อาคาร 1 ชั้น 2 ห้อง 3',
            ],
        ])->render();

        $this->assertStringContainsString('กรอกฟอร์ม', $singleHtml);
        $this->assertStringContainsString('1 รายการ', $singleHtml);
        $this->assertStringNotContainsString('ประเภทอุปกรณ์', $singleHtml);
        $this->assertStringNotContainsString('อื่น ๆ: Access Point', $singleHtml);
        $this->assertStringContainsString('Example Brand', $singleHtml);
        $this->assertStringContainsString('00:11:22:33:44:55', $singleHtml);
        $this->assertStringContainsString('อาคาร 1 ชั้น 2 ห้อง 3', $singleHtml);
    }

    public function test_completed_device_ip_detail_separates_and_allows_replacing_the_officer_result_file(): void
    {
        $record = [
            'id' => 55,
            'number' => 'SWU-2026-000055',
            'form_type_code' => 'CC-CN-05',
            'status' => 'COMPLETED',
            'project_name' => 'ขอ IP Address สำหรับอุปกรณ์ไอทีหลายรายการ',
            'unit' => 'คณะวิทยาศาสตร์',
            'subunit' => 'ภาควิชาชีววิทยา',
            'item_mode' => 'BATCH',
            'execution_detail' => 'ดำเนินการเรียบร้อยแล้ว',
            'officer_decision' => 'APPROVED',
            'officer_name' => 'เจ้าหน้าที่ ทดสอบ',
            'officer_position' => 'นักวิชาการคอมพิวเตอร์',
            'officer_reviewed_date' => '4 ธันวาคม 2569',
            'officer_reviewed_time' => '09:18',
            'document_name' => 'CC-CN-05_000055.pdf',
            'additional_files' => [
                [
                    'document_id' => 101,
                    'document_type_code' => 'CN05_DEVICE_LIST',
                    'additional_name' => 'รายการอุปกรณ์.xlsx',
                ],
                [
                    'document_id' => 102,
                    'document_type_code' => 'CN05_OFFICER_RESULT',
                    'additional_name' => 'ผลจัดสรร-ip.xlsx',
                ],
            ],
            'requires_student_roster' => false,
            'has_student_roster' => false,
            'student_roster_version_count' => 0,
            'dean_decision' => 'APPROVED',
            'dean_name' => 'ผู้รับรอง ทดสอบ',
            'dean_position' => 'คณบดี',
            'dean_is_acting' => false,
        ];

        $html = view('portal.detail', ['record' => $record, 'role' => 'officer'])->render();
        $attachmentsStart = strpos($html, 'เอกสารแนบเพื่อตรวจสอบ');
        $resultStart = strpos($html, 'ผลการดำเนินการ', $attachmentsStart);
        $attachmentsSection = substr($html, $attachmentsStart, $resultStart - $attachmentsStart);

        $this->assertStringContainsString('รายการอุปกรณ์.xlsx', $attachmentsSection);
        $this->assertStringNotContainsString('ผลจัดสรร-ip.xlsx', $attachmentsSection);
        $this->assertStringContainsString('portal-card attachment-card course-result officer-result-section', $html);
        $this->assertStringContainsString('officer-result-section__heading', $html);
        $this->assertStringContainsString('aria-label="แก้ไขรายละเอียดและไฟล์ผลการดำเนินการ"', $html);
        $this->assertStringContainsString('document-row officer-result-card', $html);
        $this->assertStringContainsString('officer-result-card__item officer-result-card__detail', $html);
        $this->assertStringContainsString('officer-result-card__item officer-result-card__approval', $html);
        $this->assertStringContainsString('ได้รับการอนุมัติโดย: เจ้าหน้าที่ ทดสอบ', $html);
        $this->assertStringContainsString('ตำแหน่ง: นักวิชาการคอมพิวเตอร์', $html);
        $this->assertStringContainsString('วันที่อนุมัติ: 4 ธันวาคม 2569', $html);
        $this->assertStringContainsString('เวลาที่อนุมัติ: 09:18 น.', $html);
        $this->assertStringContainsString('officer-result-card__item officer-result-card__file officer-result-file', $html);
        $this->assertStringContainsString('ดาวน์โหลดไฟล์ผลการดำเนินการ', $html);
        $this->assertStringContainsString('officer-result-file', $html);
        $this->assertStringContainsString('ผลจัดสรร-ip.xlsx', substr($html, $resultStart));
        $this->assertGreaterThan(strpos($html, 'ผลจัดสรร-ip.xlsx', $resultStart), strpos($html, 'ได้รับการอนุมัติโดย:', $resultStart));
        $this->assertStringContainsString('enctype="multipart/form-data"', $html);
        $this->assertStringContainsString('name="result_file"', $html);
        $this->assertStringContainsString('เลือกไฟล์ผลใหม่ (.xlsx หรือ .csv)', $html);

        $requesterHtml = view('portal.request-detail', ['record' => $record])->render();

        $this->assertStringContainsString('course-result officer-result-section', $requesterHtml);
        $this->assertStringContainsString('document-row officer-result-card', $requesterHtml);
        $this->assertStringContainsString('officer-result-card__item officer-result-card__detail', $requesterHtml);
        $this->assertStringContainsString('officer-result-card__item officer-result-card__approval', $requesterHtml);
        $this->assertStringContainsString('ได้รับการอนุมัติโดย: เจ้าหน้าที่ ทดสอบ', $requesterHtml);
        $this->assertStringContainsString('ตำแหน่ง: นักวิชาการคอมพิวเตอร์', $requesterHtml);
        $this->assertStringContainsString('วันที่อนุมัติ: 4 ธันวาคม 2569', $requesterHtml);
        $this->assertStringContainsString('เวลาที่อนุมัติ: 09:18 น.', $requesterHtml);
        $this->assertStringContainsString('officer-result-card__item officer-result-card__file officer-result-file', $requesterHtml);
        $this->assertStringContainsString('ผลจัดสรร-ip.xlsx', $requesterHtml);
        $this->assertGreaterThan(strpos($requesterHtml, 'ผลจัดสรร-ip.xlsx'), strpos($requesterHtml, 'ได้รับการอนุมัติโดย:'));
        $this->assertStringContainsString('ดาวน์โหลดไฟล์ผลการดำเนินการ ผลจัดสรร-ip.xlsx', $requesterHtml);
        $this->assertDoesNotMatchRegularExpression('/officer-result-section__heading[^>]*>\s*<h3>\s*<svg/', $requesterHtml);
        $this->assertMatchesRegularExpression('/officer-result-card__detail[^>]*>\s*<svg[^>]*class="[^"]*portal-icon/', $requesterHtml);
    }

    public function test_all_officer_result_sections_place_the_edit_action_in_the_shared_heading(): void
    {
        $source = file_get_contents(resource_path('views/portal/detail.blade.php'));

        $this->assertSame(6, substr_count($source, 'class="officer-result-section__heading"'));
        $this->assertSame(6, substr_count($source, 'data-open-dialog="edit-result-dialog" aria-label='));
    }

    public function test_all_requester_result_variants_use_the_shared_result_card_layout(): void
    {
        $source = file_get_contents(resource_path('views/portal/request-detail.blade.php'));

        $this->assertSame(6, substr_count($source, 'class="officer-result-section__heading"'));
        $this->assertSame(6, substr_count($source, 'class="document-row officer-result-card"'));
        $this->assertSame(6, substr_count($source, 'class="officer-result-card__item officer-result-card__detail"'));
    }

    public function test_network_forms_reuse_the_cc_ited_form_shell_and_components(): void
    {
        $html = view('portal.network-form', [
            'formType' => 'CC-CN-03',
            'definition' => [
                'name' => 'แบบฟอร์มขอใช้งาน Group mail',
                'short_name' => 'ขอใช้งาน Group mail',
            ],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('<main class="form-layout network-form-layout">', $html);
        $this->assertStringNotContainsString('reason-banner reason-banner--message', $html);
        $this->assertStringContainsString('class="form-card__body"', $html);
        $this->assertStringContainsString('<h2>ส่วนที่ 1: ข้อมูลส่วนงานและรายละเอียดคำร้อง</h2>', $html);
        $this->assertStringNotContainsString('id="network-unit-heading"', $html);
        $this->assertStringNotContainsString('name="contact_name"', $html);
        $this->assertStringContainsString('class="searchable-select"', $html);
        $this->assertStringContainsString('name="target_subdept_id"', $html);
        $this->assertStringContainsString('data-searchable-select-depends-on="target_dept_id"', $html);
        $this->assertMatchesRegularExpression('/form-label form-label--wide col-span-full[^>]*for="purpose"/', $html);
        $this->assertMatchesRegularExpression('/class="col-span-full">\s*<label[^>]*>.*?name="group_mail_local_part"/s', $html);
        $this->assertGreaterThan(strpos($html, 'name="purpose"'), strpos($html, 'name="group_mail_local_part"'));
        $this->assertMatchesRegularExpression('/name="service_starts_on"[^>]*min="'.preg_quote(now()->toDateString(), '/').'"[^>]*data-network-start-date/', $html);
        $this->assertMatchesRegularExpression('/name="service_ends_on"[^>]*min="'.preg_quote(now()->addDay()->toDateString(), '/').'"[^>]*data-network-end-date/', $html);
        $this->assertStringContainsString('class="stepper"', $html);
        $this->assertStringContainsString('aria-label="ล้างแบบฟอร์ม"', $html);
        $this->assertStringContainsString('id="discard-dialog"', $html);
        $this->assertStringNotContainsString('id="finish-dialog"', $html);
        $this->assertStringContainsString('เอกสารเพิ่มเติม', $html);
        $this->assertStringContainsString('name="additional_documents[]"', $html);
        $this->assertStringNotContainsString('ดาวน์โหลด Template รายชื่อ', $html);
    }

    public function test_group_mail_coordinator_admin_and_certification_are_rendered_on_step_two(): void
    {
        $html = view('portal.network-form', [
            'formType' => 'CC-CN-03',
            'definition' => [
                'name' => 'แบบฟอร์มขอใช้งาน Group mail',
                'short_name' => 'ขอใช้งาน Group mail',
            ],
            'step' => 2,
            'steps' => [
                1 => 'ข้อมูลส่วนงานและรายละเอียดคำร้อง',
                2 => 'ข้อมูลผู้ประสานงานและผู้ดูแล (Admin) Group mail และคำรับรอง',
                3 => 'เลือกผู้รับรองและตรวจสอบเอกสาร',
            ],
            'data' => [
                'form_type_code' => 'CC-CN-03',
                'contact_position' => 'นักวิชาการคอมพิวเตอร์',
            ],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('<h2>ส่วนที่ 2: ข้อมูลผู้ประสานงานและผู้ดูแล (Admin) Group mail และคำรับรอง</h2>', $html);
        $this->assertStringContainsString('<h3>ข้อมูลผู้ประสานงาน</h3>', $html);
        $this->assertStringContainsString('name="contact_first"', $html);
        $this->assertStringContainsString('name="contact_last"', $html);
        $this->assertMatchesRegularExpression('/name="contact_position"[^>]*value="นักวิชาการคอมพิวเตอร์"[^>]*required/', $html);
        $this->assertStringContainsString('name="contact_email"', $html);
        $this->assertStringContainsString('<h3>ข้อมูลผู้ดูแล (Admin) Group mail</h3>', $html);
        $this->assertSame(2, substr_count($html, 'data-admin-person-sync-group="group-mail-admin"'));
        foreach (['first_name', 'last_name'] as $searchField) {
            $this->assertStringContainsString('data-admin-person-selection-field="'.$searchField.'"', $html);
            $this->assertStringContainsString('data-admin-person-search-field="'.$searchField.'"', $html);
        }
        $this->assertMatchesRegularExpression('/name="group_admin_position"[^>]*readonly/', $html);
        $this->assertMatchesRegularExpression('/name="group_admin_email"[^>]*readonly/', $html);
        foreach (['group_admin_first', 'group_admin_last', 'group_admin_position', 'group_admin_email', 'group_admin_phone'] as $field) {
            $this->assertMatchesRegularExpression('/name="'.$field.'"[^>]*required/', $html);
        }
        $this->assertStringContainsString('ข้าพเจ้าขอรับรองว่าจะปฏิบัติตามกฎระเบียบ', $html);
        $this->assertStringContainsString('รับผิดชอบในข้อความใด ๆ ที่ส่งออกจาก Group mail', $html);
        $this->assertStringContainsString('name="additional_documents[]"', $html);
        $this->assertStringNotContainsString('name="purpose"', $html);
        $this->assertStringNotContainsString('name="contact_name"', $html);
        $this->assertStringNotContainsString('id="finish-dialog"', $html);
        $this->assertStringNotContainsString('ดาวน์โหลด Template รายชื่อ', $html);
    }

    public function test_group_mail_step_three_reuses_the_dean_review_and_pdf_layout_with_additional_documents(): void
    {
        $html = view('portal.network-form', [
            'formType' => 'CC-CN-03',
            'definition' => [
                'name' => 'แบบฟอร์มขอใช้งาน Group mail',
                'short_name' => 'ขอใช้งาน Group mail',
            ],
            'step' => 3,
            'data' => [
                'form_type_code' => 'CC-CN-03',
                'dean_pers_id' => 999,
                'additional_files' => [[
                    'additional_name' => 'supporting-document.pdf',
                    'additional_size' => 1024,
                ]],
            ],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'deanOptions' => [999 => 'ผู้รับรอง ทดสอบ'],
            'documentDownloadFilename' => 'CC-CN-03_000123.pdf',
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('เลือกผู้รับรองและตรวจสอบเอกสาร', $html);
        $this->assertStringContainsString('name="dean_pers_id"', $html);
        $this->assertStringContainsString('CC-CN-03_000123.pdf', $html);
        $this->assertStringContainsString('data-pdf-preview', $html);
        $this->assertStringContainsString('id="finish-dialog"', $html);
        $this->assertStringContainsString('name="additional_documents[]"', $html);
        $this->assertStringContainsString('เอกสารเพิ่มเติมที่แนบมา', $html);
        $this->assertStringContainsString('supporting-document.pdf', $html);
        $this->assertStringNotContainsString('ดาวน์โหลด Template รายชื่อ', $html);
    }

    public function test_group_mail_pdf_uses_the_cc_cn_03_form_content(): void
    {
        $html = view('portal.network-group-mail-document-pdf', [
            'record' => [
                'form_type_code' => 'CC-CN-03',
                'request_no' => 'SWU-2026-000123',
                'unit' => 'สำนักคอมพิวเตอร์',
                'purpose' => 'ใช้สื่อสารภายในส่วนงาน',
                'group_mail_local_part' => 'computer-center',
                'service_starts_on' => '2026-11-20',
                'service_ends_on' => null,
                'contact_name' => 'ผู้ประสานงาน ทดสอบ',
                'contact_position' => 'เจ้าหน้าที่ประสานงาน',
                'contact_email' => 'coordinator@g.swu.ac.th',
                'contact_phone' => '02-649-5001',
                'new_admin_name' => 'ผู้ดูแล ทดสอบ',
                'new_admin_position' => 'นักวิชาการคอมพิวเตอร์',
                'new_admin_email' => 'admin@g.swu.ac.th',
                'new_admin_phone' => '02-649-5000',
            ],
        ])->render();

        $this->assertStringContainsString('บริการขอใช้งาน Group mail (g.swu.ac.th)', $html);
        $this->assertStringContainsString('computer-center@g.swu.ac.th', $html);
        $this->assertStringContainsString('ผู้ดูแล (Admin) Group mail', $html);
        $this->assertStringContainsString('สำหรับผู้ดูแล Group mail', $html);
        $this->assertStringContainsString('<p>ตำแหน่ง <span>นักวิชาการคอมพิวเตอร์</span></p>', $html);
        $this->assertStringContainsString('รับผิดชอบในข้อความใด ๆ ที่ส่งออกจาก Group mail', $html);
        $this->assertStringNotContainsString('<aside class="account-note"', $html);
        $this->assertStringNotContainsString('หมายเหตุ', $html);
    }

    public function test_group_mail_change_form_reuses_the_cc_cn_03_three_step_layout_and_upload(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(PortalController::class, 'networkUsesDeanReviewStep');

        $this->assertTrue($method->invoke($controller, 'CC-CN-04'));

        $stepOne = view('portal.network-form', [
            'formType' => 'CC-CN-04',
            'definition' => [
                'name' => 'แบบฟอร์มขอเปลี่ยนแปลงการใช้งาน Group mail',
                'short_name' => 'เปลี่ยนแปลง Group mail',
            ],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('ข้อมูลผู้ประสานงานและคำรับรอง', $stepOne);
        $this->assertStringContainsString('name="change_types[]"', $stepOne);
        $this->assertStringContainsString('name="current_group_mail"', $stepOne);
        $this->assertStringContainsString('name="new_group_mail"', $stepOne);
        $this->assertStringContainsString('name="reason"', $stepOne);
        $this->assertStringContainsString('วัตถุประสงค์การเปลี่ยนแปลง/ยกเลิก', $stepOne);
        $this->assertMatchesRegularExpression('/fieldset class="radio-fieldset website-three-column-options col-span-full"[^>]*data-group-mail-change-type/', $stepOne);
        $this->assertSame(3, substr_count($stepOne, 'type="checkbox" name="change_types[]"'));
        $this->assertStringNotContainsString('<select id="change_type"', $stepOne);
        $this->assertMatchesRegularExpression('/data-group-mail-change-section="RENAME"[^>]*hidden/', $stepOne);
        $this->assertDoesNotMatchRegularExpression('/name="current_group_mail"[^>]*required/', $stepOne);
        $this->assertMatchesRegularExpression('/data-group-mail-change-section="CHANGE_ADMIN"[^>]*hidden/', $stepOne);
        $this->assertMatchesRegularExpression('/data-group-mail-change-section="CANCEL"[^>]*hidden/', $stepOne);
        $this->assertStringContainsString('name="new_admin_buasri_id"', $stepOne);
        $this->assertSame(2, substr_count($stepOne, 'data-admin-person-sync-group="new-admin"'));
        foreach (['first_name', 'last_name'] as $searchField) {
            $this->assertStringContainsString('data-admin-person-selection-field="'.$searchField.'"', $stepOne);
            $this->assertStringContainsString('data-admin-person-search-field="'.$searchField.'"', $stepOne);
        }
        $this->assertMatchesRegularExpression('/name="new_admin_position"[^>]*readonly/', $stepOne);
        $this->assertMatchesRegularExpression('/name="new_admin_email"[^>]*readonly/', $stepOne);
        foreach (['new_admin_first', 'new_admin_last', 'new_admin_position', 'new_admin_email', 'new_admin_phone'] as $field) {
            $this->assertStringContainsString('name="'.$field.'"', $stepOne);
        }
        $this->assertMatchesRegularExpression('/form-label form-label--wide col-span-full group-mail-change-section--divided[^>]*for="reason"/', $stepOne);
        $this->assertStringContainsString('name="additional_documents[]"', $stepOne);
        $this->assertStringNotContainsString('id="finish-dialog"', $stepOne);

        $stepTwo = view('portal.network-form', [
            'formType' => 'CC-CN-04',
            'definition' => [
                'name' => 'แบบฟอร์มขอเปลี่ยนแปลงการใช้งาน Group mail',
                'short_name' => 'เปลี่ยนแปลง Group mail',
            ],
            'step' => 2,
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('<h2>ส่วนที่ 2: ข้อมูลผู้ประสานงานและคำรับรอง</h2>', $stepTwo);
        $this->assertStringContainsString('ชื่อผู้ประสานงาน', $stepTwo);
        $this->assertStringContainsString('นามสกุลผู้ประสานงาน', $stepTwo);
        $this->assertStringContainsString('ข้าพเจ้าจะรับผิดชอบดูแล Group mail ตามที่ได้รับมอบหมาย', $stepTwo);
        $this->assertStringContainsString('name="additional_documents[]"', $stepTwo);
        $this->assertStringNotContainsString('name="contact_name"', $stepTwo);
    }

    public function test_group_mail_change_fields_follow_the_selected_change_type(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $baseViewData = [
            'formType' => 'CC-CN-04',
            'definition' => [
                'name' => 'แบบฟอร์มขอเปลี่ยนแปลงการใช้งาน Group mail',
                'short_name' => 'เปลี่ยนแปลง Group mail',
            ],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'errors' => new ViewErrorBag(),
        ];

        $multiHtml = view('portal.network-form', $baseViewData + [
            'data' => [
                'change_types' => ['RENAME', 'CHANGE_ADMIN', 'CANCEL'],
                'current_group_mail' => 'old-name',
                'new_group_mail' => 'new-name',
                'cancel_group_mail' => 'cancel-name',
            ],
        ])->render();
        foreach (['RENAME', 'CHANGE_ADMIN', 'CANCEL'] as $changeType) {
            $this->assertMatchesRegularExpression('/name="change_types\[\]" value="'.$changeType.'"[^>]*checked/', $multiHtml);
            $this->assertMatchesRegularExpression('/data-group-mail-change-section="'.$changeType.'"(?![^>]*hidden)[^>]*>/', $multiHtml);
        }
        $this->assertSame(3, substr_count($multiHtml, 'group-mail-change-section--divided'));
        $this->assertMatchesRegularExpression('/name="current_group_mail"[^>]*required/', $multiHtml);
        $this->assertStringContainsString('Group mail เดิม (ไม่ต้องใส่ @g.swu.ac.th)', $multiHtml);
        $this->assertMatchesRegularExpression('/name="new_group_mail"[^>]*required/', $multiHtml);
        $this->assertMatchesRegularExpression('/name="cancel_group_mail"[^>]*required/', $multiHtml);
        foreach (['new_admin_first', 'new_admin_last', 'new_admin_position', 'new_admin_email', 'new_admin_phone'] as $field) {
            $this->assertMatchesRegularExpression('/name="'.$field.'"[^>]*required/', $multiHtml);
        }
        $this->assertMatchesRegularExpression('/<div class="col-span-full">.*?name="new_admin_phone"/s', $multiHtml);

        $rulesMethod = new \ReflectionMethod(PortalController::class, 'networkDetailRules');
        $rules = $rulesMethod->invoke($controller, 'CC-CN-04', false);
        $this->assertContains('array', $rules['change_types']);
        $this->assertArrayHasKey('change_types.*', $rules);
        $this->assertArrayHasKey('cancel_group_mail', $rules);

        $payloadMethod = new \ReflectionMethod(PortalController::class, 'networkDetailPayload');
        $payload = $payloadMethod->invoke($controller, 'CC-CN-04', [
            'change_types' => ['CANCEL', 'RENAME', 'CHANGE_ADMIN'],
            'current_group_mail' => 'current-name',
            'new_group_mail' => 'new-name',
            'cancel_group_mail' => 'cancel-name',
            'reason' => 'ดำเนินการหลายประเภท',
        ]);
        $this->assertSame('RENAME,CHANGE_ADMIN,CANCEL', $payload['change_type']);
        $this->assertSame('current-name', $payload['current_group_mail']);
        $this->assertSame('new-name', $payload['new_group_mail']);
        $this->assertSame('cancel-name', $payload['cancel_group_mail']);

        $changeAdminPayload = $payloadMethod->invoke($controller, 'CC-CN-04', [
            'change_types' => ['CHANGE_ADMIN'],
            'current_group_mail' => null,
            'new_group_mail' => null,
            'reason' => 'เปลี่ยนผู้ดูแล',
        ]);
        $this->assertNull($changeAdminPayload['current_group_mail']);

        $titleMethod = new \ReflectionMethod(PortalController::class, 'networkRequestTitle');
        $this->assertSame('เปลี่ยนชื่อ Group mail / ยกเลิก Group mail', $titleMethod->invoke($controller, 'CC-CN-04', [
            'change_types' => ['RENAME', 'CANCEL'],
        ]));
    }

    public function test_group_mail_change_step_three_matches_cc_cn_03_review_layout(): void
    {
        $html = view('portal.network-form', [
            'formType' => 'CC-CN-04',
            'definition' => [
                'name' => 'แบบฟอร์มขอเปลี่ยนแปลงการใช้งาน Group mail',
                'short_name' => 'เปลี่ยนแปลง Group mail',
            ],
            'step' => 3,
            'data' => [
                'form_type_code' => 'CC-CN-04',
                'dean_pers_id' => 999,
                'additional_files' => [[
                    'additional_name' => 'supporting-document.pdf',
                    'additional_size' => 1024,
                ]],
            ],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'deanOptions' => [999 => 'ผู้รับรอง ทดสอบ'],
            'documentDownloadFilename' => 'CC-CN-04_000123.pdf',
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('เลือกผู้รับรองและตรวจสอบเอกสาร', $html);
        $this->assertStringContainsString('name="dean_pers_id"', $html);
        $this->assertStringContainsString('CC-CN-04_000123.pdf', $html);
        $this->assertStringContainsString('data-pdf-preview', $html);
        $this->assertStringContainsString('id="finish-dialog"', $html);
        $this->assertStringContainsString('name="additional_documents[]"', $html);
        $this->assertStringContainsString('supporting-document.pdf', $html);
    }

    public function test_group_mail_change_pdf_uses_the_cc_cn_04_form_content(): void
    {
        $html = view('portal.network-group-mail-change-document-pdf', [
            'record' => [
                'form_type_code' => 'CC-CN-04',
                'request_no' => 'SWU-2026-000123',
                'unit' => 'สำนักคอมพิวเตอร์',
                'change_type' => 'RENAME',
                'current_group_mail' => 'old-name',
                'new_group_mail' => 'new-name',
                'change_purpose' => 'ปรับชื่อให้ตรงกับภารกิจของส่วนงาน',
                'reason' => 'เหตุผลจากการพิจารณาที่ต้องไม่เขียนทับวัตถุประสงค์',
                'contact_name' => 'ผู้ดูแล ทดสอบ',
                'contact_position' => 'นักวิชาการคอมพิวเตอร์',
                'contact_email' => 'admin@g.swu.ac.th',
                'contact_phone' => '02-649-5000',
            ],
        ])->render();

        $this->assertStringContainsString('บริการขอเปลี่ยนแปลงการใช้งาน Group mail (g.swu.ac.th)', $html);
        $this->assertStringContainsString('เปลี่ยนชื่อ Group mail', $html);
        $this->assertStringContainsString('old-name@g.swu.ac.th', $html);
        $this->assertStringContainsString('new-name@g.swu.ac.th', $html);
        $this->assertStringContainsString('วัตถุประสงค์การเปลี่ยนแปลง/ยกเลิก', $html);
        $this->assertStringContainsString('ปรับชื่อให้ตรงกับภารกิจของส่วนงาน', $html);
        $this->assertStringNotContainsString('เหตุผลจากการพิจารณาที่ต้องไม่เขียนทับวัตถุประสงค์', $html);
        $this->assertStringContainsString('สำหรับผู้ดูแล Group mail', $html);
        $this->assertStringContainsString('รับผิดชอบในข้อความใด ๆ ที่ส่งออกจาก Group mail', $html);

        $detailHtml = view('components.request-data', ['record' => [
            'form_type_code' => 'CC-CN-04',
            'change_type' => 'RENAME',
            'current_group_mail' => 'old-name',
            'new_group_mail' => 'new-name',
            'change_purpose' => 'ปรับชื่อให้ตรงกับภารกิจของส่วนงาน',
            'reason' => 'เหตุผลจากการพิจารณาที่ต้องไม่เขียนทับวัตถุประสงค์',
        ]])->render();
        $this->assertStringContainsString('ปรับชื่อให้ตรงกับภารกิจของส่วนงาน', $detailHtml);
        $this->assertStringNotContainsString('เหตุผลจากการพิจารณาที่ต้องไม่เขียนทับวัตถุประสงค์', $detailHtml);

        $changeAdminHtml = view('portal.network-group-mail-change-document-pdf', [
            'record' => [
                'form_type_code' => 'CC-CN-04',
                'request_no' => 'SWU-2026-000124',
                'unit' => 'สำนักคอมพิวเตอร์',
                'change_type' => 'CHANGE_ADMIN',
                'current_group_mail' => null,
                'new_group_mail' => null,
                'reason' => 'เปลี่ยนผู้ดูแล',
                'contact_name' => 'ผู้ดูแล คนใหม่',
                'contact_position' => 'นักวิชาการคอมพิวเตอร์',
                'contact_email' => 'new-admin@g.swu.ac.th',
                'contact_phone' => '02-649-5000',
            ],
        ])->render();
        $this->assertStringNotContainsString('<span>Group mail ปัจจุบัน</span>', $changeAdminHtml);

        $multiHtml = view('portal.network-group-mail-change-document-pdf', [
            'record' => [
                'form_type_code' => 'CC-CN-04',
                'request_no' => 'SWU-2026-000125',
                'change_type' => 'RENAME,CHANGE_ADMIN,CANCEL',
                'current_group_mail' => 'old-name',
                'new_group_mail' => 'new-name',
                'cancel_group_mail' => 'cancel-name',
                'new_admin_name' => 'ผู้ดูแล คนใหม่',
                'new_admin_position' => 'นักวิชาการคอมพิวเตอร์',
                'new_admin_email' => 'new-admin@g.swu.ac.th',
                'new_admin_phone' => '02-649-5000',
            ],
        ])->render();
        $this->assertStringContainsString('เปลี่ยนชื่อ Group mail / เปลี่ยนผู้ดูแล Group mail / ยกเลิก Group mail', $multiHtml);
        $this->assertStringContainsString('old-name@g.swu.ac.th', $multiHtml);
        $this->assertStringContainsString('new-name@g.swu.ac.th', $multiHtml);
        $this->assertStringContainsString('ผู้ดูแล คนใหม่', $multiHtml);
        $this->assertStringContainsString('cancel-name@g.swu.ac.th', $multiHtml);

        foreach (['dean-review', 'officer-detail'] as $variant) {
            $multiDetailHtml = view('components.request-data', [
                'variant' => $variant,
                'record' => [
                    'form_type_code' => 'CC-CN-04',
                    'change_type' => 'RENAME,CHANGE_ADMIN,CANCEL',
                    'current_group_mail' => 'old-name',
                    'new_group_mail' => 'new-name',
                    'cancel_group_mail' => 'cancel-name',
                ],
            ])->render();
            $this->assertMatchesRegularExpression(
                '/detail-field detail-field--wide[^>]*><dt>Group mail ที่ต้องการยกเลิก<\/dt>/',
                $multiDetailHtml,
                "Failed asserting full-width cancellation Group mail for {$variant}.",
            );
        }
    }

    public function test_group_mail_dates_require_today_or_later_and_an_end_after_the_start(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(PortalController::class, 'networkDetailRules');
        $rules = $method->invoke($controller, 'CC-CN-03', false);

        $this->assertContains('after_or_equal:today', $rules['service_starts_on']);
        $this->assertContains('after:service_starts_on', $rules['service_ends_on']);
        $this->assertNotContains('after_or_equal:service_starts_on', $rules['service_ends_on']);
    }

    public function test_group_mail_requires_separate_coordinator_and_admin_contacts(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(PortalController::class, 'networkCoordinatorRules');
        $rules = $method->invoke($controller, 'CC-CN-03');

        foreach (['contact_first', 'contact_last', 'contact_position', 'contact_email', 'contact_phone'] as $field) {
            $this->assertArrayHasKey($field, $rules);
            $this->assertContains('required', $rules[$field]);
        }
        foreach (['group_admin_first', 'group_admin_last', 'group_admin_position', 'group_admin_email', 'group_admin_phone'] as $field) {
            $this->assertArrayHasKey($field, $rules);
            $this->assertContains('required', $rules[$field]);
        }
    }

    public function test_group_mail_display_title_uses_the_requested_local_part(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(PortalController::class, 'networkDisplayTitle');
        $request = new CourseRequest([
            'form_type_code' => 'CC-CN-03',
            'request_title' => 'computer-center@g.swu.ac.th',
        ]);
        $detail = new CcCn03RequestDetail([
            'group_mail_local_part' => 'computer-center',
        ]);

        $this->assertSame(
            'ขอใช้งาน Group mail-computer-center',
            $method->invoke($controller, $request, $detail),
        );
    }

    public function test_group_mail_change_display_title_uses_the_selected_change_type(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(PortalController::class, 'networkDisplayTitle');
        $request = new CourseRequest([
            'form_type_code' => 'CC-CN-04',
            'request_title' => 'ชื่อเดิมที่บันทึกไว้',
        ]);

        foreach ([
            'RENAME' => 'เปลี่ยนชื่อ Group mail',
            'CHANGE_ADMIN' => 'เปลี่ยนผู้ดูแล Group mail',
            'CANCEL' => 'ยกเลิก Group mail',
        ] as $changeType => $expectedTitle) {
            $detail = new CcCn04RequestDetail(['change_type' => $changeType]);
            $this->assertSame($expectedTitle, $method->invoke($controller, $request, $detail));
        }

        $baseRecord = [
            'id' => 104,
            'number' => 'SWU-2026-000104',
            'form_type_code' => 'CC-CN-04',
            'project_name' => 'เปลี่ยนชื่อ Group mail',
            'submitted_at' => '2026-11-19',
            'unit' => 'คณะสังคมศาสตร์',
            'subunit' => null,
            'proposer' => 'ผู้ประสานงาน ทดสอบ',
        ];
        $userHtml = view('portal.requests', [
            'records' => collect([$baseRecord + ['status' => 'PENDING_DEAN_REVIEW']]),
            'role' => 'user',
            'statuses' => ['PENDING_DEAN_REVIEW' => 'รอการรับรอง'],
        ])->render();
        $officerHtml = view('portal.requests', [
            'records' => collect([$baseRecord + ['status' => 'UNDER_OFFICER_REVIEW']]),
            'role' => 'officer',
            'statuses' => ['UNDER_OFFICER_REVIEW' => 'รออนุมัติ'],
        ])->render();

        $this->assertStringContainsString('เปลี่ยนชื่อ Group mail (CC-CN-04)', $userHtml);
        $this->assertStringContainsString('เปลี่ยนชื่อ Group mail', $officerHtml);
        $this->assertStringNotContainsString('เปลี่ยนชื่อ Group mail (CC-CN-04)', $officerHtml);
    }

    public function test_requester_and_officer_lists_render_the_server_batch_title(): void
    {
        $record = [
            'id' => 106,
            'number' => 'SWU-2026-000106',
            'form_type_code' => 'CC-CN-06',
            'item_mode' => 'BATCH',
            'project_name' => 'ขอ IP Address สำหรับเครื่องแม่ข่าย จำนวน 2 รายการ',
            'submitted_at' => '2026-11-26',
            'proposer' => 'ผู้ประสานงาน ทดสอบ',
        ];
        $userHtml = view('portal.requests', [
            'records' => collect([$record + ['status' => 'PENDING_DEAN_REVIEW']]),
            'role' => 'user',
            'statuses' => ['PENDING_DEAN_REVIEW' => 'รอการรับรอง'],
        ])->render();
        $officerHtml = view('portal.requests', [
            'records' => collect([$record + ['status' => 'UNDER_OFFICER_REVIEW']]),
            'role' => 'officer',
            'statuses' => ['UNDER_OFFICER_REVIEW' => 'รออนุมัติ'],
        ])->render();

        $this->assertStringContainsString('ขอ IP Address สำหรับเครื่องแม่ข่ายหลายรายการ (CC-CN-06)', $userHtml);
        $this->assertStringContainsString('>ขอ IP Address สำหรับเครื่องแม่ข่ายหลายรายการ</span>', $officerHtml);
        $this->assertStringNotContainsString('จำนวน 2 รายการ', $officerHtml);
    }

    public function test_internet_id_step_two_shows_the_account_certification(): void
    {
        $html = view('portal.network-form', [
            'formType' => 'CC-CN-02',
            'definition' => [
                'name' => 'แบบฟอร์มขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)',
                'short_name' => 'ขอบัญชี Internet ID',
            ],
            'step' => 2,
            'data' => [
                'form_type_code' => 'CC-CN-02',
                'additional_files' => [[
                    'additional_name' => 'account-list.xlsx',
                    'additional_size' => 1024,
                    'additional_is_network_list' => true,
                ]],
                'contact_first' => 'สมหญิง',
                'contact_last' => 'ทดสอบ',
                'contact_position' => 'นักวิชาการคอมพิวเตอร์',
                'contact_email' => 'requester@g.swu.ac.th',
                'contact_phone' => '02-649-5000',
            ],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('class="website-certification"', $html);
        $this->assertStringContainsString('<h2>ส่วนที่ 2: ผู้ประสานงานและคำรับรอง</h2>', $html);
        $this->assertStringContainsString('name="contact_first"', $html);
        $this->assertStringContainsString('name="contact_last"', $html);
        $this->assertStringNotContainsString('name="contact_name"', $html);
        $this->assertMatchesRegularExpression('/name="contact_position"[^>]*required/', $html);
        $this->assertMatchesRegularExpression('/name="contact_first"[^>]*value="สมหญิง"/', $html);
        $this->assertMatchesRegularExpression('/name="contact_last"[^>]*value="ทดสอบ"/', $html);
        $this->assertMatchesRegularExpression('/name="contact_email"[^>]*value="requester@g\.swu\.ac\.th"/', $html);
        $this->assertStringContainsString('class="stepper-upload"', $html);
        $this->assertStringContainsString('name="additional_documents[]"', $html);
        $this->assertStringContainsString('name="network_list_file"', $html);
        $this->assertStringContainsString('ข้าพเจ้าขอรับรองว่าจะแจ้งให้ผู้รับบัญชีผู้ใช้งานอินเทอร์เน็ต', $html);
        $this->assertStringContainsString('ไม่ยอมให้ผู้อื่นมาร่วมใช้บัญชีผู้ใช้งานอินเทอร์เน็ต', $html);
        $this->assertStringContainsString('รับผิดชอบในข้อความใดๆ ที่เขียนออกไปในที่ “สาธารณะ”', $html);
        $this->assertStringContainsString('ผู้รับบัญชีผู้ใช้งานอินเทอร์เน็ตต้องรับผิดชอบในการใช้งานเครือข่ายบัวศรี', $html);
        $this->assertStringNotContainsString('id="finish-dialog"', $html);
    }

    public function test_internet_id_step_three_matches_the_existing_dean_review_step(): void
    {
        $html = view('portal.network-form', [
            'formType' => 'CC-CN-02',
            'definition' => [
                'name' => 'แบบฟอร์มขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)',
                'short_name' => 'ขอบัญชี Internet ID',
            ],
            'step' => 3,
            'data' => [
                'form_type_code' => 'CC-CN-02',
                'dean_pers_id' => 999,
                'additional_files' => [[
                    'additional_name' => 'account-list.xlsx',
                    'additional_size' => 1024,
                    'additional_is_network_list' => true,
                ]],
            ],
            'departments' => collect([100 => 'ส่วนงานทดสอบ']),
            'deanOptions' => [999 => 'ผู้รับรอง ทดสอบ'],
            'documentDownloadFilename' => 'CC-CN-02_000123.pdf',
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('เลือกผู้รับรองและตรวจสอบเอกสาร', $html);
        $this->assertStringNotContainsString('<h2>ส่วนที่ 3:', $html);
        $this->assertStringContainsString('name="dean_pers_id"', $html);
        $this->assertStringContainsString('name="dean_is_acting"', $html);
        $this->assertStringContainsString('ตรวจสอบเอกสารคำร้อง', $html);
        $this->assertStringContainsString('CC-CN-02_000123.pdf', $html);
        $this->assertStringContainsString('data-pdf-preview', $html);
        $this->assertStringContainsString('เอกสารเพิ่มเติมที่แนบมา', $html);
        $this->assertStringContainsString('class="stepper-upload"', $html);
        $this->assertStringContainsString('id="finish-dialog"', $html);
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['CC-CN-05', 'purpose_code'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['CC-CN-06', 'purpose'])]
    public function test_ip_form_combines_request_and_coordinator_before_review(string $formType, string $purposeField): void
    {
        $context = [
            'formType' => $formType,
            'definition' => ['name' => $formType, 'short_name' => $formType],
            'departments' => collect(),
        ];

        $form = view('portal.network-form', $context + ['step' => 1])->render();
        $review = view('portal.network-form', $context + ['step' => 3])->render();

        $this->assertStringContainsString('name="'.$purposeField.'"', $form);
        $this->assertStringContainsString('name="contact_phone"', $form);
        $this->assertStringContainsString('name="additional_documents[]"', $form);
        $this->assertStringContainsString('name="dean_pers_id"', $review);
        $this->assertStringContainsString('id="pdf-preview-dialog"', $review);
        $this->assertStringNotContainsString('name="contact_phone"', $review);
        $this->assertSame(2, substr_count($form, 'class="stepper__item '));
        $this->assertSame(2, substr_count($review, 'class="stepper__item '));
        $this->assertMatchesRegularExpression('/stepper__item is-current[^>]*aria-current="step"[^>]*>\s*<span class="stepper__number">\s*2\s*<\/span>/', $review);
    }

    public function test_batch_capable_forms_show_single_or_file_mode(): void
    {
        foreach (['CC-CN-05', 'CC-CN-06'] as $formType) {
            $html = view('portal.network-form', [
                'formType' => $formType,
                'definition' => ['name' => $formType, 'short_name' => $formType],
                'departments' => collect([100 => 'ส่วนงานทดสอบ']),
                'errors' => new ViewErrorBag(),
            ])->render();

            $this->assertStringContainsString('name="item_mode"', $html);
            $this->assertStringContainsString('value="SINGLE"', $html);
            $this->assertStringContainsString('value="BATCH"', $html);
            $this->assertStringContainsString('name="additional_documents[]"', $html);
            $this->assertStringContainsString('data-roster-field-name="network_list_file"', $html);
            if ($formType === 'CC-CN-06') {
                $template = 'รายการเครื่องคอมพิวเตอร์แม่ข่ายที่ขอ IP Address.xlsx';
                $this->assertFileExists(public_path('templates/'.$template));
                $this->assertStringContainsString('download="'.$template.'"', $html);
                $this->assertStringContainsString('ใช้เป็นไฟล์รายการเครื่องแม่ข่าย', $html);
                $this->assertStringNotContainsString('name="list_file"', $html);
                $this->assertStringNotContainsString('<select id="item_mode"', $html);
                $this->assertStringNotContainsString('name="item_count"', $html);
                $this->assertStringNotContainsString('<select id="bypass_ipass_required"', $html);
                $this->assertStringContainsString('type="radio" name="bypass_ipass_required" value="1"', $html);
                $this->assertStringContainsString('type="radio" name="bypass_ipass_required" value="0"', $html);
                $this->assertDoesNotMatchRegularExpression('/name="bypass_ipass_required"[^>]*checked/', $html);
                $this->assertMatchesRegularExpression('/data-conditional="bypass_ipass_required"[^>]*data-when="1"[^>]*hidden/', $html);
                $this->assertMatchesRegularExpression('/name="bypass_ipass_reason"[^>]*disabled/', $html);
            }
        }
    }

    public function test_internet_id_roster_is_only_required_when_submitting_step_three(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(PortalController::class, 'mergeNetworkAdditionalFiles');
        $request = Request::create('/', 'POST');

        $draft = $method->invoke($controller, $request, [], [], false);

        $this->assertSame([], $draft['additional_files']);

        try {
            $method->invoke($controller, $request, [], [], true);
            $this->fail('Expected missing roster validation to fail on step three.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'กรุณาดาวน์โหลด template รายชื่อ และแนบข้อมูลรายชื่อขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)',
                $exception->errors()['network_list_file'][0],
            );
        }
    }

    public function test_internet_id_step_three_keeps_the_selection_error_for_an_unselected_roster(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(PortalController::class, 'mergeNetworkAdditionalFiles');
        $request = Request::create('/', 'POST');
        $draft = [
            'additional_files' => [[
                'additional_name' => 'internet-id-list.csv',
                'additional_path' => 'draft/internet-id-list.csv',
            ]],
        ];

        try {
            $method->invoke($controller, $request, $draft, [], true);
            $this->fail('Expected unselected roster validation to fail on step three.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'กรุณาเลือกไฟล์ Excel หรือ CSV หนึ่งไฟล์เป็นไฟล์รายชื่อผู้ขอบัญชี',
                $exception->errors()['network_list_file'][0],
            );
        }
    }

    public function test_network_list_filenames_use_their_template_names_and_request_code(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $filename = new \ReflectionMethod(PortalController::class, 'networkListDocumentFilename');

        $this->assertSame(
            'รายชื่อผู้ขอบัญชี Internet ID - AB12CD34.xlsx',
            $filename->invoke($controller, 'CN02_ACCOUNT_LIST', 'SWU-2026-AB12CD34', 'my-accounts.xlsx'),
        );
        $this->assertSame(
            'รายการอุปกรณ์ไอทีที่ขอ IP Address - AB12CD34.xlsx',
            $filename->invoke($controller, 'CN05_DEVICE_LIST', 'SWU-2026-AB12CD34', 'renamed.list.XLSX'),
        );
        $this->assertSame(
            'รายการอุปกรณ์ไอทีที่ขอ IP Address - AB12CD34.csv',
            $filename->invoke($controller, 'CN05_DEVICE_LIST', 'SWU-2026-AB12CD34', 'my-devices.csv'),
        );
        $this->assertSame(
            'รายการเครื่องคอมพิวเตอร์แม่ข่ายที่ขอ IP Address - AB12CD34.csv',
            $filename->invoke($controller, 'CN06_SERVER_LIST', 'SWU-2026-AB12CD34', 'my-servers.csv'),
        );
    }

    public function test_device_ip_batch_requires_selecting_one_spreadsheet_as_the_device_list(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(PortalController::class, 'mergeNetworkAdditionalFiles');
        $request = Request::create('/', 'POST');
        $draft = [
            'additional_files' => [[
                'additional_name' => 'device-list.xlsx',
                'additional_path' => 'draft/device-list.xlsx',
            ], [
                'additional_name' => 'supporting-document.pdf',
                'additional_path' => 'draft/supporting-document.pdf',
            ]],
        ];

        try {
            $method->invoke(
                $controller,
                $request,
                $draft,
                [],
                true,
                'ไฟล์รายการอุปกรณ์',
                'กรุณาดาวน์โหลด Template และแนบไฟล์รายการอุปกรณ์',
                'กรุณาเลือกไฟล์รายการอุปกรณ์',
            );
            $this->fail('Expected an unselected device list to fail validation.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'กรุณาเลือกไฟล์รายการอุปกรณ์',
                $exception->errors()['network_list_file'][0],
            );
        }
    }

    public function test_single_item_ip_forms_keep_attachments_without_a_list_designation(): void
    {
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(PortalController::class, 'mergeNetworkAdditionalFiles');
        $request = Request::create('/', 'POST');
        $session = new Store('single-device', new ArraySessionHandler(120));
        $request->setLaravelSession($session);
        $draft = [
            'additional_files' => [[
                'additional_name' => 'devices.csv',
                'additional_path' => 'draft/devices.csv',
                'additional_is_network_list' => true,
            ]],
        ];
        $expected = $draft;
        $expected['additional_files'][0]['additional_is_network_list'] = false;

        $this->assertSame($expected, $method->invoke($controller, $request, $draft, [], allowNetworkList: false));

        foreach (['รายการอุปกรณ์', 'รายการเครื่องแม่ข่าย'] as $listLabel) {
            try {
                $method->invoke($controller, $request, $draft, ['network_list_file' => 'existing:0'],
                    networkListDescription: 'ไฟล์'.$listLabel, allowNetworkList: false);
                $this->fail('Expected a marked network list to be rejected in single mode.');
            } catch (ValidationException $exception) {
                $this->assertSame(
                    'หากต้องการใช้ไฟล์นี้เป็น'.$listLabel.' กรุณาเปลี่ยนรูปแบบคำร้องเป็น ‘มากกว่า 1 รายการ’',
                    $exception->errors()['network_list_file'][0],
                );
            }
            $this->assertSame($expected, $session->get('portal.network_draft'));
        }
    }

    public function test_device_ip_files_remain_in_the_draft_when_the_device_list_is_not_selected(): void
    {
        Storage::fake('local');
        $controller = (new ReflectionClass(PortalController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(PortalController::class, 'mergeNetworkAdditionalFiles');
        $request = Request::create('/', 'POST', [], [], [
            'additional_documents' => [
                UploadedFile::fake()->create('device-list.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
                UploadedFile::fake()->create('supporting-document.pdf', 10, 'application/pdf'),
            ],
        ]);
        $session = new Store('device-ip-test', new ArraySessionHandler(120));
        $request->setLaravelSession($session);

        try {
            $method->invoke(
                $controller,
                $request,
                [],
                [],
                true,
                'ไฟล์รายการอุปกรณ์',
                'กรุณาดาวน์โหลด Template และแนบไฟล์รายการอุปกรณ์',
                'กรุณาเลือกไฟล์รายการอุปกรณ์',
            );
            $this->fail('Expected an unselected device list to fail validation.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'กรุณาเลือกไฟล์รายการอุปกรณ์',
                $exception->errors()['network_list_file'][0],
            );
        }

        $files = $session->get('portal.network_draft.additional_files', []);
        $this->assertSame(['device-list.xlsx', 'supporting-document.pdf'], array_column($files, 'additional_name'));
        foreach ($files as $file) {
            Storage::disk('local')->assertExists($file['additional_path']);
        }
    }
}
