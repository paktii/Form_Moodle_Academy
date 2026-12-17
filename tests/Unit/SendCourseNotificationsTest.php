<?php

namespace Tests\Unit;

use App\Console\Commands\SendCourseNotifications;
use App\Models\CourseRequest;
use App\Models\NotificationOutbox;
use App\Models\ServicePortal\CcCn02RequestDetail;
use App\Models\ServicePortal\CcCn03RequestDetail;
use App\Models\ServicePortal\CcCn04RequestDetail;
use App\Models\ServicePortal\CcCn05RequestDetail;
use App\Models\ServicePortal\CcCn06RequestDetail;
use App\Models\ServicePortal\RequestContact;
use App\Services\DepartmentDirectory;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use ReflectionMethod;
use Tests\TestCase;

class SendCourseNotificationsTest extends TestCase
{
    public function test_officer_email_links_explicitly_select_the_officer_role(): void
    {
        $this->mock(DepartmentDirectory::class, function (MockInterface $mock): void {
            $mock->shouldReceive('name')->times(4)->with(10)->andReturn('Test department');
        });
        $request = new CourseRequest([
            'request_id' => 18,
            'form_type_code' => 'CC-CN-06',
            'target_dept_id' => 10,
        ]);
        $request->setRelation('ccCn06Detail', new CcCn06RequestDetail(['item_mode' => 'BATCH', 'item_count' => 2]));
        $request->setRelation('networkContact', null);
        $method = new ReflectionMethod(SendCourseNotifications::class, 'workflowTemplateMessage');

        foreach (['OFFICER_REVIEW_REQUIRED', 'STUDENT_ROSTER_SUBMITTED', 'STUDENT_ROSTER_UPDATED', 'STUDENT_ROSTER_REOPEN_REQUESTED'] as $type) {
            [, $body, $html] = $method->invoke(new SendCourseNotifications, $type, $request, new NotificationOutbox);
            $url = route('officer.show', ['id' => 18, '_portal_role' => 'officer']);
            $this->assertStringContainsString($url, $body);
            $this->assertStringContainsString('href="'.e($url).'"', $html);
        }
    }

    public function test_requester_email_links_explicitly_select_the_user_role(): void
    {
        $this->mock(DepartmentDirectory::class, function (MockInterface $mock): void {
            $mock->shouldReceive('name')->times(3)->with(10)->andReturn('Test department');
        });
        $request = new CourseRequest([
            'request_id' => 18,
            'form_type_code' => 'CC-CN-06',
            'target_dept_id' => 10,
        ]);
        $request->setRelation('ccCn06Detail', new CcCn06RequestDetail(['item_mode' => 'BATCH', 'item_count' => 2]));
        $request->setRelation('networkContact', null);
        $method = new ReflectionMethod(SendCourseNotifications::class, 'workflowTemplateMessage');

        foreach (['REQUEST_COMPLETED_REQUESTER', 'STUDENT_ROSTER_ACKNOWLEDGED', 'STUDENT_ROSTER_REOPENED'] as $type) {
            [, $body, $html] = $method->invoke(new SendCourseNotifications, $type, $request, new NotificationOutbox);
            $url = route('requests.show', ['id' => 18, '_portal_role' => 'user']);
            $this->assertStringContainsString($url, $body);
            $this->assertStringContainsString('href="'.e($url).'"', $html);
        }
    }

    public function test_retry_delay_increases_exponentially_and_stops_at_the_configured_maximum(): void
    {
        config()->set('course-workflow.notifications.retry_delay_seconds', 30);
        config()->set('course-workflow.notifications.max_retry_delay_seconds', 100);

        $method = new ReflectionMethod(SendCourseNotifications::class, 'retryDelaySeconds');
        $command = new SendCourseNotifications;

        $this->assertSame(30, $method->invoke($command, 1));
        $this->assertSame(60, $method->invoke($command, 2));
        $this->assertSame(100, $method->invoke($command, 3));
        $this->assertSame(100, $method->invoke($command, 5));
    }

    public function test_retry_delay_never_uses_a_maximum_below_the_base_delay(): void
    {
        config()->set('course-workflow.notifications.retry_delay_seconds', 45);
        config()->set('course-workflow.notifications.max_retry_delay_seconds', 10);

        $method = new ReflectionMethod(SendCourseNotifications::class, 'retryDelaySeconds');

        $this->assertSame(45, $method->invoke(new SendCourseNotifications, 1));
    }

