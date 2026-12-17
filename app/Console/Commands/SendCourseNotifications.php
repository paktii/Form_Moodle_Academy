<?php

namespace App\Console\Commands;

use App\Models\CourseRequest;
use App\Models\NotificationOutbox;
use App\Services\DepartmentDirectory;
use App\Services\PersonnelDirectory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;

class SendCourseNotifications extends Command
{
    protected $signature = 'course-notifications:send {--limit=50 : Maximum messages to process} {--attempts=5 : Maximum delivery attempts}';

    protected $description = 'Send pending SWU Moodle Academy workflow email notifications';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $maxAttempts = max(1, (int) $this->option('attempts'));
        $staleAfterMinutes = max(1, (int) config('course-workflow.notifications.stale_after_minutes', 5));
        $processed = 0;
        $failed = 0;

        while ($processed < $limit) {
            $notification = $this->claimNext($maxAttempts, $staleAfterMinutes);

            if ($notification === null) {
                break;
            }

            try {
                $request = CourseRequest::query()->with('instructors', 'websiteDetail.platform', 'websiteContact', 'websiteContactChangeDetail', 'websiteStorageDetail', 'emeetingDetail', 'currentWebsiteContact', 'newWebsiteContact', 'currentEmeetingContact', 'emeetingContact', 'coordinatorContact')->findOrFail($notification->request_id);
                if (str_starts_with((string) $request->form_type_code, 'CC-CN-')) {
                    $request->load('networkContact', 'networkCoordinatorContact', 'groupMailAdminContact', 'ccCn02Detail', 'ccCn03Detail', 'ccCn04Detail', 'ccCn05Detail', 'ccCn06Detail');
                }
                [$subject, $body, $html] = $this->messageFor($notification->notification_type, $request, $notification);
                $recipientEmail = $this->recipientEmailFor($notification, $request);
                $senderUrl = rtrim((string) config('app.url'), '/');
                $senderApp = (string) (parse_url($senderUrl, PHP_URL_HOST) ?: 'unknown');

                $configureMessage = function ($message) use ($recipientEmail, $subject, $notification, $senderApp, $senderUrl): void {
                    $message->to($recipientEmail)->subject($subject);
                    $message->getSymfonyMessage()->getHeaders()->addTextHeader(
                        'X-Entity-Ref-ID',
                        'course-notification-'.$notification->getKey(),
                    );
                    $message->getSymfonyMessage()->getHeaders()->addTextHeader('X-Sender-App', $senderApp);
                    $message->getSymfonyMessage()->getHeaders()->addTextHeader('X-Sender-URL', $senderUrl);

                    $replyToAddress = (string) config('mail.from.address');
                    $replyToName = (string) config('mail.from.name');

                    if (filter_var($replyToAddress, FILTER_VALIDATE_EMAIL)) {
                        $message->replyTo($replyToAddress, $replyToName !== '' ? $replyToName : null);
                    }
                };

                if ($html !== null) {
                    Mail::html($html, $configureMessage);
                } else {
                    Mail::raw($body, $configureMessage);
                }

                $notification->update([
                    'delivery_status' => 'SENT',
                    'sent_at' => now(),
                    'processing_started_at' => null,
                    'next_attempt_at' => null,
                    'last_error' => null,
                ]);
            } catch (Throwable $exception) {
                $failed++;
                $notification->update([
                    'delivery_status' => 'FAILED',
                    'processing_started_at' => null,
                    'next_attempt_at' => now()->addSeconds($this->retryDelaySeconds($notification->attempt_count)),
                    'last_error' => Str::limit($exception->getMessage(), 4000, ''),
                ]);
                report($exception);
            }

            $processed++;
        }

