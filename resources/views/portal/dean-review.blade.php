<x-portal-layout title="พิจารณารับรองคำร้อง" tab-title="Dean Review" :login="true">
    <main class="portal-main dean-review-page">
        <section class="portal-card dean-review-card">
            <div class="dean-review-card__brand">
                <img src="{{ asset('img/logo.png') }}" alt="มหาวิทยาลัยศรีนครินทรวิโรฒ">
                @if(($record['form_type_code'] ?? null) === 'CC-CN-02')
                    <span class="dean-review-card__internet-id-title" aria-label="ขอบัญชีผู้ใช้งานอินเทอร์เน็ต (Internet ID)">
                        <span>ขอบัญชีผู้ใช้งานอินเทอร์เน็ต</span>
                        <span class="dean-review-card__internet-id-line">(Internet ID)</span>
                    </span>
                @else
                    <span>{{ match ($record['form_type_code'] ?? 'CC-ITED-06') { 'CC-ITED-01' => 'ขอใช้พื้นที่สำหรับจัดทำเว็บไซต์', 'CC-ITED-02' => 'ขอเปลี่ยนแปลงผู้ดูแลเว็บไซต์', 'CC-ITED-04' => 'ขอเพิ่มพื้นที่บนเว็บไซต์', 'CC-ITED-05' => 'ขอสิทธิ์ผู้ดูแลกรอบการประชุม SWU e-Meeting', 'CC-CN-03' => 'ขอใช้งาน Group mail', 'CC-CN-04' => 'ขอเปลี่ยนแปลง Group mail', 'CC-CN-05' => 'ขอ IP Address สำหรับอุปกรณ์ไอที', 'CC-CN-06' => 'ขอ IP Address สำหรับเครื่องแม่ข่าย', default => 'SWU Moodle Academy' } }}</span>
                @endif
            </div>
            @if($linkInvalidated)
                <div class="dean-review-result" role="status">
                    <h1>ลิงก์นี้ถูกยกเลิกแล้ว</h1>
                    <p>กรุณาใช้ลิงก์จากอีเมลฉบับล่าสุด</p>
                </div>
            @elseif($alreadyProcessed)
                <div class="dean-review-result" role="status">
                    <h1>คำร้องได้รับการดำเนินการแล้ว</h1>
                    <p>ไม่สามารถเปลี่ยนผลผ่านลิงก์นี้ได้อีก</p>
                </div>
            @else
                <h1>รายละเอียดคำร้องเพื่อ <span class="dean-review-card__decision-title-line">พิจารณารับรอง</span></h1>
                <p class="muted">กรุณาตรวจสอบข้อมูลและเลือกผลการรับรอง ระบบจะบันทึกผลและแจ้งผู้เกี่ยวข้องโดยอัตโนมัติ</p>
                <div class="dean-review-card__request-number">เลขที่คำร้อง: <strong>{{ $courseRequest->request_no }}</strong></div>

                <div class="dean-review-card__details">
                    <x-request-data :record="$record" variant="dean-review" :show-requester-unit="false" :split-target-unit="true" />
                </div>

                @if(!empty($record['additional_files']) || (($record['has_student_roster'] ?? false) && $studentRosterUrl))
                <section class="dean-review-attachments" aria-labelledby="dean-review-attachments-heading">
                    <h2 id="dean-review-attachments-heading">เอกสารแนบเพื่อตรวจสอบ</h2>
                    @foreach($record['additional_files'] ?? [] as $file)
                        <div class="document-row">
                            <x-portal-icon name="file-text" />
                            <span class="document-row__name">{{ $file['additional_name'] }}</span>
                            <x-portal-button :href="$additionalDocumentUrls[$file['document_id']]" variant="secondary" class="document-row__download" :aria-label="'ดาวน์โหลดไฟล์ '.$file['additional_name']">
                                <x-portal-icon name="download" />
                                <span class="document-row__download-label">ดาวน์โหลด</span>
                            </x-portal-button>
                        </div>
                    @endforeach
                    @if(($record['has_student_roster'] ?? false) && $studentRosterUrl)
                        <div class="document-row" id="dean-student-roster">
                            <x-portal-icon name="file-text" />
                            <span class="document-row__name">{{ $record['student_roster_name'] }}</span>
                            <x-portal-button :href="$studentRosterUrl" variant="secondary" class="document-row__download" :aria-label="'ดาวน์โหลดไฟล์รายชื่อผู้เรียน '.$record['student_roster_name']">
                                <x-portal-icon name="download" />
                                <span class="document-row__download-label">ดาวน์โหลด</span>
                            </x-portal-button>
                        </div>
                    @endif
                </section>
                @endif

                <div class="modal-actions dean-review-actions">
                    <x-portal-button type="button" data-open-dialog="dean-approve-dialog">รับรองคำร้อง</x-portal-button>
                    <x-portal-button type="button" data-open-dialog="dean-reject-dialog" variant="danger-outline">ไม่รับรอง</x-portal-button>
                </div>
            @endif
        </section>
    </main>
    @if(! $linkInvalidated && ! $alreadyProcessed)
        <x-portal-modal id="dean-approve-dialog" title="ยืนยันการรับรองคำร้อง">
            <p class="confirmation-message">คุณต้องการรับรองคำร้องนี้ใช่หรือไม่?<br>ระบบจะส่งต่อคำร้องให้เจ้าหน้าที่ตรวจสอบ</p>
            <form method="post" action="{{ $decisionUrl }}" data-portal-ajax-action>
                @csrf
                <input type="hidden" name="decision" value="approve">
                <div class="modal-actions">
                    <x-portal-button type="button" variant="secondary" data-close-dialog>ยกเลิก</x-portal-button>
                    <x-portal-button type="submit">ยืนยันรับรองคำร้อง</x-portal-button>
                </div>
            </form>
        </x-portal-modal>
        <x-portal-modal id="dean-reject-dialog" title="ยืนยันไม่รับรองคำร้อง" :auto-open="$errors->has('reason')">
            <form method="post" action="{{ $decisionUrl }}" data-portal-ajax-action>
                @csrf
                <input type="hidden" name="decision" value="reject">
                <div data-dean-reject-entry>
                    <label class="form-label" for="dean-reject-reason">
                        เหตุผลที่ไม่รับรอง (ส่งให้ผู้ยื่นคำร้อง)<span class="required-indicator" aria-hidden="true">*</span>
                        <textarea id="dean-reject-reason" name="reason" class="form-field form-field--textarea @error('reason') form-field--error @enderror" required maxlength="3000">{{ old('reason') }}</textarea>
                        @error('reason')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                    </label>
                    <div class="modal-actions">
                        <x-portal-button type="button" variant="secondary" data-dean-reject-cancel>ยกเลิก</x-portal-button>
                        <x-portal-button type="button" variant="danger" data-dean-reject-send>ยืนยันไม่รับรองคำร้อง</x-portal-button>
                    </div>
                </div>
                <div data-dean-reject-confirm hidden>
                    <p class="confirmation-message" data-dean-reject-confirm-message></p>
                    <div class="modal-actions">
                        <x-portal-button type="button" variant="plain" data-dean-reject-confirm-back>ย้อนกลับ</x-portal-button>
                        <x-portal-button type="button" data-dean-reject-confirm-action></x-portal-button>
                    </div>
                </div>
            </form>
        </x-portal-modal>
    @endif
</x-portal-layout>