    public function test_local_and_uat_email_is_redirected_to_the_configured_test_recipient(): void
    {
        config()->set('course-workflow.notifications.test_recipient_email', 'pakteema@g.swu.ac.th');
        config()->set('course-workflow.notifications.test_recipients', [
            713796 => 'pakteema@g.swu.ac.th',
            701341 => 'suwimon@g.swu.ac.th',
        ]);
        $notification = new NotificationOutbox;
        $notification->notification_type = 'DEAN_REVIEW_REQUIRED';
        $notification->recipient_email = 'real-recipient@g.swu.ac.th';
        $request = new CourseRequest(['requester_pers_id' => 713796]);
        $method = new ReflectionMethod(SendCourseNotifications::class, 'recipientEmailFor');

        foreach (['local', 'uat'] as $environment) {
            $this->app->detectEnvironment(fn () => $environment);

            $this->assertSame(
                'pakteema@g.swu.ac.th',
                $method->invoke(new SendCourseNotifications, $notification, $request),
            );
        }
    }

    public function test_local_and_uat_email_follows_the_requesting_tester(): void
    {
        config()->set('course-workflow.notifications.test_recipient_email', 'pakteema@g.swu.ac.th');
        config()->set('course-workflow.notifications.test_recipients', [
            713796 => 'pakteema@g.swu.ac.th',
            701341 => 'suwimon@g.swu.ac.th',
        ]);
        $notification = new NotificationOutbox;
        $notification->notification_type = 'DEAN_REVIEW_REQUIRED';
        $notification->recipient_email = 'real-recipient@g.swu.ac.th';
        $request = new CourseRequest(['requester_pers_id' => 701341]);
        $method = new ReflectionMethod(SendCourseNotifications::class, 'recipientEmailFor');

        foreach (['local', 'uat'] as $environment) {
            $this->app->detectEnvironment(fn () => $environment);

            $this->assertSame(
                'suwimon@g.swu.ac.th',
                $method->invoke(new SendCourseNotifications, $notification, $request),
            );
        }
    }

    public function test_local_and_uat_requester_email_is_redirected_to_the_configured_test_recipient(): void
    {
        config()->set('course-workflow.notifications.test_recipient_email', 'pakteema@g.swu.ac.th');
        config()->set('course-workflow.notifications.test_recipients', [
            713796 => 'pakteema@g.swu.ac.th',
            701341 => 'suwimon@g.swu.ac.th',
        ]);
        $method = new ReflectionMethod(SendCourseNotifications::class, 'recipientEmailFor');
        $request = new CourseRequest(['requester_pers_id' => 713796]);
        $requesterNotificationTypes = [
            'DEAN_REJECTED',
            'REQUEST_REJECTED',
            'COURSE_ID_RECORDED',
            'STUDENT_ROSTER_ACKNOWLEDGED',
            'STUDENT_ROSTER_REOPENED',
        ];

        foreach (['local', 'uat'] as $environment) {
            $this->app->detectEnvironment(fn () => $environment);

            foreach ($requesterNotificationTypes as $notificationType) {
                $notification = new NotificationOutbox;
                $notification->notification_type = $notificationType;
                $notification->recipient_email = 'requester@g.swu.ac.th';

                $this->assertSame(
                    'pakteema@g.swu.ac.th',
                    $method->invoke(new SendCourseNotifications, $notification, $request),
                    "Failed asserting test recipient for {$notificationType} in {$environment}.",
                );
            }
        }
    }

    public function test_local_and_uat_form_head_email_uses_an_admin_assigned_test_recipient(): void
    {
        config()->set('course-workflow.notifications.test_recipient_email', 'pakteema@g.swu.ac.th');
        config()->set('course-workflow.notifications.test_recipients', [
            713796 => 'pakteema@g.swu.ac.th',
            701341 => 'suwimon@g.swu.ac.th',
        ]);
        $request = new CourseRequest(['requester_pers_id' => 713796]);
        $method = new ReflectionMethod(SendCourseNotifications::class, 'recipientEmailFor');

        foreach (['local', 'uat'] as $environment) {
            $this->app->detectEnvironment(fn () => $environment);

            foreach (['REQUEST_COMPLETED_FORM_HEAD', 'REQUEST_REJECTED_FORM_HEAD'] as $notificationType) {
                $notification = new NotificationOutbox;
                $notification->notification_type_code = $notificationType;
                $notification->recipient_pers_id = 701341;
                $notification->recipient_email = 'directory-email@g.swu.ac.th';

                $this->assertSame(
                    'suwimon@g.swu.ac.th',
                    $method->invoke(new SendCourseNotifications, $notification, $request),
                    "Failed asserting assigned head recipient for {$notificationType} in {$environment}.",
                );
            }
        }
    }