        $this->info("Processed $processed notification(s); $failed failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function claimNext(int $maxAttempts, int $staleAfterMinutes): ?NotificationOutbox
    {
        return DB::connection('course133')->transaction(function () use ($maxAttempts, $staleAfterMinutes) {
            $now = now();
            $staleBefore = $now->copy()->subMinutes($staleAfterMinutes);
            $notification = NotificationOutbox::query()
                ->where('attempt_count', '<', $maxAttempts)
                ->where(function ($query) use ($now, $staleBefore): void {
                    $query->where('delivery_status', 'PENDING')
                        ->orWhere(function ($failed) use ($now): void {
                            $failed->where('delivery_status', 'FAILED')
                                ->where(function ($ready) use ($now): void {
                                    $ready->whereNull('next_attempt_at')
                                        ->orWhere('next_attempt_at', '<=', $now);
                                });
                        })
                        ->orWhere(function ($sending) use ($staleBefore): void {
                            $sending->where('delivery_status', 'SENDING')
                                ->where(function ($stale) use ($staleBefore): void {
                                    $stale->whereNull('claimed_at')
                                        ->orWhere('claimed_at', '<=', $staleBefore);
                                });
                        });
                })
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();

            if ($notification === null) {
                return null;
            }

            $notification->update([
                'delivery_status' => 'SENDING',
                'attempt_count' => $notification->attempt_count + 1,
                'processing_started_at' => $now,
                'next_attempt_at' => null,
                'last_error' => null,
            ]);

            return $notification;
        });
    }

    private function retryDelaySeconds(int $attemptCount): int
    {
        $baseDelay = max(1, (int) config('course-workflow.notifications.retry_delay_seconds', 30));
        $maxDelay = max($baseDelay, (int) config('course-workflow.notifications.max_retry_delay_seconds', 900));
        $multiplier = 2 ** max(0, min($attemptCount - 1, 10));

        return min($baseDelay * $multiplier, $maxDelay);
    }

    private function messageFor(string $type, CourseRequest $request, NotificationOutbox $notification): array
    {
        if (in_array($type, [
            'DEAN_REVIEW_REQUIRED',
            'OFFICER_REVIEW_REQUIRED',
            'REQUEST_COMPLETED_REQUESTER',
            'REQUEST_RESULT_UPDATED',
            'REQUEST_COMPLETED_FORM_HEAD',
            'DEAN_REJECTED',
            'REQUEST_REJECTED',
            'REQUEST_REJECTED_FORM_HEAD',
            'STUDENT_ROSTER_SUBMITTED',
            'STUDENT_ROSTER_UPDATED',
            'STUDENT_ROSTER_REOPEN_REQUESTED',
            'STUDENT_ROSTER_ACKNOWLEDGED',
            'STUDENT_ROSTER_REOPENED',
        ], true)) {
            return $this->workflowTemplateMessage($type, $request, $notification);
        }

        if ($type === 'DEAN_REVIEW_REQUIRED') {
            $departmentDirectory = app(DepartmentDirectory::class);
            $departmentName = $departmentDirectory->name((int) $request->target_dept_id);
            $subdepartmentName = $request->target_subdept_id
                ? $departmentDirectory->subdepartmentName((int) $request->target_subdept_id)
                : '—';
            $activityPeriod = $this->thaiBuddhistDate($request->starts_on)
                .' ถึง '.$this->thaiBuddhistDate($request->ends_on);
            $instructorNames = $request->instructors
                ->pluck('instructor_name')
                ->filter(fn ($name) => filled($name))
                ->values();
            $expiresAt = now()->addMonthsNoOverflow((int) config('course-workflow.dean.review_link_months', 1));
            $expiresAtText = $this->thaiBuddhistDateTime($expiresAt);
            $detailsUrl = URL::temporarySignedRoute(
                'dean.review.confirm',
                $expiresAt,
                [
                    'id' => $request->request_id,
                    'notification' => $notification->getKey(),
                ],
            );
            if ($request->form_type_code === 'CC-ITED-01') {
                $website = $request->websiteDetail;
                $websiteContact = $request->websiteContact;
                $websitePeriod = $website?->site_scope_type === 'DEPARTMENT'
                    ? 'ไม่มีกำหนด'
                    : $this->thaiBuddhistDate($website?->service_starts_on).' ถึง '.$this->thaiBuddhistDate($website?->service_ends_on);
                $platformName = $website?->platform?->platform_name_th ?: '—';
                $subject = "[$request->request_no] มีคำขอใช้พื้นที่เว็บไซต์รอการรับรอง";
                $body = "มีคำขอใช้พื้นที่สำหรับจัดทำเว็บไซต์รอการรับรอง\n\n"
                    ."เลขที่คำร้อง: $request->request_no\n"
                    ."ส่วนงาน/คณะ/สำนัก: $departmentName\n"
                    ."หน่วยงานย่อย: $subdepartmentName\n"
                    ."ชื่อเว็บไซต์: ".($website?->website_name ?: '—')."\n"
                    ."ระยะเวลาใช้งาน: $websitePeriod\n"
                    ."รายละเอียดเว็บไซต์: $platformName\n"
                    ."ผู้ดูแลเว็บไซต์: ".($websiteContact?->full_name ?: '—')."\n\n"
                    ."ดูรายละเอียดและพิจารณาคำร้อง: $detailsUrl\n\n"
                    ."ลิงก์หมดอายุวันที่ $expiresAtText";
                $html = view('emails.website-dean-review', compact(
                    'request',
                    'website',
                    'websiteContact',
                    'detailsUrl',
                    'departmentName',
                    'subdepartmentName',
                    'websitePeriod',
                    'platformName',
                    'expiresAtText',
                ))->render();

                return [$subject, $body, $html];
            }
            if ($request->form_type_code === 'CC-ITED-02') {
                $website = $request->websiteContactChangeDetail;
                $currentWebsiteContact = $request->currentWebsiteContact;
                $newWebsiteContact = $request->newWebsiteContact;
                $subject = "[$request->request_no] มีคำขอเปลี่ยนแปลงผู้ดูแลเว็บไซต์รอการรับรอง";
                $body = "มีคำขอเปลี่ยนแปลงผู้ดูแลเว็บไซต์รอการรับรอง\n\n"
                    ."เลขที่คำร้อง: $request->request_no\n"
                    ."ส่วนงาน/คณะ/สำนัก: $departmentName\n"
                    ."หน่วยงานย่อย: $subdepartmentName\n"
                    ."ชื่อเว็บไซต์: ".($website?->website_name ?: '—')."\n"
                    ."โดเมน (URL): ".($website?->domain_url ?: '—')."\n"
                    ."ผู้ดูแลเว็บไซต์เดิม: ".($currentWebsiteContact?->full_name ?: '—')."\n"
                    ."ผู้ดูแลเว็บไซต์คนใหม่: ".($newWebsiteContact?->full_name ?: '—')."\n\n"
                    ."ดูรายละเอียดและพิจารณาคำร้อง: $detailsUrl\n\n"
                    ."ลิงก์หมดอายุวันที่ $expiresAtText";
                $html = view('emails.website-contact-change-dean-review', compact(
                    'request',
                    'website',
                    'currentWebsiteContact',
                    'newWebsiteContact',
                    'detailsUrl',
                    'departmentName',
                    'subdepartmentName',
                    'expiresAtText',
                ))->render();

                return [$subject, $body, $html];
            }
            if ($request->form_type_code === 'CC-ITED-04') {
                $website = $request->websiteStorageDetail;
                $websiteContact = $request->websiteContact;
                $subject = "[$request->request_no] มีคำขอเพิ่มพื้นที่บนเว็บไซต์รอการรับรอง";
                $body = "มีคำขอเพิ่มพื้นที่บนเว็บไซต์รอการรับรอง\n\n"
                    ."เลขที่คำร้อง: $request->request_no\n"
                    ."ส่วนงาน/คณะ/สำนัก: $departmentName\n"
                    ."หน่วยงานย่อย: $subdepartmentName\n"
                    ."ชื่อเว็บไซต์: ".($website?->website_name ?: '—')."\n"
                    ."โดเมน (URL): ".($website?->domain_url ?: '—')."\n"
                    ."พื้นที่ที่ขอเพิ่ม: ".($website?->requested_space_gb ?: 1)." GB\n"
                    ."ผู้ดูแลเว็บไซต์: ".($websiteContact?->full_name ?: '—')."\n\n"
                    ."ดูรายละเอียดและพิจารณาคำร้อง: $detailsUrl\n\n"
                    ."ลิงก์หมดอายุวันที่ $expiresAtText";
                $html = view('emails.website-storage-dean-review', compact(
                    'request',
                    'website',
                    'websiteContact',
                    'detailsUrl',
                    'departmentName',
                    'subdepartmentName',
                    'expiresAtText',
                ))->render();

                return [$subject, $body, $html];
            }
            if ($request->form_type_code === 'CC-ITED-05') {
                $detail = $request->emeetingDetail;
                $currentContact = $request->currentEmeetingContact;
                $contact = $request->emeetingContact;
                $actionLabel = $detail?->action_type === 'CHANGE_CONTACT'
                    ? 'เปลี่ยนแปลงสิทธิ์ผู้ดูแล'
                    : 'ขอสิทธิ์ผู้ดูแล';
                $subject = "[$request->request_no] มีคำขอสิทธิ์ผู้ดูแลกรอบการประชุมรอการรับรอง";
                $body = "มีคำขอสิทธิ์ผู้ดูแลกรอบการประชุม SWU e-Meeting รอการรับรอง\n\n"
                    ."เลขที่คำร้อง: $request->request_no\n"
                    ."ส่วนงาน/คณะ/สำนัก: $departmentName\n"
                    ."หน่วยงานย่อย: $subdepartmentName\n"
                    ."ขอรับบริการ: $actionLabel\n"
                    .($detail?->action_type === 'CHANGE_CONTACT' ? "ผู้ดูแลเดิม: ".($currentContact?->full_name ?: '—')."\n" : '')
                    ."ผู้ดูแลที่จะได้รับสิทธิ์: ".($contact?->full_name ?: '—')."\n\n"
                    ."ดูรายละเอียดและพิจารณาคำร้อง: $detailsUrl\n\n"
                    ."ลิงก์หมดอายุวันที่ $expiresAtText";

                $html = view('emails.emeeting-dean-review', compact(
                    'request',
                    'detail',
                    'currentContact',
                    'contact',
                    'actionLabel',
                    'detailsUrl',
                    'departmentName',
                    'subdepartmentName',
                    'expiresAtText',
                ))->render();

                return [$subject, $body, $html];
            }
            $subject = "[$request->request_no] มีคำร้องขอสร้างรายวิชารอการรับรอง";
            $body = "มีคำร้องขอสร้างรายวิชาในระบบ SWU Moodle Academy รอการรับรอง\n\n"
                ."เลขที่คำร้อง: $request->request_no\n"
                ."ส่วนงาน/คณะ/สำนัก: $departmentName\n"
                ."ภาควิชา/ส่วนงานย่อย: $subdepartmentName\n"
                ."ชื่อโครงการ: $request->project_name\n"
                ."ชื่อรายวิชา: $request->course_name_th\n"
                ."ระยะเวลาดำเนินกิจกรรม: $activityPeriod\n"
                ."รายชื่ออาจารย์ผู้สอน: ".($instructorNames->implode(', ') ?: '—')."\n"
                ."จำนวนผู้เรียนที่คาดการณ์: $request->expected_students คน\n\n"
                ."ดูรายละเอียดและพิจารณาคำร้อง: $detailsUrl\n\n"
                ."ลิงก์หมดอายุวันที่ $expiresAtText";
            $html = view('emails.dean-review', compact(
                'request',
                'detailsUrl',
                'departmentName',
                'subdepartmentName',
                'activityPeriod',
                'instructorNames',
                'expiresAtText',
            ))->render();

            return [$subject, $body, $html];
        }

        $requestUrl = match ($type) {
            'OFFICER_REVIEW_REQUIRED', 'COURSE_ID_REQUIRED', 'STUDENT_ROSTER_SUBMITTED', 'STUDENT_ROSTER_UPDATED', 'STUDENT_ROSTER_REOPEN_REQUESTED' => route('officer.show', ['id' => $request->request_id, '_portal_role' => 'officer']),
            'APPROVAL_REQUIRED' => route('approver.show', $request->request_id),
            default => route('requests.show', ['id' => $request->request_id, '_portal_role' => 'user']),
        };

        $action = match ($type) {
            'OFFICER_REVIEW_REQUIRED' => 'มีคำร้องใหม่รอการตรวจสอบ',
            'APPROVAL_REQUIRED' => 'มีคำร้องรอการพิจารณาอนุมัติ',
            'REQUEST_REJECTED' => 'คำร้องไม่ผ่านการอนุมัติ',
            'DEAN_REJECTED' => 'คณบดีไม่รับรองคำร้อง',
            'COURSE_ID_REQUIRED' => 'คำร้องได้รับอนุมัติและรอบันทึก Course ID',
            'COURSE_ID_RECORDED' => 'บันทึก Course ID เรียบร้อยแล้ว',
            'REQUEST_COMPLETED_REQUESTER' => 'ดำเนินการคำร้องเสร็จสิ้นแล้ว',
            'REQUEST_COMPLETED_FORM_HEAD' => 'ดำเนินการคำร้องเสร็จสิ้นแล้ว (แจ้งหัวหน้าผู้รับผิดชอบแบบฟอร์ม)',
            'REQUEST_COMPLETED_APPROVER' => 'ดำเนินการคำร้องเสร็จสิ้นแล้ว (แจ้งเพื่อทราบ)',
            'REQUEST_RESULT_UPDATED' => 'เจ้าหน้าที่แก้ไขผลการดำเนินการคำร้องแล้ว',
            'STUDENT_ROSTER_SUBMITTED' => 'ผู้ยื่นคำร้องแนบรายชื่อผู้เรียนแล้ว',
            'STUDENT_ROSTER_UPDATED' => 'ผู้ยื่นคำร้องอัปเดตรายชื่อผู้เรียน',
            'STUDENT_ROSTER_REOPEN_REQUESTED' => 'ผู้ยื่นคำร้องขอแก้ไขรายชื่อผู้เรียน',
            'STUDENT_ROSTER_ACKNOWLEDGED' => 'เจ้าหน้าที่รับทราบรายชื่อผู้เรียนแล้ว',
            'STUDENT_ROSTER_REOPENED' => 'เจ้าหน้าที่อนุญาตให้อัปโหลดรายชื่อใหม่',
            default => 'สถานะคำร้องมีการเปลี่ยนแปลง',
        };

        return [
            "[$request->request_no] $action",
            "$action\n\nเลขที่คำร้อง: $request->request_no\nชื่อคำร้อง: $request->request_title"
                .($type === 'DEAN_REJECTED'
                    ? "\nเหตุผลที่ไม่รับรอง: ".($request->deanReviews()->latest('decided_at')->value('comment') ?: '—')
                    : '')
                .($type === 'REQUEST_REJECTED'
                    ? "\nเหตุผลที่ไม่อนุมัติ: ".($request->officerReviews()->latest('reviewed_at')->value('rejection_reason') ?: '—')
                    : '')
                .($type === 'REQUEST_COMPLETED_FORM_HEAD' ? '' : "\nรายละเอียด: $requestUrl"),
            null,
        ];
    }

    private function workflowTemplateMessage(string $type, CourseRequest $request, NotificationOutbox $notification): array
    {
        $context = $this->workflowEmailContext($request);
        if (in_array($type, ['REQUEST_COMPLETED_REQUESTER', 'REQUEST_RESULT_UPDATED', 'REQUEST_REJECTED', 'REQUEST_REJECTED_FORM_HEAD'], true)) {
            $context['rows'] = $this->normalizeRequesterNetworkItemRows($request, $context['rows']);
        }
        $departmentName = $context['department_name'];
        $requestLabel = "$request->form_type_code {$context['service_name']}";
        $actionUrl = null;
        $actionLabel = null;
        $expiresAtText = null;
        $resultText = null;
        $resultTitle = 'ผลการดำเนินการ';
        $resultTone = 'info';
        $completedAtText = null;

        if ($type === 'DEAN_REVIEW_REQUIRED') {
            $subject = "[รออนุมัติ] คำร้อง {$requestLabel} ของ {$departmentName}";
            $heading = null;
            $greeting = $this->deanGreeting($request);
            $scopeText = $request->form_type_code === 'CC-ITED-01'
                ? match ($request->websiteDetail?->site_scope_type) {
                    'DEPARTMENT' => 'ส่วนงาน',
                    'PROJECT' => 'โครงการ',
                    'CONFERENCE' => 'ประชุมวิชาการ',
                    default => null,
                }
                : null;
            $scopeSuffix = $scopeText ? " สำหรับ{$scopeText}" : '';
            $intro = "มีคำร้องบริการ{$context['service_name']}{$scopeSuffix} ของ {$departmentName} รอการพิจารณาจากท่าน";
            $expiresAt = now()->addMonthsNoOverflow((int) config('course-workflow.dean.review_link_months', 1));
            $expiresAtText = $this->thaiBuddhistDateTime($expiresAt);
            $actionUrl = URL::temporarySignedRoute(
                'dean.review.confirm',
                $expiresAt,
                [
                    'id' => $request->request_id,
                    'notification' => $notification->getKey(),
                ],
            );
            $actionLabel = 'ดูรายละเอียดและพิจารณาคำร้อง';
        } elseif ($type === 'OFFICER_REVIEW_REQUIRED') {
            $subject = "[งานใหม่] คำร้อง {$requestLabel} ของ {$departmentName}";
            $heading = null;
            $greeting = null;
            $intro = 'มีรายการคำร้องใหม่เข้ามา (หัวหน้าส่วนงานอนุมัติแล้ว)';
            $actionUrl = route('officer.show', ['id' => $request->request_id, '_portal_role' => 'officer']);
            $actionLabel = 'เปิดคำร้อง';
        } elseif (in_array($type, ['REQUEST_COMPLETED_REQUESTER', 'REQUEST_RESULT_UPDATED'], true)) {
            $subject = "[ดำเนินการเรียบร้อย] คำร้อง {$requestLabel} ของ {$departmentName}";
            $heading = 'ดำเนินการตามคำร้องเรียบร้อยแล้ว';
            $greeting = $this->personNameFor((int) $request->requester_pers_id, 'ผู้ขอรับบริการ');
            $intro = 'สำนักคอมพิวเตอร์ได้ดำเนินการตามคำร้องของท่านเรียบร้อยแล้ว';
            $resultText = $this->executionResultFor($request);
            if ($type === 'REQUEST_COMPLETED_REQUESTER') {
                $actionUrl = route('requests.show', ['id' => $request->request_id, '_portal_role' => 'user']);
                $actionLabel = 'ดูคำร้อง';
            }
        } elseif (in_array($type, ['DEAN_REJECTED', 'REQUEST_REJECTED', 'REQUEST_REJECTED_FORM_HEAD'], true)) {
            $isDeanRejection = $type === 'DEAN_REJECTED';
            $isHeadNotification = $type === 'REQUEST_REJECTED_FORM_HEAD';
            $subjectPrefix = match (true) {
                $isDeanRejection => '[ไม่รับรอง]',
                $isHeadNotification => '[แจ้งเพื่อทราบ] เจ้าหน้าที่ไม่อนุมัติ',
                default => '[ไม่อนุมัติ]',
            };
            $subject = "{$subjectPrefix} คำร้อง {$requestLabel} ของ {$departmentName}";
            $heading = null;
            $greeting = $this->personNameFor(
                (int) ($isHeadNotification ? $notification->recipient_pers_id : $request->requester_pers_id),
                $isHeadNotification ? 'หัวหน้าผู้รับผิดชอบแบบฟอร์ม' : 'ผู้ขอรับบริการ',
            );
            $rejectedRequestName = match ($request->form_type_code) {
                'CC-ITED-01' => 'ขอใช้พื้นที่สำหรับจัดทำเว็บไซต์',
                'CC-ITED-02' => 'ขอเปลี่ยนแปลงผู้ดูแลเว็บไซต์',
                'CC-ITED-04' => 'ขอเพิ่มพื้นที่บนเว็บไซต์',
                'CC-ITED-05' => 'ขอสิทธิ์ผู้ดูแลกรอบการประชุมของส่วนงานบนระบบ e-Meeting',
                'CC-CN-02' => 'ขอบัญชีผู้ใช้งานอินเทอร์เน็ต',
                'CC-CN-03' => 'ขอใช้งาน Group mail',
                'CC-CN-04' => 'ขอเปลี่ยนแปลงการใช้งาน Group mail',
                'CC-CN-05' => 'ขอ IP Address สำหรับอุปกรณ์ไอที',
                'CC-CN-06' => 'ขอ IP Address สำหรับเครื่องคอมพิวเตอร์แม่ข่าย',
                default => 'ขอสร้างรายวิชาในระบบ SWU Moodle Academy',
            };
            $rejectedScopeText = $request->form_type_code === 'CC-ITED-01'
                ? match ($request->websiteDetail?->site_scope_type) {
                    'DEPARTMENT' => 'ส่วนงาน',
                    'PROJECT' => 'โครงการ',
                    'CONFERENCE' => 'ประชุมวิชาการ',
                    default => null,
                }
                : null;
            $rejectedScopeSuffix = $rejectedScopeText ? " สำหรับ{$rejectedScopeText}" : '';
            $intro = match (true) {
                $isDeanRejection => "คณบดี/ผู้อำนวยการ/หัวหน้าส่วนงาน ไม่รับรองคำร้อง {$rejectedRequestName}{$rejectedScopeSuffix}ของท่าน",
                $isHeadNotification => "เจ้าหน้าที่ไม่อนุมัติคำร้อง{$rejectedRequestName}{$rejectedScopeSuffix}ของ {$departmentName}",
                default => "เจ้าหน้าที่ไม่อนุมัติคำร้อง{$rejectedRequestName}{$rejectedScopeSuffix}ของท่าน",
            };
            $resultTitle = $isDeanRejection ? 'เหตุผลที่ไม่รับรอง' : 'เหตุผลที่ไม่อนุมัติ';
            $resultTone = 'danger';
            $resultText = $isDeanRejection
                ? ($request->deanReviews()->latest('decided_at')->value('comment') ?: '—')
                : ($request->officerReviews()->latest('reviewed_at')->value('rejection_reason') ?: '—');
        } elseif ($type === 'STUDENT_ROSTER_ACKNOWLEDGED') {
            $subject = "[รับทราบรายชื่อผู้เรียน] คำร้อง {$requestLabel} ของ {$departmentName}";
            $heading = null;
            $greeting = $this->personNameFor((int) $request->requester_pers_id, 'ผู้ขอรับบริการ');
            $intro = 'เจ้าหน้าที่รับทราบรายชื่อผู้เรียนสำหรับคำร้องของท่านแล้ว ระบบล็อกการแก้ไขไฟล์รายชื่อผู้เรียนเรียบร้อยแล้ว';
            $actionUrl = route('requests.show', ['id' => $request->request_id, '_portal_role' => 'user']);
            $actionLabel = 'ดูรายละเอียดคำร้อง';
        } elseif (in_array($type, ['STUDENT_ROSTER_SUBMITTED', 'STUDENT_ROSTER_UPDATED', 'STUDENT_ROSTER_REOPEN_REQUESTED'], true)) {
            $subject = match ($type) {
                'STUDENT_ROSTER_SUBMITTED' => "[มีรายชื่อผู้เรียนใหม่] คำร้อง {$requestLabel} ของ {$departmentName}",
                'STUDENT_ROSTER_UPDATED' => "[อัปเดตรายชื่อผู้เรียน] คำร้อง {$requestLabel} ของ {$departmentName}",
                default => "[ขอแก้ไขรายชื่อผู้เรียน] คำร้อง {$requestLabel} ของ {$departmentName}",
            };
            $heading = null;
            $greeting = null;
            $intro = match ($type) {
                'STUDENT_ROSTER_SUBMITTED' => 'ผู้ยื่นคำร้องได้แนบรายชื่อผู้เรียนแล้ว กรุณาตรวจสอบรายชื่อผู้เรียนของคำร้อง',
                'STUDENT_ROSTER_UPDATED' => 'ผู้ยื่นคำร้องได้อัปเดตรายชื่อผู้เรียนแล้ว กรุณาตรวจสอบไฟล์รายชื่อผู้เรียนฉบับใหม่',
                default => 'ผู้ยื่นคำร้องขอแก้ไขรายชื่อผู้เรียน กรุณาพิจารณาเปิดสิทธิ์ให้อัปโหลดรายชื่อผู้เรียนใหม่',
            };
            $actionUrl = route('officer.show', ['id' => $request->request_id, '_portal_role' => 'officer']);
            $actionLabel = 'เปิดคำร้อง';
        } elseif ($type === 'STUDENT_ROSTER_REOPENED') {
            $subject = "[เปิดสิทธิ์อัปโหลดรายชื่อผู้เรียน] คำร้อง {$requestLabel} ของ {$departmentName}";
            $heading = null;
            $greeting = $this->personNameFor((int) $request->requester_pers_id, 'ผู้ขอรับบริการ');
            $intro = 'เจ้าหน้าที่อนุญาตให้ท่านอัปโหลดรายชื่อผู้เรียนใหม่แล้ว กรุณาเปิดคำร้องเพื่ออัปโหลดไฟล์รายชื่อผู้เรียนฉบับใหม่';
            $actionUrl = route('requests.show', ['id' => $request->request_id, '_portal_role' => 'user']);
            $actionLabel = 'ดูรายละเอียดคำร้อง';
        } else {
            $subject = "[แจ้งเพื่อทราบ] ดำเนินการคำร้อง {$requestLabel} ของ {$departmentName} เรียบร้อย";
            $heading = null;
            $greeting = $this->personNameFor((int) $notification->recipient_pers_id, 'หัวหน้าส่วนงาน');
            $completedAtText = $request->completed_at
                ? $this->thaiBuddhistDateTime($request->completed_at)
                : $this->thaiBuddhistDateTime(now());
            $intro = "ได้ดำเนินการคำร้อง {$requestLabel} ของ {$departmentName} เรียบร้อยแล้ว\nเมื่อ {$completedAtText}";
        }

        $plainRows = collect($context['rows'])
            ->map(fn ($value, $label) => "$label: $value")
            ->implode("\n");
        $body = ($greeting ? "เรียน {$greeting}\n\n" : '')
            .$intro."\n\n"
            .($resultText ? "{$resultTitle}\n{$resultText}\n\n" : '')
            .$plainRows
            .($actionUrl ? "\n\n{$actionLabel}: {$actionUrl}" : '')
            .($expiresAtText ? "\n\nลิงก์หมดอายุวันที่ {$expiresAtText}" : '');

        $html = view('emails.workflow-notification', [
            'subject' => $subject,
            'heading' => $heading,
            'greeting' => $greeting,
            'intro' => $intro,
            'rows' => $context['rows'],
            'resultText' => $resultText,
            'resultTitle' => $resultTitle,
            'resultTone' => $resultTone,
            'actionUrl' => $actionUrl,
            'actionLabel' => $actionLabel,
            'expiresAtText' => $expiresAtText,
            'linkCcCn03RequestTitleEmail' => $request->form_type_code === 'CC-CN-03',
        ])->render();

        return [$subject, $body, $html];
    }

    private function deanGreeting(CourseRequest $request): string
    {
        $deanPosition = $request->dean_position_name ?: 'คณบดี/ผู้อำนวยการ';

        return $request->dean_is_acting
            ? "ผู้รักษาการแทน {$deanPosition}"
            : $deanPosition;
    }

    private function workflowEmailContext(CourseRequest $request): array
    {
        $departmentDirectory = app(DepartmentDirectory::class);
        $departmentName = $departmentDirectory->name((int) $request->target_dept_id);
        $subdepartmentName = $request->target_subdept_id
            ? $departmentDirectory->subdepartmentName((int) $request->target_subdept_id)
            : null;
        $unitName = $subdepartmentName ? "$departmentName / $subdepartmentName" : $departmentName;

        [$serviceName, $formName] = match ($request->form_type_code) {
            'CC-ITED-01' => ['ขอใช้พื้นที่เว็บไซต์', 'บริการขอใช้พื้นที่สำหรับจัดทำเว็บไซต์ สำหรับส่วนงาน/โครงการ/ประชุมวิชาการ'],
            'CC-ITED-02' => ['ขอเปลี่ยนแปลงผู้ดูแลเว็บไซต์', 'บริการขอเปลี่ยนแปลงผู้ดูแลเว็บไซต์'],
            'CC-ITED-04' => ['ขอเพิ่มพื้นที่บนเว็บไซต์', 'บริการขอเพิ่มพื้นที่บนเว็บไซต์'],
            'CC-ITED-05' => ['ขอสิทธิ์ผู้ดูแล e-Meeting', 'บริการขอสิทธิ์ผู้ดูแลกรอบการประชุมของส่วนงานบนระบบ e-Meeting'],
            'CC-CN-02' => ['ขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)', 'ขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)'],
            'CC-CN-03' => ['ขอใช้งาน Group mail', 'บริการขอใช้งาน Group mail'],
            'CC-CN-04' => ['เปลี่ยนแปลง Group mail', 'บริการขอเปลี่ยนแปลงการใช้งาน Group mail'],
            'CC-CN-05' => ['ขอ IP Address สำหรับอุปกรณ์', 'บริการขอ IP Address สำหรับอุปกรณ์ไอที'],
            'CC-CN-06' => ['ขอ IP Address สำหรับเครื่องแม่ข่าย', 'บริการขอ IP Address สำหรับเครื่องคอมพิวเตอร์แม่ข่าย'],
            default => ['ขอสร้างรายวิชา Moodle Academy', 'บริการขอสร้างรายวิชาในระบบ SWU Moodle Academy'],
        };

        $formDisplayName = $request->form_type_code === 'CC-CN-02'
            ? $formName
            : "$request->form_type_code $formName";

        $rows = [
            'เลขที่คำร้อง' => $request->request_no,
            'แบบฟอร์ม' => $formDisplayName,
            'ส่วนงาน' => $unitName,
        ];

        if ($request->form_type_code === 'CC-ITED-01') {
            $detail = $request->websiteDetail;
            $rows += [
                'ชื่อเว็บไซต์' => $detail?->website_name ?: '—',
                'โดเมน (URL)' => $detail?->domain_url ?: '—',
                'รายละเอียดเว็บไซต์' => $detail?->platform?->platform_name_th ?: '—',
                'รายละเอียดเพิ่มเติม' => $detail?->additional_detail ?: '—',
                'ผู้ดูแลเว็บไซต์ / ผู้ประสานงาน' => $this->contactText($request->websiteContact),
            ];
        } elseif ($request->form_type_code === 'CC-ITED-02') {
            $detail = $request->websiteContactChangeDetail;
            $rows += [
                'ชื่อเว็บไซต์' => $detail?->website_name ?: '—',
                'โดเมน (URL)' => $detail?->domain_url ?: '—',
                'ผู้ดูแลเว็บไซต์เดิม' => $this->contactText($request->currentWebsiteContact),
                'ผู้ดูแลเว็บไซต์คนใหม่' => $this->contactText($request->newWebsiteContact),
            ];
        } elseif ($request->form_type_code === 'CC-ITED-04') {
            $detail = $request->websiteStorageDetail;
            $rows += [
                'ชื่อเว็บไซต์' => $detail?->website_name ?: '—',
                'โดเมน (URL)' => $detail?->domain_url ?: '—',
                'พื้นที่ที่ขอเพิ่ม' => ($detail?->requested_space_gb ?: 1).' GB',
                'ผู้ดูแลเว็บไซต์ / ผู้ประสานงาน' => $this->contactText($request->websiteContact),
            ];
        } elseif ($request->form_type_code === 'CC-ITED-05') {
            $detail = $request->emeetingDetail;
            $rows += [
                'ขอรับบริการ' => $detail?->action_type === 'CHANGE_CONTACT' ? 'เปลี่ยนแปลงสิทธิ์ผู้ดูแล' : 'ขอสิทธิ์ผู้ดูแล',
            ];
            if ($detail?->action_type === 'CHANGE_CONTACT') {
                $rows['ผู้ดูแลเดิม'] = $this->contactText($request->currentEmeetingContact);
            }
            $rows['ผู้ดูแลที่จะได้รับสิทธิ์'] = $this->contactText($request->emeetingContact);
        } elseif (str_starts_with((string) $request->form_type_code, 'CC-CN-')) {
            $detail = match ($request->form_type_code) {
                'CC-CN-02' => $request->ccCn02Detail,
                'CC-CN-03' => $request->ccCn03Detail,
                'CC-CN-04' => $request->ccCn04Detail,
                'CC-CN-05' => $request->ccCn05Detail,
                'CC-CN-06' => $request->ccCn06Detail,
            };
            if ($request->form_type_code === 'CC-CN-02') {
                $rows += [
                    'วัตถุประสงค์การขอใช้งาน' => $detail?->purpose ?: '—',
                    'จำนวนบัญชีผู้ใช้งาน' => $detail?->account_count ? $detail->account_count.' ราย' : '—',
                    'วันที่เริ่มใช้งาน' => $this->thaiBuddhistDate($detail?->service_starts_on),
                    'วันที่สิ้นสุด' => $this->thaiBuddhistDate($detail?->service_ends_on),
                    'ผู้ประสานงาน' => $this->contactText($request->networkContact),
                ];
            } elseif ($request->form_type_code === 'CC-CN-03') {
                $groupMail = ($detail?->group_mail_local_part ?: '—').'@g.swu.ac.th';
                $rows += [
                    'ชื่อคำร้อง' => 'ขอใช้งาน Group mail-'.$groupMail,
                    'ผู้ประสานงาน' => $this->contactText($request->networkCoordinatorContact ?? $request->networkContact),
                    'ผู้ดูแล (Admin) Group mail' => $this->contactText($request->groupMailAdminContact ?? $request->networkContact),
                ];
                $rows['Group mail'] = $groupMail;
            } elseif ($request->form_type_code === 'CC-CN-04') {
                $changeTypeLabels = [
                    'RENAME' => 'เปลี่ยนชื่อ Group mail',
                    'CHANGE_ADMIN' => 'เปลี่ยนผู้ดูแล Group mail',
                    'CANCEL' => 'ยกเลิก Group mail',
                ];
                $changeTypes = collect(explode(',', (string) $detail?->change_type))
                    ->filter(fn (string $changeType) => array_key_exists($changeType, $changeTypeLabels))
                    ->values();
                $rows['ประเภทการเปลี่ยนแปลง'] = $changeTypes->isNotEmpty()
                    ? $changeTypes->map(fn (string $changeType) => $changeTypeLabels[$changeType])->implode(' / ')
                    : ($request->request_title ?: '—');
                if ($changeTypes->contains('RENAME')) {
                    $rows['Group mail ปัจจุบัน'] = ($detail?->current_group_mail ?: '—').'@g.swu.ac.th';
                    $rows['Group mail ใหม่'] = ($detail?->new_group_mail ?: '—').'@g.swu.ac.th';
                }
                if ($changeTypes->contains('CHANGE_ADMIN')) {
                    $rows['ชื่อ-นามสกุล ผู้ดูแล Group mail ใหม่'] = $request->groupMailAdminContact?->full_name ?: '—';
                }
                if ($changeTypes->contains('CANCEL')) {
                    $rows['Group mail ที่ต้องการยกเลิก'] = ($detail?->cancel_group_mail ?: $detail?->current_group_mail ?: '—').'@g.swu.ac.th';
                }
                $rows['ผู้ประสานงาน'] = $this->contactText($request->networkContact);
            } else {
                $isBatch = $detail?->item_mode === 'BATCH';
                $rows += [
                    'ชื่อคำร้อง' => $request->form_type_code === 'CC-CN-06' && $isBatch
                        ? 'ขอ IP Address สำหรับเครื่องแม่ข่ายหลายรายการ'
                        : $request->request_title,
                    'ผู้ประสานงาน' => $this->contactText($request->networkContact),
                ];
                $rows['จำนวนรายการ'] = $isBatch ? 'หลายรายการ' : '1 รายการ';
                $rows['รูปแบบรายการ'] = $isBatch ? 'แนบไฟล์' : 'กรอกฟอร์ม';
            }
        } else {
            $instructorNames = $request->instructors
                ->pluck('instructor_name')
                ->filter(fn ($name) => filled($name))
                ->implode(', ');
            $rows += [
                'ชื่อโครงการ' => $request->project_name ?: '—',
                'ชื่อรายวิชา' => $request->course_name_th ?: '—',
                'ระยะเวลาดำเนินกิจกรรม' => $this->thaiBuddhistDate($request->starts_on).' ถึง '.$this->thaiBuddhistDate($request->ends_on),
                'รายชื่ออาจารย์ผู้สอน' => $instructorNames ?: '—',
                'จำนวนผู้เรียนที่คาดการณ์' => $request->expected_students ? $request->expected_students.' คน' : '—',
                'ผู้ประสานงาน' => $this->contactText($request->coordinatorContact),
            ];
        }

        return [
            'department_name' => $departmentName,
            'service_name' => $serviceName,
            'rows' => $rows,
        ];
    }

    /** @param array<string, mixed> $rows */
    private function normalizeRequesterNetworkItemRows(CourseRequest $request, array $rows): array
    {
        $detail = match ($request->form_type_code) {
            'CC-CN-05' => $request->ccCn05Detail,
            'CC-CN-06' => $request->ccCn06Detail,
            default => null,
        };

        if ($detail === null) {
            return $rows;
        }

        $isBatch = $detail->item_mode === 'BATCH';
        $rows['จำนวนรายการ'] = $isBatch ? 'หลายรายการ' : '1 รายการ';
        $rows['รูปแบบรายการ'] = $isBatch ? 'แนบไฟล์' : 'กรอกฟอร์ม';

        return $rows;
    }

    private function executionResultFor(CourseRequest $request): string
    {
        return match ($request->form_type_code) {
            'CC-ITED-01' => 'โดเมนที่จัดสรร: '.($request->websiteDetail?->allocated_domain ?: '—'),
            'CC-ITED-02' => $request->websiteContactChangeDetail?->execution_detail ?: 'ดำเนินการเปลี่ยนแปลงผู้ดูแลเว็บไซต์เรียบร้อยแล้ว',
            'CC-ITED-04' => collect([
                $request->websiteStorageDetail?->execution_detail,
                $request->websiteStorageDetail?->granted_space_gb
                    ? 'พื้นที่ที่อนุมัติ: '.$request->websiteStorageDetail->granted_space_gb.' GB'
                    : null,
            ])->filter(fn ($value) => filled($value))->implode("\n") ?: 'ดำเนินการเพิ่มพื้นที่เว็บไซต์เรียบร้อยแล้ว',
            'CC-ITED-05' => $request->emeetingDetail?->execution_detail ?: 'ดำเนินการกำหนดสิทธิ์ผู้ดูแลกรอบการประชุมเรียบร้อยแล้ว',
            'CC-CN-02' => $request->ccCn02Detail?->execution_detail ?: 'ดำเนินการจัดสรรบัญชี Internet ID เรียบร้อยแล้ว',
            'CC-CN-03' => $request->ccCn03Detail?->execution_detail ?: 'ดำเนินการสร้าง Group mail เรียบร้อยแล้ว',
            'CC-CN-04' => $request->ccCn04Detail?->execution_detail ?: 'ดำเนินการเปลี่ยนแปลง Group mail เรียบร้อยแล้ว',
            'CC-CN-05' => collect([
                $request->ccCn05Detail?->assigned_ip_address ? 'IP Address: '.$request->ccCn05Detail->assigned_ip_address : null,
                $request->ccCn05Detail?->execution_detail,
            ])->filter(fn ($value) => filled($value))->implode("\n") ?: 'ดำเนินการจัดสรร IP Address เรียบร้อยแล้ว',
            'CC-CN-06' => collect([
                $request->ccCn06Detail?->assigned_ip_address ? 'IP Address: '.$request->ccCn06Detail->assigned_ip_address : null,
                $request->ccCn06Detail?->execution_detail,
            ])->filter(fn ($value) => filled($value))->implode("\n") ?: 'ดำเนินการจัดสรร IP Address เรียบร้อยแล้ว',
            default => collect([
                $request->course_id ? 'Course ID: '.$request->course_id : null,
                $request->moodleCourseDetail?->execution_detail,
            ])->filter(fn ($value) => filled($value))->implode("\n") ?: 'ดำเนินการสร้างรายวิชาเรียบร้อยแล้ว',
        };
    }

    private function contactText($contact): string
    {
        if ($contact === null) {
            return '—';
        }

        $details = collect([$contact->email, $contact->phone])
            ->filter(fn ($value) => filled($value))
            ->implode(', ');

        return trim((string) $contact->full_name).($details !== '' ? " ($details)" : '');
    }

    private function personNameFor(int $personId, string $fallback): string
    {
        if ($personId <= 0) {
            return $fallback;
        }

        $directory = app(PersonnelDirectory::class);
        $person = $directory->findByPersonId($personId);

        return $person ? $directory->name($person) : $fallback;
    }

    private function recipientEmailFor(NotificationOutbox $notification, CourseRequest $request): string
    {
        $recipientEmail = $notification->recipient_email;

        if (app()->environment('local', 'uat')) {
            $testRecipients = (array) config('course-workflow.notifications.test_recipients', []);
            $assignedHeadEmail = in_array($notification->notification_type_code, [
                'REQUEST_COMPLETED_FORM_HEAD',
                'REQUEST_REJECTED_FORM_HEAD',
            ], true)
                ? ($testRecipients[(int) $notification->recipient_pers_id] ?? null)
                : null;
            $requesterEmail = $testRecipients[(int) $request->requester_pers_id] ?? null;
            $fallbackEmail = (string) config('course-workflow.notifications.test_recipient_email', '');

            if (is_string($assignedHeadEmail) && filter_var($assignedHeadEmail, FILTER_VALIDATE_EMAIL)) {
                $recipientEmail = $assignedHeadEmail;
            } elseif (is_string($requesterEmail) && filter_var($requesterEmail, FILTER_VALIDATE_EMAIL)) {
                $recipientEmail = $requesterEmail;
            } elseif (filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL)) {
                $recipientEmail = $fallbackEmail;
            }
        }

        $recipientEmail = strtolower(trim($recipientEmail));
        if (! str_ends_with($recipientEmail, '@g.swu.ac.th')
            || ! filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Notification recipient must use an @g.swu.ac.th address.');
        }

        return $recipientEmail;
    }

    private function thaiBuddhistDate(?\DateTimeInterface $date): string
    {
        if ($date === null) {
            return '—';
        }

        $localizedDate = \Carbon\Carbon::instance($date)->locale('th');

        return $localizedDate->translatedFormat('j F').' '.($localizedDate->year + 543);
    }

    private function thaiBuddhistDateTime(\DateTimeInterface $date): string
    {
        $localizedDate = \Carbon\Carbon::instance($date)->locale('th');

        return $localizedDate->translatedFormat('j F').' '.($localizedDate->year + 543)
            .' เวลา '.$localizedDate->format('H:i').' น.';
    }
}
