@props(['step', 'steps', 'data' => [], 'studentRosterSelector' => false, 'studentRosterEnabled' => null, 'rosterFieldName' => 'student_roster_file', 'rosterLabel' => 'ใช้เป็นรายชื่อผู้เรียน', 'showUpload' => true, 'templateDownloadUrl' => null, 'templateDownloadFilename' => null, 'templateInstruction' => 'กรุณาดาวน์โหลด Template และกรอกข้อมูลรายชื่อให้ครบถ้วนก่อนแนบไฟล์', 'templateInstructionNote' => null, 'templateAriaLabel' => 'ดาวน์โหลด Template รายชื่อ', 'templateDownloadLabel' => 'ดาวน์โหลด Template รายชื่อ', 'templateDownloadLabelSuffix' => null, 'templateDescription' => 'สำหรับกรอกข้อมูลรายชื่อผู้ขอบัญชี Internet ID'])
<aside class="stepper">
    <h2 class="stepper__title">ขั้นตอนการกรอกข้อมูล</h2>
    <ol class="stepper__list">
        @foreach($steps as $number => $label)
        <li class="stepper__item {{ $number < $step ? 'is-complete' : ($number === $step ? 'is-current' : '') }}" @if($number===$step) aria-current="step" @endif>
            <span class="stepper__number">@if($number
                < $step)<x-portal-icon name="check" />@else{{ $number }}@endif
            </span>
            <span class="stepper__text">{{ $label }}</span>
        </li>
        @endforeach
    </ol>
    @if($showUpload || isset($upload) || $templateDownloadUrl)
    <section class="stepper-upload">
        <h3><x-portal-icon name="paperclip" />เอกสารเพิ่มเติม</h3>
        @if($templateDownloadUrl)
            <p class="stepper-template__instruction">
                {{ $templateInstruction }}
                @isset($templateInstructionNote)
                    <br>{{ $templateInstructionNote }}
                @endisset
            </p>
            <section class="stepper-template" aria-label="{{ $templateAriaLabel }}">
                <a class="stepper-template__download" href="{{ $templateDownloadUrl }}" download="{{ $templateDownloadFilename }}">
                    <x-portal-icon name="file-down" />
                    <span>
                        <strong>{{ $templateDownloadLabel }}@if($templateDownloadLabelSuffix) <span class="stepper-template__responsive-label-suffix">{{ $templateDownloadLabelSuffix }}</span>@endif</strong>
                        <small>{{ $templateDescription }}</small>
                    </span>
                </a>
            </section>
        @endif
        @if($showUpload || isset($upload))
            @if(isset($upload))
                {{ $upload }}
            @else
                <x-portal-multi-upload name="additional_documents" id="additional-documents" form="course-form" :files="$data['additional_files'] ?? []" :max-files="5" :student-roster-selector="$studentRosterSelector" :student-roster-enabled="$studentRosterEnabled ?? (($data['enrollment'] ?? null) === 'ผู้ดูแลระบบนำเข้ารายชื่อ')" :roster-field-name="$rosterFieldName" :roster-label="$rosterLabel" />
            @endif
        @endif
    </section>
    @endif
</aside>