    public function test_local_and_uat_real_form_head_email_is_redirected_to_the_requesting_tester(): void
    {
        config()->set('course-workflow.notifications.test_recipient_email', 'pakteema@g.swu.ac.th');
        config()->set('course-workflow.notifications.test_recipients', [
            713796 => 'pakteema@g.swu.ac.th',
            701341 => 'suwimon@g.swu.ac.th',
        ]);
        $notification = new NotificationOutbox;
        $notification->notification_type_code = 'REQUEST_COMPLETED_FORM_HEAD';
        $notification->recipient_pers_id = 999999;
        $notification->recipient_email = 'real-head@g.swu.ac.th';
        $request = new CourseRequest(['requester_pers_id' => 713796]);
        $method = new ReflectionMethod(SendCourseNotifications::class, 'recipientEmailFor');

        foreach (['local', 'uat'] as $environment) {
            $this->app->detectEnvironment(fn () => $environment);

            $this->assertSame(
                'pakteema@g.swu.ac.th',
                $method->invoke(new SendCourseNotifications, $notification, $request),
            );
        }
    }

    public function test_production_email_uses_the_actual_recipient(): void
    {
        config()->set('course-workflow.notifications.test_recipient_email', 'pakteema@g.swu.ac.th');
        $this->app->detectEnvironment(fn () => 'production');
        $notification = new NotificationOutbox;
        $notification->notification_type = 'DEAN_REVIEW_REQUIRED';
        $notification->recipient_email = 'real-recipient@g.swu.ac.th';
        $request = new CourseRequest(['requester_pers_id' => 701341]);
        $method = new ReflectionMethod(SendCourseNotifications::class, 'recipientEmailFor');

        $this->assertSame(
            'real-recipient@g.swu.ac.th',
            $method->invoke(new SendCourseNotifications, $notification, $request),
        );
    }

    public function test_notification_sender_rejects_a_recipient_outside_google_workspace(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $notification = new NotificationOutbox;
        $notification->notification_type = 'DEAN_REVIEW_REQUIRED';
        $notification->recipient_email = 'real-recipient@example.com';
        $request = new CourseRequest(['requester_pers_id' => 701341]);
        $method = new ReflectionMethod(SendCourseNotifications::class, 'recipientEmailFor');

        $this->expectException(\RuntimeException::class);
        $method->invoke(new SendCourseNotifications, $notification, $request);
    }

    public function test_dean_email_uses_one_signed_detail_link_without_a_preselected_decision(): void
    {
        $url = URL::temporarySignedRoute(
            'dean.review.confirm',
            now()->addMonth(),
            ['id' => 123, 'notification' => 456],
        );

        $this->assertStringContainsString('/dean/reviews/123?', $url);
        $this->assertStringContainsString('notification=456', $url);
        $this->assertStringNotContainsString('/approve', $url);
        $this->assertStringNotContainsString('/reject', $url);
    }

    public function test_acting_dean_email_addresses_the_recipient_as_acting_for_the_official_position(): void
    {
        $request = new CourseRequest([
            'dean_position_name' => 'คณบดีคณะแพทยศาสตร์',
            'dean_is_acting' => true,
        ]);
        $method = new ReflectionMethod(SendCourseNotifications::class, 'deanGreeting');

        $this->assertSame(
            'ผู้รักษาการแทน คณบดีคณะแพทยศาสตร์',
            $method->invoke(new SendCourseNotifications, $request),
        );
    }

