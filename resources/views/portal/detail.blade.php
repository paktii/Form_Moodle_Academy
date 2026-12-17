@php
$isUser = $role === 'user';
$home = $isUser ? 'requests.index' : ($role === 'officer' ? 'officer.reviews' : 'approver.reviews');
$title = $isUser ? 'รายละเอียดเอกสาร' : ($role === 'officer' ? 'ตรวจสอบรายละเอียดคำร้องและเอกสาร' : 'ตรวจสอบรายละเอียดคำขออนุมัติสร้างรายวิชา');
$headerTitle = $role === 'officer' ? 'คำร้องแบบฟอร์มขอรับบริการ' : $title;
$headerContext = $role === 'officer' ? 'ตรวจสอบรายละเอียดคำร้องและเอกสาร' : null;
$tabTitle = $role === 'officer' ? 'Officer Review' : ($role === 'approver' ? 'Approval Review' : 'Request Details');
$canReview = $role === 'officer' && $record['status'] === 'UNDER_OFFICER_REVIEW';
$canEditResult = $role === 'officer' && $record['status'] === 'COMPLETED';
$canApprove = $role === 'approver' && $record['status'] === 'PENDING_APPROVAL';
$isNotEndorsed = $record['status'] === 'NOT_ENDORSED'
    || (($record['decision_source'] ?? null) === 'DEAN' && ($record['dean_decision'] ?? null) === 'NOT_ENDORSED');
$reasonLabel = $isNotEndorsed ? 'เหตุผลที่ไม่รับรอง' : 'เหตุผลที่ไม่อนุมัติ';
$deanPosition = trim((string) ($record['dean_position'] ?? ''));
$deanApprovalPosition = ! empty($record['dean_is_acting']) && $deanPosition !== '' && ! str_starts_with($deanPosition, 'รักษาการแทน')
    ? 'รักษาการแทน'.$deanPosition
    : ($deanPosition ?: '—');