    public function test_cc_cn_02_dean_email_uses_the_values_entered_in_the_form(): void
    {
        $this->mock(DepartmentDirectory::class, function (MockInterface $mock): void {
            $mock->shouldReceive('name')->twice()->with(10)->andReturn('สำนักคอมพิวเตอร์');
            $mock->shouldReceive('subdepartmentName')->twice()->with(20)->andReturn('ส่วนเทคโนโลยีสารสนเทศ');
        });

        $request = new CourseRequest([
            'request_id' => 123,
            'request_no' => 'SWU-2026-TEST001',
            'form_type_code' => 'CC-CN-02',
            'target_dept_id' => 10,
            'target_subdept_id' => 20,
        ]);
        $request->setRelation('ccCn02Detail', new CcCn02RequestDetail([
            'purpose' => 'ใช้สำหรับอบรมบุคลากร',
            'account_count' => 25,
            'service_starts_on' => '2026-11-20',
            'service_ends_on' => '2027-01-31',
        ]));
        $request->setRelation('networkContact', new RequestContact([
            'full_name' => 'ภัคธีมา รัตนคช',
            'position_name' => 'นักวิชาการคอมพิวเตอร์',
            'email' => 'pakteema@g.swu.ac.th',
            'phone' => '0864710612',
        ]));

        $method = new ReflectionMethod(SendCourseNotifications::class, 'workflowEmailContext');
        $context = $method->invoke(new SendCourseNotifications, $request);

        $this->assertSame('ขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)', $context['service_name']);
        $this->assertSame('ขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)', $context['rows']['แบบฟอร์ม']);
        $this->assertSame('ใช้สำหรับอบรมบุคลากร', $context['rows']['วัตถุประสงค์การขอใช้งาน']);
        $this->assertSame('25 ราย', $context['rows']['จำนวนบัญชีผู้ใช้งาน']);
        $this->assertSame('20 พฤศจิกายน 2569', $context['rows']['วันที่เริ่มใช้งาน']);
        $this->assertSame('31 มกราคม 2570', $context['rows']['วันที่สิ้นสุด']);
        $this->assertSame(
            'ภัคธีมา รัตนคช (pakteema@g.swu.ac.th, 0864710612)',
            $context['rows']['ผู้ประสานงาน'],
        );
        $this->assertArrayNotHasKey('ตำแหน่ง', $context['rows']);
        $this->assertArrayNotHasKey('E-mail (มหาวิทยาลัย)', $context['rows']);
        $this->assertArrayNotHasKey('โทรศัพท์ติดต่อ / ภายใน', $context['rows']);

        $notification = new NotificationOutbox;
        $notification->setAttribute('notification_id', 456);
        $messageMethod = new ReflectionMethod(SendCourseNotifications::class, 'workflowTemplateMessage');
        [$subject, $body, $html] = $messageMethod->invoke(
            new SendCourseNotifications,
            'DEAN_REVIEW_REQUIRED',
            $request,
            $notification,
        );

        $this->assertSame(
            '[รออนุมัติ] คำร้อง CC-CN-02 ขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID) ของ สำนักคอมพิวเตอร์',
            $subject,
        );
        $this->assertStringContainsString('แบบฟอร์ม: ขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)', $body);
        $this->assertStringContainsString('วัตถุประสงค์การขอใช้งาน: ใช้สำหรับอบรมบุคลากร', $body);
        $this->assertStringContainsString('จำนวนบัญชีผู้ใช้งาน: 25 ราย', $body);
        $this->assertStringContainsString('ภัคธีมา รัตนคช', $html);
        $this->assertStringNotContainsString('Moodle Academy', $subject.$body.$html);
    }

    public function test_cc_cn_03_dean_email_identifies_the_group_mail_admin_and_form(): void
    {
        $this->mock(DepartmentDirectory::class, function (MockInterface $mock): void {
            $mock->shouldReceive('name')->twice()->with(10)->andReturn('สำนักคอมพิวเตอร์');
            $mock->shouldReceive('subdepartmentName')->twice()->with(20)->andReturn('ส่วนเทคโนโลยีสารสนเทศ');
        });

        $request = new CourseRequest([
            'request_id' => 124,
            'request_no' => 'SWU-2026-TEST002',
            'form_type_code' => 'CC-CN-03',
            'target_dept_id' => 10,
            'target_subdept_id' => 20,
            'request_title' => 'computer-center@g.swu.ac.th',
        ]);
        $request->setRelation('ccCn03Detail', new CcCn03RequestDetail([
            'purpose' => 'ใช้สื่อสารภายในส่วนงาน',
            'group_mail_local_part' => 'computer-center',
            'service_starts_on' => '2026-11-20',
        ]));
        $request->setRelation('networkCoordinatorContact', new RequestContact([
            'full_name' => 'ผู้ประสานงาน ทดสอบ',
            'email' => 'coordinator@g.swu.ac.th',
            'phone' => '02-649-5001',
        ]));
        $request->setRelation('groupMailAdminContact', new RequestContact([
            'full_name' => 'ผู้ดูแล ทดสอบ',
            'email' => 'admin@g.swu.ac.th',
            'phone' => '02-649-5000',
        ]));
        $request->setRelation('networkContact', $request->networkCoordinatorContact);

        $method = new ReflectionMethod(SendCourseNotifications::class, 'workflowEmailContext');
        $context = $method->invoke(new SendCourseNotifications, $request);

        $this->assertSame('ขอใช้งาน Group mail', $context['service_name']);
        $this->assertSame('CC-CN-03 บริการขอใช้งาน Group mail', $context['rows']['แบบฟอร์ม']);
        $this->assertSame(
            'ขอใช้งาน Group mail-computer-center@g.swu.ac.th',
            $context['rows']['ชื่อคำร้อง'],
        );
        $this->assertSame('computer-center@g.swu.ac.th', $context['rows']['Group mail']);
        $this->assertSame(
            'ผู้ประสานงาน ทดสอบ (coordinator@g.swu.ac.th, 02-649-5001)',
            $context['rows']['ผู้ประสานงาน'],
        );
        $this->assertSame(
            'ผู้ดูแล ทดสอบ (admin@g.swu.ac.th, 02-649-5000)',
            $context['rows']['ผู้ดูแล (Admin) Group mail'],
        );

        $notification = new NotificationOutbox;
        $notification->setAttribute('notification_id', 457);
        $messageMethod = new ReflectionMethod(SendCourseNotifications::class, 'workflowTemplateMessage');
        [$subject, $body, $html] = $messageMethod->invoke(
            new SendCourseNotifications,
            'DEAN_REVIEW_REQUIRED',
            $request,
            $notification,
        );

        $this->assertStringContainsString('CC-CN-03 ขอใช้งาน Group mail', $subject);
        $this->assertStringContainsString(
            'ชื่อคำร้อง: ขอใช้งาน Group mail-computer-center@g.swu.ac.th',
            $body,
        );
        $this->assertStringContainsString('ผู้ดูแล (Admin) Group mail: ผู้ดูแล ทดสอบ', $body);
        $this->assertStringContainsString('Group mail: computer-center@g.swu.ac.th', $body);
        $this->assertStringContainsString(
            '<span style="color:#111827;text-decoration:none;">ขอใช้งาน Group mail-</span><a href="mailto:computer-center@g.swu.ac.th" style="color:#1155cc;text-decoration:underline;">computer-center@g.swu.ac.th</a>',
            $html,
        );
        $this->assertStringContainsString('>computer-center@g.swu.ac.th</td>', $html);
    }