$deanApprovalName = trim((string) ($record['dean_name'] ?? '—')) ?: '—';
$deanApprovalNameParts = preg_split('/\s+/u', $deanApprovalName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
$deanApprovalPersonalName = count($deanApprovalNameParts) >= 3
    ? implode(' ', array_slice($deanApprovalNameParts, -2))
    : $deanApprovalName;
$deanApprovalTitle = count($deanApprovalNameParts) >= 3
    ? implode(' ', array_slice($deanApprovalNameParts, 0, -2))
    : '';
$formTypeCode = $record['form_type_code'] ?? 'CC-ITED-06';
$isWebsiteRequest = $formTypeCode === 'CC-ITED-01';
$isWebsiteContactChangeRequest = $formTypeCode === 'CC-ITED-02';
$isWebsiteStorageRequest = $formTypeCode === 'CC-ITED-04';
$isEmeetingRequest = $formTypeCode === 'CC-ITED-05';
$isNetworkRequest = str_starts_with($formTypeCode, 'CC-CN-');
$networkNeedsResultFile = $formTypeCode === 'CC-CN-02'
    || (in_array($formTypeCode, ['CC-CN-05', 'CC-CN-06'], true) && ($record['item_mode'] ?? null) === 'BATCH');
$networkNeedsAssignedIp = in_array($formTypeCode, ['CC-CN-05', 'CC-CN-06'], true) && ($record['item_mode'] ?? null) === 'SINGLE';
$officerResultDocumentTypes = ['CN02_OFFICER_RESULT', 'CN05_OFFICER_RESULT', 'CN06_OFFICER_RESULT'];
$officerResultFiles = collect($record['additional_files'] ?? [])
    ->whereIn('document_type_code', $officerResultDocumentTypes)
    ->values();
$requestAttachmentFiles = collect($record['additional_files'] ?? [])
    ->whereNotIn('document_type_code', $officerResultDocumentTypes)
    ->values();
$documentDownloadRoute = match ($formTypeCode) {
    'CC-ITED-01' => 'website-requests.document.download',
    'CC-ITED-02' => 'website-contact-change-requests.document.download',
    'CC-ITED-04' => 'website-storage-requests.document.download',
    'CC-ITED-05' => 'emeeting-requests.document.download',
    default => 'requests.document.download',
};
@endphp
<x-portal-layout :title="$headerTitle" :header-context="$headerContext" :tab-title="$tabTitle" :role="$role" :show-header-logo="$role === 'officer'">
    <main class="portal-main detail-page detail-page--{{ $role }}">
        <div class="detail-actions requester-detail__navigation"><x-portal-button :href="route($home)" variant="secondary">ย้อนกลับ</x-portal-button>
            <span class="muted">เลขที่คำร้อง: {{ $record['number'] }}</span>
        </div>
        <div class="detail-heading">
            <div>
                <h2>@if($role === 'officer' && $formTypeCode === 'CC-CN-03'){{ $record['project_name'] }} (CC-CN-03)@elseif($role === 'approver')ตรวจสอบรายละเอียด<br class="approver-title__mobile-break">คำขออนุมัติสร้างรายวิชา@else {{ $title }}@endif</h2>
            </div><x-status-badge :status="$record['status']" />
        </div>
        @if($record['reason'] ?? null)<section class="reason-banner reason-banner--message">
            <div>
                @if($role === 'officer')
                <h3 class="reason-banner__inline">{{ $reasonLabel }}: {{ $record['reason'] }}</h3>
                @else
                <h3>{{ $reasonLabel }}</h3>
                <p>{{ $record['reason'] }}</p>
                @endif
            </div>
        </section>@endif
        <section class="portal-card detail-card"><x-request-data :record="$record" :variant="$role === 'officer' ? 'officer-detail' : 'review'" :show-requester-unit="false" :split-target-unit="true" /></section>
        <x-portal-detail-card title="เอกสารแนบเพื่อตรวจสอบ">
            <div class="document-row"><x-portal-icon name="file-code" /><span class="document-row__name">{{ $record['document_name'] }}</span>
                @if($role === 'officer')
                <x-portal-button :href="isset($record['signed_path']) ? route('requests.attachment', [$record['id'], 'signed']) : route($documentDownloadRoute, $record['id'])" variant="secondary" class="document-row__download detail-card__action" :aria-label="'ดาวน์โหลดไฟล์ '.$record['document_name']"><x-portal-icon name="download" /><span class="document-row__download-label">ดาวน์โหลด</span></x-portal-button>
                @elseif($role === 'approver')<x-portal-button :href="isset($record['signed_path']) ? route('requests.attachment', [$record['id'], 'signed']) : route('requests.document.download', $record['id'])" variant="secondary" class="document-row__download detail-card__action" :aria-label="'ดาวน์โหลดไฟล์ '.$record['document_name']"><x-portal-icon name="download" /><span class="document-row__download-label">ดาวน์โหลด</span></x-portal-button>@elseif(isset($record['signed_path']))<a href="{{ route('requests.attachment', [$record['id'], 'signed']) }}">ดาวน์โหลด</a>@else <a href="{{ route('requests.document', $record['id']) }}" target="_blank">ดูเอกสาร</a>@endif
            </div>
            @foreach($requestAttachmentFiles as $file)<div class="document-row"><x-portal-icon name="file-text" /><span class="document-row__name">{{ $file['additional_name'] }}</span>@if($role === 'officer')<x-portal-button :href="route('requests.attachment', ['id' => $record['id'], 'kind' => 'additional', 'document' => $file['document_id']])" variant="secondary" class="document-row__download" :aria-label="'ดาวน์โหลดไฟล์ '.$file['additional_name']"><x-portal-icon name="download" /><span class="document-row__download-label">ดาวน์โหลด</span></x-portal-button>@elseif($role === 'approver')<a class="approver-document-download" href="{{ route('requests.attachment', ['id' => $record['id'], 'kind' => 'additional', 'document' => $file['document_id']]) }}" aria-label="ดาวน์โหลดไฟล์ {{ $file['additional_name'] }}"><x-portal-icon name="download" /><span>ดาวน์โหลด</span></a>@else <a href="{{ route('requests.attachment', ['id' => $record['id'], 'kind' => 'additional', 'document' => $file['document_id']]) }}">ดาวน์โหลด</a>@endif</div>@endforeach
            @if(! in_array($role, ['officer', 'approver'], true) && $record['has_student_roster'])
            <div class="document-row roster-document-row">
                <x-portal-icon name="file-text" />
                <span class="document-row__name">{{ $record['student_roster_name'] }}</span>
                @if($record['student_roster_reopen_requested'])
                <span class="roster-status roster-status--pending">ขอแก้ไข</span>
                @elseif($record['student_roster_needs_officer_attention'])
                <span class="roster-status roster-status--pending">{{ $record['student_roster_is_old_file'] ? 'ไฟล์เก่า' : ($record['student_roster_is_update'] ? 'อัปเดตใหม่' : 'ไฟล์ใหม่') }}</span>
                @elseif($record['student_roster_acknowledged'])
                <span class="roster-status roster-status--complete">รับทราบแล้ว</span>
                @endif
                @if($role === 'officer')
                <x-portal-button :href="route('requests.attachment', [$record['id'], 'roster'])" variant="secondary" class="document-row__download" :aria-label="'ดาวน์โหลดไฟล์รายชื่อผู้เรียน '.$record['student_roster_name']"><x-portal-icon name="download" /><span class="document-row__download-label">ดาวน์โหลด</span></x-portal-button>
                @elseif($role === 'approver')
                <a class="approver-document-download" href="{{ route('requests.attachment', [$record['id'], 'roster']) }}" aria-label="ดาวน์โหลดไฟล์รายชื่อผู้เรียน {{ $record['student_roster_name'] }}"><x-portal-icon name="download" /><span>ดาวน์โหลด</span></a>
                @else
                <a href="{{ route('requests.attachment', [$record['id'], 'roster']) }}">ดาวน์โหลด</a>
                @endif
            </div>
            @if($role === 'officer')
            <div class="roster-review-actions">
                @if($record['student_roster_needs_officer_attention'])<x-portal-button data-open-dialog="acknowledge-roster-dialog">รับทราบรายชื่อแล้ว</x-portal-button>
                @elseif($record['student_roster_acknowledged'])<x-portal-button :variant="$record['student_roster_reopen_requested'] ? 'primary' : 'secondary'" data-open-dialog="reopen-roster-dialog">เปิดให้แก้ไขรายชื่อ</x-portal-button>@endif
            </div>
            @endif
            @if($record['student_roster_version_count'] > 1)
            <details class="roster-version-history">
                <summary>ประวัติรายชื่อผู้เรียน ({{ $record['student_roster_version_count'] }} เวอร์ชัน)</summary>
                @foreach($record['student_roster_versions'] as $version)
                <div class="roster-version-row"><span>เวอร์ชัน {{ $version['version'] }} — {{ $version['name'] }}<small>{{ $version['uploaded_at'] }}</small></span><a href="{{ route('requests.attachment', ['id' => $record['id'], 'kind' => 'roster', 'document' => $version['document_id']]) }}">ดาวน์โหลด</a></div>
                @endforeach
            </details>
            @endif
            @endif
            @if(! in_array($role, ['officer', 'approver'], true) && ! $record['has_student_roster'] && $record['requires_student_roster'])
            <p class="roster-empty">ยังไม่แนบรายชื่อผู้เรียน</p>
            @endif
        </x-portal-detail-card>
        @if(in_array($role, ['officer', 'approver'], true) && $record['requires_student_roster'])
        <section class="portal-card student-roster{{ $role === 'officer' && ! $record['has_student_roster'] ? ' student-roster--empty' : '' }}" id="student-roster">
            <div class="student-roster__heading">
                <div>
                    <h3>รายชื่อผู้เรียน</h3>
                    @if($role === 'approver' || $record['student_roster_reopen_requested'] || $record['student_roster_needs_officer_attention'] || $record['student_roster_acknowledged'])
                    <p>@if($role === 'approver'){{ $record['has_student_roster'] ? 'รายชื่อผู้เรียนที่แนบมากับคำร้อง' : 'ยังไม่แนบรายชื่อผู้เรียน' }}@elseif($record['student_roster_reopen_requested'])ผู้ยื่นคำร้องขอแก้ไขรายชื่อ กรุณาตรวจสอบคำขอ@elseif($record['student_roster_needs_officer_attention'])แนบรายชื่อแล้ว กรุณาตรวจสอบและรับทราบ@elseif($record['student_roster_acknowledged'])รับทราบรายชื่อแล้ว สามารถเปิดให้ผู้ยื่นแก้ไขได้เมื่อจำเป็น@endif</p>
                    @endif
                </div>
                <span class="roster-status {{ $record['student_roster_reopen_requested'] || $record['student_roster_needs_officer_attention'] ? 'roster-status--pending' : ($record['student_roster_acknowledged'] ? 'roster-status--complete' : 'roster-status--missing') }}">@if($record['student_roster_reopen_requested'])ขอแก้ไข@elseif($record['student_roster_needs_officer_attention']){{ $record['student_roster_is_old_file'] ? 'ไฟล์เก่า' : ($record['student_roster_is_update'] ? 'อัปเดตใหม่' : 'ไฟล์ใหม่') }}@elseif($record['student_roster_acknowledged'])รับทราบแล้ว@else ยังไม่แนบ@endif</span>
            </div>
            @if($record['has_student_roster'])
            <div class="document-row">
                <x-portal-icon name="file-text" />
                <span class="document-row__name">{{ $record['student_roster_name'] }}<small class="roster-file-meta">เวอร์ชัน {{ $record['student_roster_version_count'] }} • อัปโหลด {{ $record['student_roster_uploaded_at'] }}</small></span>
                <x-portal-button :href="route('requests.attachment', [$record['id'], 'roster'])" variant="secondary" class="document-row__download" :aria-label="'ดาวน์โหลดไฟล์รายชื่อผู้เรียน '.$record['student_roster_name']"><x-portal-icon name="download" /><span class="document-row__download-label">ดาวน์โหลด</span></x-portal-button>
            </div>
            @if($role === 'officer')
            <div class="roster-review-actions">
                @if($record['student_roster_needs_officer_attention'])<x-portal-button data-open-dialog="acknowledge-roster-dialog">รับทราบรายชื่อแล้ว</x-portal-button>
                @elseif($record['student_roster_acknowledged'])<x-portal-button :variant="$record['student_roster_reopen_requested'] ? 'primary' : 'secondary'" data-open-dialog="reopen-roster-dialog">เปิดให้แก้ไขรายชื่อ</x-portal-button>@endif
            </div>
            @endif
            @if($record['student_roster_version_count'] > 1)
            <details class="roster-version-history">
                <summary>ประวัติรายชื่อผู้เรียน ({{ $record['student_roster_version_count'] }} เวอร์ชัน)</summary>
                @foreach($record['student_roster_versions'] as $version)
                <div class="roster-version-row"><span>เวอร์ชัน {{ $version['version'] }} — {{ $version['name'] }}<small>{{ $version['uploaded_at'] }}</small></span><a href="{{ route('requests.attachment', ['id' => $record['id'], 'kind' => 'roster', 'document' => $version['document_id']]) }}">ดาวน์โหลด</a></div>
                @endforeach
            </details>
            @endif
            @endif
        </section>
        @endif
        @if($role === 'officer' && ($record['dean_decision'] ?? null) === 'APPROVED')
        <x-portal-detail-card title="ข้อมูลการอนุมัติจากผู้รับรอง" class="dean-approval-card">
            <div class="document-row">
                <x-portal-icon name="calendar-check" />
                <span class="document-row__name dean-approval-card__summary"><span class="dean-approval-card__approver"><span>ผู้อนุมัติ:</span> <span>@if($deanApprovalTitle !== '')<span>{{ $deanApprovalTitle }}</span> @endif<span class="dean-approval-card__personal-name">{{ $deanApprovalPersonalName }}</span></span></span><br>ตำแหน่ง: {{ $deanApprovalPosition }}<br>วันที่อนุมัติ: {{ $record['dean_decided_date'] ?? '—' }}<br>เวลาที่อนุมัติ: {{ filled($record['dean_decided_time'] ?? null) ? $record['dean_decided_time'].' น.' : '—' }}</span>
            </div>
        </x-portal-detail-card>
        @endif
        @if($isNetworkRequest && (($record['execution_detail'] ?? null) || ($record['assigned_ip_address'] ?? null) || $officerResultFiles->isNotEmpty()))<section class="portal-card attachment-card course-result officer-result-section">
            <div class="officer-result-section__heading"><h3>ผลการดำเนินการ</h3>@if($canEditResult)<x-portal-button variant="secondary" class="detail-card__action course-result__edit" data-open-dialog="edit-result-dialog" aria-label="แก้ไขรายละเอียดและไฟล์ผลการดำเนินการ"><x-portal-icon name="pen-line" /><span class="course-result__edit-label">แก้ไขผล</span></x-portal-button>@endif</div>
            <div class="document-row officer-result-card">
                <div class="officer-result-card__item officer-result-card__detail"><x-portal-icon name="globe-code" /><span class="document-row__name">@if($record['assigned_ip_address'] ?? null)IP Address: {{ $record['assigned_ip_address'] }}<br>@endif รายละเอียด: <span class="execution-detail-text">{{ $record['execution_detail'] ?? '—' }}</span></span></div>
                @foreach($officerResultFiles as $file)<div class="officer-result-card__item officer-result-card__file officer-result-file"><x-portal-icon name="file-text" /><span class="document-row__name">{{ $file['additional_name'] }}</span><x-portal-button :href="route('requests.attachment', ['id' => $record['id'], 'kind' => 'additional', 'document' => $file['document_id']])" variant="secondary" class="document-row__download" :aria-label="'ดาวน์โหลดไฟล์ผลการดำเนินการ '.$file['additional_name']"><x-portal-icon name="download" /><span class="document-row__download-label">ดาวน์โหลด</span></x-portal-button></div>@endforeach
                @if(($record['officer_decision'] ?? null) === 'APPROVED')<div class="officer-result-card__item officer-result-card__approval"><x-portal-icon name="calendar-check" /><span class="document-row__name">ได้รับการอนุมัติโดย: {{ $record['officer_name'] ?? '—' }}<br>ตำแหน่ง: {{ filled($record['officer_position'] ?? null) ? $record['officer_position'] : '—' }}<br>วันที่อนุมัติ: {{ $record['officer_reviewed_date'] ?? $record['officer_reviewed_at'] ?? '—' }}<br>เวลาที่อนุมัติ: {{ filled($record['officer_reviewed_time'] ?? null) ? $record['officer_reviewed_time'].' น.' : '—' }}</span></div>@endif
            </div>
        </section>@endif
        @if(!$isNetworkRequest && !$isWebsiteRequest && !$isWebsiteContactChangeRequest && !$isWebsiteStorageRequest && !$isEmeetingRequest && (($record['course_id'] ?? null) || ($record['execution_detail'] ?? null)))<section class="portal-card attachment-card course-result officer-result-section">
            <div class="officer-result-section__heading"><h3>ผลการสร้างรายวิชา</h3>@if($canEditResult)<x-portal-button variant="secondary" class="detail-card__action course-result__edit" data-open-dialog="edit-result-dialog" aria-label="แก้ไขผลการสร้างรายวิชา"><x-portal-icon name="pen-line" /><span class="course-result__edit-label">แก้ไขผล</span></x-portal-button>@endif</div>
            <div class="document-row execution-detail-row"><x-portal-icon name="globe-code" /><span class="document-row__name">Course ID: @if($record['course_id'] ?? null)<a class="course-link" href="{{ rtrim(config('course-workflow.moodle_url'), '/').'/course/view.php?id='.rawurlencode($record['course_id']) }}" target="_blank" rel="noopener noreferrer" aria-label="เปิด Course ID {{ $record['course_id'] }} ใน SWU Moodle Academy (แท็บใหม่)">{{ $record['course_id'] }}</a>@else<span class="muted">—</span>@endif<br>รายละเอียดการดำเนินการ: <span class="execution-detail-text">{{ $record['execution_detail'] ?? '—' }}</span></span></div>
        </section>@endif
        @if($isWebsiteRequest && ($record['allocated_domain'] ?? null))<section class="portal-card attachment-card course-result officer-result-section">
            <div class="officer-result-section__heading"><h3>ผลการดำเนินการ</h3>@if($canEditResult)<x-portal-button variant="secondary" class="detail-card__action course-result__edit" data-open-dialog="edit-result-dialog" aria-label="แก้ไขผลการดำเนินการ"><x-portal-icon name="pen-line" /><span class="course-result__edit-label">แก้ไขผล</span></x-portal-button>@endif</div>
            <div class="document-row"><x-portal-icon name="globe-code" /><span class="document-row__name">ข้อมูลการจัดสรรพื้นที่เว็บไซต์: <span class="allocated-domain-text">{{ $record['allocated_domain'] }}</span></span></div>
        </section>@endif
        @if($isWebsiteContactChangeRequest && ($record['execution_detail'] ?? null))<section class="portal-card attachment-card course-result officer-result-section">
            <div class="officer-result-section__heading"><h3>ผลการดำเนินการ</h3>@if($canEditResult)<x-portal-button variant="secondary" class="detail-card__action course-result__edit" data-open-dialog="edit-result-dialog" aria-label="แก้ไขผลการดำเนินการ"><x-portal-icon name="pen-line" /><span class="course-result__edit-label">แก้ไขผล</span></x-portal-button>@endif</div>
            <div class="document-row execution-detail-row"><x-portal-icon name="globe-code" /><span class="document-row__name">ข้อมูลการดำเนินการเปลี่ยนผู้ดูแลเว็บไซต์: <span class="execution-detail-text">{{ $record['execution_detail'] }}</span></span></div>
        </section>@endif
        @if($isWebsiteStorageRequest && (($record['execution_detail'] ?? null) || ($record['granted_space_gb'] ?? null)))<section class="portal-card attachment-card course-result officer-result-section">
            <div class="officer-result-section__heading"><h3>ผลการดำเนินการ</h3>@if($canEditResult)<x-portal-button variant="secondary" class="detail-card__action course-result__edit" data-open-dialog="edit-result-dialog" aria-label="แก้ไขผลการดำเนินการ"><x-portal-icon name="pen-line" /><span class="course-result__edit-label">แก้ไขผล</span></x-portal-button>@endif</div>
            <div class="document-row execution-detail-row"><x-portal-icon name="globe-code" /><span class="document-row__name">พื้นที่เว็บไซต์ที่เพิ่มให้: 1 GB<br>ข้อมูลการดำเนินการเพิ่มพื้นที่เว็บไซต์: <span class="execution-detail-text">{{ $record['execution_detail'] ?? '—' }}</span></span></div>
        </section>@endif
        @if($isEmeetingRequest && ($record['execution_detail'] ?? null))<section class="portal-card attachment-card course-result officer-result-section">
            <div class="officer-result-section__heading"><h3>ผลการดำเนินการ</h3>@if($canEditResult)<x-portal-button variant="secondary" class="detail-card__action course-result__edit" data-open-dialog="edit-result-dialog" aria-label="แก้ไขผลการดำเนินการ"><x-portal-icon name="pen-line" /><span class="course-result__edit-label">แก้ไขผล</span></x-portal-button>@endif</div>
            <div class="document-row execution-detail-row"><x-portal-icon name="globe-code" /><span class="document-row__name">ข้อมูลการดำเนินการกำหนดหรือเปลี่ยนสิทธิ์ผู้ดูแลกรอบการประชุม: <span class="execution-detail-text">{{ $record['execution_detail'] }}</span></span></div>
        </section>@endif
        @if($canReview || $canApprove)
        <section class="portal-card review-card">
            <h3>{{ $canReview ? 'ผลการตรวจสอบ' : 'ผลการพิจารณา' }}</h3>
            @if($canReview)
            <fieldset class="radio-fieldset">
                <legend>สถานะผลการตรวจสอบ</legend>
                <div class="radio-options"><label><input type="radio" name="review_choice" value="pass">อนุมัติ</label><label><input type="radio" name="review_choice" value="reject">ไม่อนุมัติ</label></div>
            </fieldset>
            <x-portal-button data-review-submit disabled>กรุณาเลือกผลการตรวจสอบ</x-portal-button>
            @else
            <p class="muted">สถานะผลการตรวจสอบ</p>
            <p class="review-passed"><x-portal-icon name="clipboard-check" />ข้อมูลถูกต้องครบถ้วน โดย: {{ $record['officer_name'] ?? '—' }}</p>
            <x-portal-button data-open-dialog="approve-dialog">อนุมัติการสร้างรายวิชา</x-portal-button>
            <x-portal-button variant="danger-outline" data-open-dialog="reject-dialog">ไม่อนุมัติการสร้างรายวิชา</x-portal-button>
            @endif
        </section>
        @endif

    </main>
    @if($canEditResult)
    <x-portal-modal id="edit-result-dialog" title="แก้ไขผลการดำเนินการ" :auto-open="$errors->hasAny(['course_id', 'allocated_domain', 'execution_detail', 'assigned_ip_address', 'granted_space_gb', 'result_file', 'notify_requester'])">
        <form action="{{ route('officer.result.update', $record['id']) }}" method="post" enctype="multipart/form-data" data-edit-result-form data-portal-ajax-action>@csrf
            <div data-edit-result-entry>
            @if($isWebsiteRequest)
            <label class="form-label" for="edit-result-allocated-domain">ข้อมูลการจัดสรรพื้นที่เว็บไซต์<span class="required-indicator" aria-hidden="true">*</span>
                <textarea id="edit-result-allocated-domain" name="allocated_domain" class="form-field form-field--textarea @error('allocated_domain') form-field--error @enderror" rows="4" maxlength="5000" required>{{ old('allocated_domain', $record['allocated_domain'] ?? '') }}</textarea>
                @error('allocated_domain')<span class="field-error" role="alert">{{ $message }}</span>@enderror
            </label>
            @elseif($isWebsiteContactChangeRequest)
            <label class="form-label" for="edit-result-execution-detail">ข้อมูลการดำเนินการเปลี่ยนผู้ดูแลเว็บไซต์<span class="required-indicator" aria-hidden="true">*</span>
                <textarea id="edit-result-execution-detail" name="execution_detail" class="form-field form-field--textarea @error('execution_detail') form-field--error @enderror" rows="4" maxlength="5000" required>{{ old('execution_detail', $record['execution_detail'] ?? '') }}</textarea>
                @error('execution_detail')<span class="field-error" role="alert">{{ $message }}</span>@enderror
            </label>
            @elseif($isWebsiteStorageRequest)
            <label class="form-label" for="edit-result-execution-detail">ข้อมูลการดำเนินการเพิ่มพื้นที่เว็บไซต์<span class="required-indicator" aria-hidden="true">*</span>
                <textarea id="edit-result-execution-detail" name="execution_detail" class="form-field form-field--textarea @error('execution_detail') form-field--error @enderror" rows="4" maxlength="5000" required>{{ old('execution_detail', $record['execution_detail'] ?? '') }}</textarea>
                @error('execution_detail')<span class="field-error" role="alert">{{ $message }}</span>@enderror
            </label>
            <x-portal-field name="granted_space_gb" id="edit-result-granted-space" label="พื้นที่เว็บไซต์ที่เพิ่มให้ (GB)" type="number" value="1" class="form-field--display-only" disabled title="พื้นที่ถูกกำหนดไว้ที่ 1 GB ไม่สามารถแก้ไขได้" />
            @elseif($isEmeetingRequest)
            <label class="form-label" for="edit-result-execution-detail">ข้อมูลการดำเนินการกำหนดหรือเปลี่ยนสิทธิ์ผู้ดูแลกรอบการประชุม<span class="required-indicator" aria-hidden="true">*</span>
                <textarea id="edit-result-execution-detail" name="execution_detail" class="form-field form-field--textarea @error('execution_detail') form-field--error @enderror" rows="4" maxlength="5000" required>{{ old('execution_detail', $record['execution_detail'] ?? '') }}</textarea>
                @error('execution_detail')<span class="field-error" role="alert">{{ $message }}</span>@enderror
            </label>
            @elseif($isNetworkRequest)
            <label class="form-label" for="edit-result-execution-detail">รายละเอียดผลการดำเนินการ<span class="required-indicator" aria-hidden="true">*</span>
                <textarea id="edit-result-execution-detail" name="execution_detail" class="form-field form-field--textarea @error('execution_detail') form-field--error @enderror" rows="4" maxlength="5000" required>{{ old('execution_detail', $record['execution_detail'] ?? '') }}</textarea>
                @error('execution_detail')<span class="field-error" role="alert">{{ $message }}</span>@enderror
            </label>
            @if($networkNeedsAssignedIp)
                <x-portal-field name="assigned_ip_address" id="edit-result-assigned-ip" label="IP Address ที่จัดสรร" :value="old('assigned_ip_address', $record['assigned_ip_address'] ?? '')" :required="true" placeholder="เช่น 10.0.0.10" />
            @endif
            @if($networkNeedsResultFile)
                @foreach($officerResultFiles as $file)
                <div class="document-row officer-result-file officer-result-file--current"><x-portal-icon name="file-text" /><span class="document-row__name">ไฟล์ผลปัจจุบัน: {{ $file['additional_name'] }}</span></div>
                @endforeach
                <div class="form-label"><x-portal-upload name="result_file" id="edit-officer-result-file" accept=".xlsx,.csv" :compact="true" compact-label="เลือกไฟล์ผลใหม่ (.xlsx หรือ .csv)" /></div>
                @error('result_file')<span class="field-error" role="alert">{{ $message }}</span>@enderror
            @endif
            @else
            <x-portal-field name="course_id" id="edit-result-course-id" label="Course ID" type="number" :value="old('course_id', $record['course_id'] ?? '')" :required="true" min="1" step="1" inputmode="numeric" />
            <label class="form-label" for="edit-result-execution-detail">รายละเอียดการดำเนินการ (ถ้ามี)
                <textarea id="edit-result-execution-detail" name="execution_detail" class="form-field form-field--textarea @error('execution_detail') form-field--error @enderror" rows="4" maxlength="5000" placeholder="ระบุรายละเอียดที่ต้องการแจ้งให้ผู้ยื่นคำร้องทราบ">{{ old('execution_detail', $record['execution_detail'] ?? '') }}</textarea>
                @error('execution_detail')<span class="field-error" role="alert">{{ $message }}</span>@enderror
            </label>
            @endif
            <label class="result-notification-option">
                <input type="checkbox" name="notify_requester" value="1" @checked(old('notify_requester'))>
                <span><strong>ส่งอีเมลแจ้งเตือนผู้ยื่นคำร้อง</strong><small>แจ้งว่าผลการดำเนินการถูกแก้ไขและให้กลับมาตรวจสอบรายละเอียดอีกครั้ง</small></span>
            </label>
            <div class="modal-actions"><x-portal-button type="button" variant="secondary" data-edit-result-cancel>ยกเลิก</x-portal-button><x-portal-button type="button" data-edit-result-save>บันทึกการแก้ไข</x-portal-button></div>
            </div>
            <div data-edit-result-confirm hidden>
                <p class="confirmation-message" data-edit-result-confirm-message></p>
                <div class="modal-actions"><x-portal-button type="button" variant="secondary" data-edit-result-confirm-back>กลับไปแก้ไข</x-portal-button><x-portal-button type="button" data-edit-result-confirm-action></x-portal-button></div>
            </div>
        </form>
    </x-portal-modal>
    @endif
    @if($role === 'officer' && $record['has_student_roster'] && $record['student_roster_needs_officer_attention'])
    <x-portal-modal id="acknowledge-roster-dialog" title="ยืนยันการรับทราบรายชื่อ">
        <p class="confirmation-message">คุณตรวจสอบรายชื่อผู้เรียน<br class="roster-confirmation__mobile-break">เวอร์ชันล่าสุดแล้วใช่หรือไม่?<br>เมื่อยืนยัน ระบบจะล็อกไม่ให้ผู้ยื่นคำร้องแก้ไขไฟล์</p>
        <form action="{{ route('officer.student-roster.acknowledge', $record['id']) }}" method="post" data-portal-ajax-action>@csrf<div class="modal-actions"><x-portal-button variant="secondary" data-close-dialog>ยกเลิก</x-portal-button><x-portal-button type="submit">ยืนยันรับทราบ</x-portal-button></div></form>
    </x-portal-modal>
    @elseif($role === 'officer' && $record['has_student_roster'] && $record['student_roster_acknowledged'])
    <x-portal-modal id="reopen-roster-dialog" title="ตรวจสอบคำขอแก้ไขรายชื่อ">
        <p class="confirmation-message">ต้องการอนุญาตให้ผู้ยื่นคำร้องอัปโหลดรายชื่อเวอร์ชันใหม่ใช่หรือไม่?<br>ระบบจะแจ้งผู้ยื่นคำร้องให้ทราบ</p>
        <form action="{{ route('officer.student-roster.reopen', $record['id']) }}" method="post" data-portal-ajax-action>@csrf<div class="modal-actions"><x-portal-button variant="secondary" data-close-dialog>ยกเลิก</x-portal-button><x-portal-button type="submit">อนุญาตให้อัปโหลดใหม่</x-portal-button></div></form>
    </x-portal-modal>
    @endif
    @if($canReview)
    <x-portal-modal id="review-dialog" title="ยืนยันอนุมัติคำร้อง">
        <form action="{{ route('officer.review', $record['id']) }}" method="post" enctype="multipart/form-data" data-officer-approval-form data-portal-ajax-action data-success-redirect="{{ route('officer.reviews') }}">@csrf<input type="hidden" name="decision" value="pass">
            <div data-officer-approval-entry>
                @if($isWebsiteRequest)
                <label class="form-label" for="officer-allocated-domain">ข้อมูลการจัดสรรพื้นที่เว็บไซต์<span class="required-indicator" aria-hidden="true">*</span>
                    <textarea id="officer-allocated-domain" name="allocated_domain" class="form-field form-field--textarea @error('allocated_domain') form-field--error @enderror" rows="4" placeholder="ระบุโดเมนและข้อมูลอื่น ๆ ที่เกี่ยวข้อง" required>{{ old('allocated_domain') }}</textarea>
                    @error('allocated_domain')<span class="field-error" role="alert" style="position: absolute; bottom: 0; left: 0; color: var(--portal-red); font-size: 13px; line-height: 1;">{{ $message }}</span>@enderror
                </label>
                @elseif($isWebsiteContactChangeRequest)
                <label class="form-label" for="officer-execution-detail">ข้อมูลการดำเนินการเปลี่ยนผู้ดูแลเว็บไซต์<span class="required-indicator" aria-hidden="true">*</span>
                    <textarea id="officer-execution-detail" name="execution_detail" class="form-field form-field--textarea @error('execution_detail') form-field--error @enderror" rows="4" maxlength="5000" placeholder="ระบุรายละเอียดการดำเนินการที่เสร็จสิ้นแล้ว" required data-officer-execution-detail>{{ old('execution_detail') }}</textarea>
                    @error('execution_detail')<span class="field-error" role="alert" style="position: absolute; bottom: 0; left: 0; color: var(--portal-red); font-size: 13px; line-height: 1;">{{ $message }}</span>@enderror
                </label>
                @elseif($isWebsiteStorageRequest)
                <label class="form-label" for="officer-execution-detail">ข้อมูลการดำเนินการเพิ่มพื้นที่เว็บไซต์<span class="required-indicator" aria-hidden="true">*</span>
                    <textarea id="officer-execution-detail" name="execution_detail" class="form-field form-field--textarea @error('execution_detail') form-field--error @enderror" rows="4" maxlength="5000" placeholder="ระบุรายละเอียดการดำเนินการที่เสร็จสิ้นแล้ว" required data-officer-execution-detail>{{ old('execution_detail') }}</textarea>
                    @error('execution_detail')<span class="field-error" role="alert" style="position: absolute; bottom: 0; left: 0; color: var(--portal-red); font-size: 13px; line-height: 1;">{{ $message }}</span>@enderror
                </label>
                <x-portal-field name="granted_space_gb" id="officer-granted-space" label="พื้นที่เว็บไซต์ที่เพิ่มให้ (GB)" type="number" value="1" class="form-field--display-only" disabled title="พื้นที่ถูกกำหนดไว้ที่ 1 GB ไม่สามารถแก้ไขได้" />
                @elseif($isEmeetingRequest)
                <label class="form-label" for="officer-execution-detail">ข้อมูลการดำเนินการกำหนดหรือเปลี่ยนสิทธิ์ผู้ดูแลกรอบการประชุม<span class="required-indicator" aria-hidden="true">*</span>
                    <textarea id="officer-execution-detail" name="execution_detail" class="form-field form-field--textarea @error('execution_detail') form-field--error @enderror" rows="4" maxlength="5000" placeholder="ระบุรายละเอียดการดำเนินการที่เสร็จสิ้นแล้ว" required data-officer-execution-detail>{{ old('execution_detail') }}</textarea>
                    @error('execution_detail')<span class="field-error" role="alert" style="position: absolute; bottom: 0; left: 0; color: var(--portal-red); font-size: 13px; line-height: 1;">{{ $message }}</span>@enderror
                </label>
                @elseif($isNetworkRequest)
                <label class="form-label" for="officer-execution-detail">รายละเอียดผลการดำเนินการ<span class="required-indicator" aria-hidden="true">*</span>
                    <textarea id="officer-execution-detail" name="execution_detail" class="form-field form-field--textarea @error('execution_detail') form-field--error @enderror" rows="4" maxlength="5000" placeholder="ระบุรายละเอียดที่ต้องการแจ้งให้ผู้ยื่นคำร้องทราบ" required data-officer-execution-detail>{{ old('execution_detail') }}</textarea>
                    @error('execution_detail')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>
                @if($networkNeedsAssignedIp)
                    <x-portal-field name="assigned_ip_address" id="officer-assigned-ip" label="IP Address ที่จัดสรร" :value="old('assigned_ip_address')" :required="true" placeholder="เช่น 10.0.0.10" />
                @endif
                @if($networkNeedsResultFile)
                    <div class="form-label"><x-portal-upload name="result_file" id="officer-result-file" accept=".xlsx,.csv" :compact="true" compact-label="แนบไฟล์ส่งกลับ (.xlsx หรือ .csv)" :required="true" /></div>
                    @error('result_file')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                @endif
                @else
                <x-portal-field name="course_id" id="officer-course-id" label="Course ID" type="number" :value="old('course_id')" placeholder="เช่น 6674" :required="true" min="1" step="1" inputmode="numeric" />
                <label class="form-label" for="officer-execution-detail">รายละเอียดการดำเนินการ (ถ้ามี)
                    <textarea id="officer-execution-detail" name="execution_detail" class="form-field form-field--textarea @error('execution_detail') form-field--error @enderror" rows="4" maxlength="5000" placeholder="ระบุรายละเอียดที่ต้องการแจ้งให้ผู้ยื่นคำร้องทราบ" data-officer-execution-detail>{{ old('execution_detail') }}</textarea>
                    @error('execution_detail')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>
                @endif
                <div class="modal-actions"><x-portal-button variant="secondary" data-officer-approval-cancel>ยกเลิก</x-portal-button><x-portal-button data-officer-approval-send>{{ $isWebsiteRequest ? 'อนุมัติและบันทึกโดเมน' : (($isWebsiteContactChangeRequest || $isWebsiteStorageRequest || $isEmeetingRequest || $isNetworkRequest) ? 'อนุมัติและบันทึกข้อมูลการดำเนินการ' : 'อนุมัติและบันทึกผลการดำเนินการ') }}</x-portal-button></div>
            </div>
            <div data-officer-approval-confirm hidden>
                <p class="confirmation-message" data-officer-approval-confirm-message></p>
                <div class="modal-actions">
                    <x-portal-button variant="plain" data-officer-approval-confirm-back>ย้อนกลับ</x-portal-button>
                    <x-portal-button data-officer-approval-confirm-action></x-portal-button>
                </div>
            </div>
        </form>
    </x-portal-modal>
    <x-portal-modal id="officer-reject-dialog" title="ระบุเหตุผลที่ไม่อนุมัติ">
        <form action="{{ route('officer.review', $record['id']) }}" method="post" id="officer-reject-form" data-portal-ajax-action data-success-redirect="{{ route('officer.reviews') }}">@csrf<input type="hidden" name="decision" value="reject">
            <div data-officer-reject-entry>
                <label class="form-label" for="officer-reject-reason">เหตุผลที่ไม่อนุมัติ (ส่งให้ผู้ยื่นคำร้อง)<textarea id="officer-reject-reason" name="reason" class="form-field form-field--textarea" required maxlength="3000">{{ old('reason') }}</textarea></label>
                <div class="modal-actions"><x-portal-button type="button" variant="secondary" data-officer-reject-cancel>ยกเลิก</x-portal-button><x-portal-button type="button" variant="danger" data-officer-reject-send>ไม่อนุมัติ</x-portal-button></div>
            </div>
            <div data-officer-reject-confirm hidden>
                <p class="confirmation-message" data-officer-reject-confirm-message></p>
                <div class="modal-actions">
                    <x-portal-button type="button" variant="plain" data-officer-reject-confirm-back>ย้อนกลับ</x-portal-button>
                    <x-portal-button type="button" data-officer-reject-confirm-action></x-portal-button>
                </div>
            </div>
        </form>
    </x-portal-modal>
    @endif
    @if($canApprove)
    <x-portal-modal id="approve-dialog" title="ยืนยันการอนุมัติ">
        <form action="{{ route('approver.approve', $record['id']) }}" method="post" enctype="multipart/form-data" data-signature-context="approve">@csrf<input type="hidden" name="decision" value="approve">
            <div data-signature-entry>
                <p class="confirmation-message confirmation-message--left">วาดลายเซ็นด้านล่าง หรืออัปโหลดลายเซ็น <span class="signature-file-hint__mobile-line">(ไฟล์ภาพพื้นหลังใส .png)</span></p>
                <div class="signature-pad" data-signature-pad>
                    <div class="signature-pad__heading">
                        <span>วาดลายเซ็น</span>
                        <button type="button" class="signature-pad__clear" data-signature-clear disabled>ล้างลายเซ็น</button>
                    </div>
                    <canvas class="signature-pad__canvas" width="1200" height="300" data-signature-canvas aria-label="พื้นที่วาดลายเซ็น ใช้เมาส์หรือปลายนิ้วในการวาด"></canvas>
                    <p class="signature-pad__hint" data-signature-status aria-live="polite">ใช้เมาส์หรือปลายนิ้ววาดภายในกรอบ</p>
                </div>
                <div class="signature-divider"><span>หรืออัปโหลดไฟล์</span></div>
                <x-portal-upload name="signature_file" id="approver-signature" accept=".png,.jpeg,.jpg" :compact="true" compact-label="อัปโหลดลายเซ็น" :required="true" />
                <div class="modal-actions"><x-portal-button variant="secondary" data-signature-cancel>ยกเลิก</x-portal-button><x-portal-button data-signature-send>ยืนยันอนุมัติ</x-portal-button></div>
            </div>
            <div data-signature-confirm hidden>
                <p class="confirmation-message" data-signature-confirm-message></p>
                <div class="modal-actions">
                    <x-portal-button variant="plain" data-signature-confirm-back>ย้อนกลับ</x-portal-button>
                    <x-portal-button data-signature-confirm-action></x-portal-button>
                </div>
            </div>
        </form>
    </x-portal-modal>
    <x-portal-modal id="reject-dialog" title="ยืนยันไม่อนุมัติการสร้างรายวิชา">
        <form action="{{ route('approver.approve', $record['id']) }}" method="post" enctype="multipart/form-data" data-signature-context="reject">@csrf<input type="hidden" name="decision" value="reject">
            <div data-signature-entry>
                <label class="form-label" for="reject-reason">เหตุผลที่ไม่อนุมัติ (ส่งให้ผู้ยื่นคำร้อง)<textarea id="reject-reason" name="reason" class="form-field form-field--textarea" required maxlength="3000">{{ old('reason') }}</textarea></label>
                <p class="confirmation-message confirmation-message--left">วาดลายเซ็นด้านล่าง หรืออัปโหลดลายเซ็น <span class="signature-file-hint__mobile-line">(ไฟล์ภาพพื้นหลังใส .png)</span></p>
                <div class="signature-pad" data-signature-pad>
                    <div class="signature-pad__heading">
                        <span>วาดลายเซ็น</span>
                        <button type="button" class="signature-pad__clear" data-signature-clear disabled>ล้างลายเซ็น</button>
                    </div>
                    <canvas class="signature-pad__canvas" width="1200" height="300" data-signature-canvas aria-label="พื้นที่วาดลายเซ็น ใช้เมาส์หรือปลายนิ้วในการวาด"></canvas>
                    <p class="signature-pad__hint" data-signature-status aria-live="polite">ใช้เมาส์หรือปลายนิ้ววาดภายในกรอบ</p>
                </div>
                <div class="signature-divider"><span>หรืออัปโหลดไฟล์</span></div>
                <x-portal-upload name="signature_file" id="approver-reject-signature" accept=".png,.jpeg,.jpg" :compact="true" compact-label="อัปโหลดลายเซ็น" :required="true" />
                <div class="modal-actions"><x-portal-button variant="secondary" data-signature-cancel>ยกเลิก</x-portal-button><x-portal-button variant="danger" data-signature-send>ยืนยันไม่อนุมัติ</x-portal-button></div>
            </div>
            <div data-signature-confirm hidden>
                <p class="confirmation-message" data-signature-confirm-message></p>
                <div class="modal-actions">
                    <x-portal-button variant="plain" data-signature-confirm-back>ย้อนกลับ</x-portal-button>
                    <x-portal-button variant="danger" data-signature-confirm-action></x-portal-button>
                </div>
            </div>
        </form>
    </x-portal-modal>
    @endif
</x-portal-layout>