    public function test_cc_cn_04_emails_label_the_change_type_selected_in_the_form(): void
    {
        $this->mock(DepartmentDirectory::class, function (MockInterface $mock): void {
            $mock->shouldReceive('name')->times(7)->with(10)->andReturn('คณะพลศึกษา');
            $mock->shouldReceive('subdepartmentName')->times(7)->with(20)->andReturn('ภาควิชาสันทนาการ');
        });

        $contextMethod = new ReflectionMethod(SendCourseNotifications::class, 'workflowEmailContext');
        $messageMethod = new ReflectionMethod(SendCourseNotifications::class, 'workflowTemplateMessage');
        foreach ([
            'RENAME' => ['เปลี่ยนชื่อ Group mail', 'Group mail ปัจจุบัน', 'old-name@g.swu.ac.th', 'Group mail ใหม่', 'new-name@g.swu.ac.th'],
            'CHANGE_ADMIN' => ['เปลี่ยนผู้ดูแล Group mail', 'ชื่อ-นามสกุล ผู้ดูแล Group mail ใหม่', 'ผู้ดูแล Group mail คนใหม่', null, null],
            'CANCEL' => ['ยกเลิก Group mail', 'Group mail ที่ต้องการยกเลิก', 'old-name@g.swu.ac.th', null, null],
        ] as $changeType => [$expectedLabel, $detailLabel, $detailValue, $secondDetailLabel, $secondDetailValue]) {
            $request = new CourseRequest([
                'request_id' => 125,
                'request_no' => 'SWU-2026-TEST004',
                'form_type_code' => 'CC-CN-04',
                'target_dept_id' => 10,
                'target_subdept_id' => 20,
                'request_title' => 'ข้อความชื่อคำร้องที่ไม่ควรถูกใช้',
            ]);
            $request->setRelation('ccCn04Detail', new CcCn04RequestDetail([
                'change_type' => $changeType,
                'current_group_mail' => $changeType === 'CHANGE_ADMIN' ? null : 'old-name',
                'new_group_mail' => $changeType === 'RENAME' ? 'new-name' : null,
                'cancel_group_mail' => $changeType === 'CANCEL' ? 'old-name' : null,
            ]));
            $request->setRelation('networkContact', new RequestContact([
                'full_name' => 'ผู้ประสานงาน ทดสอบ',
                'email' => 'coordinator@g.swu.ac.th',
                'phone' => '02-649-5000',
            ]));
            if ($changeType === 'CHANGE_ADMIN') {
                $request->setRelation('groupMailAdminContact', new RequestContact([
                    'full_name' => 'ผู้ดูแล Group mail คนใหม่',
                ]));
            }

            $context = $contextMethod->invoke(new SendCourseNotifications, $request);
            $this->assertSame($expectedLabel, $context['rows']['ประเภทการเปลี่ยนแปลง']);
            $this->assertSame($detailValue, $context['rows'][$detailLabel]);
            if ($secondDetailLabel !== null) {
                $this->assertSame($secondDetailValue, $context['rows'][$secondDetailLabel]);
            }
            $rowLabels = array_keys($context['rows']);
            $this->assertLessThan(array_search($detailLabel, $rowLabels, true), array_search('ประเภทการเปลี่ยนแปลง', $rowLabels, true));
            $this->assertLessThan(array_search('ผู้ประสานงาน', $rowLabels, true), array_search($detailLabel, $rowLabels, true));
            $this->assertArrayNotHasKey('ชื่อคำร้อง', $context['rows']);

            $notification = new NotificationOutbox;
            $notification->setAttribute('notification_id', 458);
            [, $body, $html] = $messageMethod->invoke(
                new SendCourseNotifications,
                'DEAN_REVIEW_REQUIRED',
                $request,
                $notification,
            );

            $this->assertStringContainsString('ประเภทการเปลี่ยนแปลง: '.$expectedLabel, $body);
            $this->assertStringContainsString($detailLabel.': '.$detailValue, $body);
            if ($secondDetailLabel !== null) {
                $this->assertStringContainsString($secondDetailLabel.': '.$secondDetailValue, $body);
            }
            $this->assertStringNotContainsString('ชื่อคำร้อง:', $body);
            $this->assertMatchesRegularExpression(
                '/>ประเภทการเปลี่ยนแปลง<\/td>\s*<td[^>]*>'.preg_quote($expectedLabel, '/').'<\/td>/',
                $html,
            );
            if ($changeType === 'CHANGE_ADMIN') {
                $this->assertStringContainsString('ชื่อ-นามสกุล<br>ผู้ดูแล Group mail ใหม่', $html);
            }
        }

        $multiRequest = new CourseRequest([
            'request_id' => 126,
            'request_no' => 'SWU-2026-TEST005',
            'form_type_code' => 'CC-CN-04',
            'target_dept_id' => 10,
            'target_subdept_id' => 20,
        ]);
        $multiRequest->setRelation('ccCn04Detail', new CcCn04RequestDetail([
            'change_type' => 'RENAME,CHANGE_ADMIN,CANCEL',
            'current_group_mail' => 'old-name',
            'new_group_mail' => 'new-name',
            'cancel_group_mail' => 'cancel-name',
        ]));
        $multiRequest->setRelation('networkContact', new RequestContact(['full_name' => 'ผู้ประสานงาน ทดสอบ']));
        $multiRequest->setRelation('groupMailAdminContact', new RequestContact(['full_name' => 'ผู้ดูแล Group mail คนใหม่']));

        $multiContext = $contextMethod->invoke(new SendCourseNotifications, $multiRequest);
        $this->assertSame('เปลี่ยนชื่อ Group mail / เปลี่ยนผู้ดูแล Group mail / ยกเลิก Group mail', $multiContext['rows']['ประเภทการเปลี่ยนแปลง']);
        $this->assertSame('old-name@g.swu.ac.th', $multiContext['rows']['Group mail ปัจจุบัน']);
        $this->assertSame('new-name@g.swu.ac.th', $multiContext['rows']['Group mail ใหม่']);
        $this->assertSame('ผู้ดูแล Group mail คนใหม่', $multiContext['rows']['ชื่อ-นามสกุล ผู้ดูแล Group mail ใหม่']);
        $this->assertSame('cancel-name@g.swu.ac.th', $multiContext['rows']['Group mail ที่ต้องการยกเลิก']);
    }

    public function test_cc_cn_05_emails_display_item_count_as_single_or_multiple(): void
    {
        $this->mock(DepartmentDirectory::class, function (MockInterface $mock): void {
            $mock->shouldReceive('name')->times(4)->with(10)->andReturn('คณะสังคมศาสตร์');
        });

        $method = new ReflectionMethod(SendCourseNotifications::class, 'workflowEmailContext');
        foreach ([
            'SINGLE' => ['1 รายการ', 'กรอกฟอร์ม'],
            'BATCH' => ['หลายรายการ', 'แนบไฟล์'],
        ] as $itemMode => [$expectedCount, $expectedItemMode]) {
            $request = new CourseRequest([
                'request_id' => $itemMode === 'SINGLE' ? 125 : 126,
                'request_no' => 'SWU-2026-'.$itemMode,
                'form_type_code' => 'CC-CN-05',
                'target_dept_id' => 10,
                'request_title' => $itemMode === 'SINGLE'
                    ? 'ขอ IP Address สำหรับอุปกรณ์ไอที 1 รายการ'
                    : 'ขอ IP Address สำหรับอุปกรณ์ไอทีหลายรายการ',
            ]);
            $request->setRelation('ccCn05Detail', new CcCn05RequestDetail([
                'item_mode' => $itemMode,
                'item_count' => $itemMode === 'SINGLE' ? 1 : 2,
            ]));
            $request->setRelation('networkContact', new RequestContact([
                'full_name' => 'ผู้ประสานงาน ทดสอบ',
                'email' => 'coordinator@g.swu.ac.th',
                'phone' => '02-649-5000',
            ]));

            $context = $method->invoke(new SendCourseNotifications, $request);

            $this->assertSame($expectedCount, $context['rows']['จำนวนรายการ']);
            $this->assertSame($expectedItemMode, $context['rows']['รูปแบบรายการ']);
        }
    }

    public function test_cc_cn_06_emails_display_item_count_as_single_or_multiple(): void
    {
        $this->mock(DepartmentDirectory::class, function (MockInterface $mock): void {
            $mock->shouldReceive('name')->twice()->with(10)->andReturn('สำนักคอมพิวเตอร์');
        });

        $method = new ReflectionMethod(SendCourseNotifications::class, 'workflowEmailContext');
        foreach ([
            'SINGLE' => ['1 รายการ', 'กรอกฟอร์ม'],
            'BATCH' => ['หลายรายการ', 'แนบไฟล์'],
        ] as $itemMode => [$expectedCount, $expectedItemMode]) {
            $request = new CourseRequest([
                'request_id' => $itemMode === 'SINGLE' ? 127 : 128,
                'request_no' => 'SWU-2026-SERVER-'.$itemMode,
                'form_type_code' => 'CC-CN-06',
                'target_dept_id' => 10,
                'request_title' => 'ขอ IP Address สำหรับเครื่องคอมพิวเตอร์แม่ข่าย',
            ]);
            $request->setRelation('ccCn06Detail', new CcCn06RequestDetail([
                'item_mode' => $itemMode,
                'item_count' => $itemMode === 'SINGLE' ? 1 : 3,
            ]));
            $request->setRelation('networkContact', new RequestContact([
                'full_name' => 'ผู้ประสานงาน ทดสอบ',
                'email' => 'coordinator@g.swu.ac.th',
                'phone' => '02-649-5000',
            ]));

            $context = $method->invoke(new SendCourseNotifications, $request);

            $this->assertSame($expectedCount, $context['rows']['จำนวนรายการ']);
            $this->assertSame($expectedItemMode, $context['rows']['รูปแบบรายการ']);
        }
    }

    public function test_cc_cn_06_workflow_emails_share_consistent_batch_labels(): void
    {
        $notifications = [
            [456, 'DEAN_REVIEW_REQUIRED', '[รออนุมัติ]'],
            [457, 'DEAN_REVIEW_REQUIRED', '[รออนุมัติ]'],
            [458, 'OFFICER_REVIEW_REQUIRED', '[งานใหม่]'],
            [459, 'REQUEST_COMPLETED_FORM_HEAD', '[แจ้งเพื่อทราบ]'],
            [460, 'REQUEST_COMPLETED_REQUESTER', '[ดำเนินการเรียบร้อย]'],
            [461, 'REQUEST_RESULT_UPDATED', '[ดำเนินการเรียบร้อย]'],
        ];
        $this->mock(DepartmentDirectory::class, function (MockInterface $mock) use ($notifications): void {
            $mock->shouldReceive('name')->times(count($notifications))->with(10)->andReturn('สำนักคอมพิวเตอร์');
        });

        $request = new CourseRequest([
            'request_id' => 128,
            'request_no' => 'SWU-2026-SERVER-BATCH',
            'form_type_code' => 'CC-CN-06',
            'target_dept_id' => 10,
            'request_title' => 'ขอ IP Address สำหรับเครื่องแม่ข่าย จำนวน 2 รายการ',
        ]);
        $request->setRelation('ccCn06Detail', new CcCn06RequestDetail(['item_mode' => 'BATCH', 'item_count' => 2]));
        $request->setRelation('networkContact', null);
        $method = new ReflectionMethod(SendCourseNotifications::class, 'messageFor');

        foreach ($notifications as [$notificationId, $type, $subjectPrefix]) {
            $notification = new NotificationOutbox;
            $notification->setAttribute('notification_id', $notificationId);
            [$subject, $body, $html] = $method->invoke(new SendCourseNotifications, $type, $request, $notification);

            $this->assertStringStartsWith($subjectPrefix, $subject);
            $this->assertStringContainsString('ชื่อคำร้อง: ขอ IP Address สำหรับเครื่องแม่ข่ายหลายรายการ', $body);
            $this->assertStringContainsString("จำนวนรายการ: หลายรายการ\nรูปแบบรายการ: แนบไฟล์", $body);
            $this->assertStringContainsString('ขอ IP Address สำหรับเครื่องแม่ข่ายหลายรายการ', $html);
            $this->assertMatchesRegularExpression('/>จำนวนรายการ<\/td>\s*<td[^>]*>หลายรายการ<\/td>/', $html);
            $this->assertMatchesRegularExpression('/>รูปแบบรายการ<\/td>\s*<td[^>]*>แนบไฟล์<\/td>/', $html);
            $this->assertStringNotContainsString('2 รายการ', $html);
            $this->assertStringNotContainsString('แนบไฟล์หลายรายการ', $html);
            if ($type === 'DEAN_REVIEW_REQUIRED') {
                $this->assertStringContainsString('notification='.$notificationId, $html);
            }
            if ($type === 'REQUEST_RESULT_UPDATED') {
                $this->assertStringContainsString('ดำเนินการตามคำร้องเรียบร้อยแล้ว', $html);
                $this->assertStringNotContainsString('>ดูคำร้อง</a>', $html);
            }
        }
    }

    public function test_requester_batch_email_rows_override_the_stored_numeric_item_count(): void
    {
        $request = new CourseRequest(['form_type_code' => 'CC-CN-05']);
        $request->setRelation('ccCn05Detail', new CcCn05RequestDetail([
            'item_mode' => 'BATCH',
            'item_count' => 2,
        ]));

        $method = new ReflectionMethod(SendCourseNotifications::class, 'normalizeRequesterNetworkItemRows');
        $rows = $method->invoke(new SendCourseNotifications, $request, [
            'จำนวนรายการ' => '2 รายการ',
            'รูปแบบรายการ' => 'แนบไฟล์หลายรายการ',
        ]);

        $this->assertSame('หลายรายการ', $rows['จำนวนรายการ']);
        $this->assertSame('แนบไฟล์', $rows['รูปแบบรายการ']);
    }
}
