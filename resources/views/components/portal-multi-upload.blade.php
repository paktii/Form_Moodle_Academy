@props(['name', 'id', 'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.csv', 'form' => null, 'files' => [], 'maxFiles' => 5, 'studentRosterSelector' => false, 'studentRosterEnabled' => false, 'rosterFieldName' => 'student_roster_file', 'rosterLabel' => 'ใช้เป็นรายชื่อผู้เรียน', 'multiple' => true, 'nameAsArray' => true, 'required' => false, 'triggerLabel' => 'เพิ่มเอกสาร', 'hint' => null])
<div @class(['multi-upload', 'has-error' => $errors->has($name) || $errors->has($rosterFieldName)]) data-multi-upload data-max-files="{{ $maxFiles }}" data-student-roster-selector="{{ $studentRosterSelector ? 'true' : 'false' }}" data-student-roster-enabled="{{ $studentRosterEnabled ? 'true' : 'false' }}" data-roster-field-name="{{ $rosterFieldName }}" data-roster-label="{{ $rosterLabel }}">
    <input
        type="file"
        id="{{ $id }}"
        name="{{ $name }}{{ $nameAsArray ? '[]' : '' }}"
        accept="{{ $accept }}"
        @if($multiple) multiple @endif
        @required($required)
        @if($form) form="{{ $form }}" @endif
        class="file-upload__input"
        data-multi-upload-input
    >
    <label class="file-upload__label multi-upload__trigger" for="{{ $id }}" data-multi-upload-trigger>
        <x-portal-icon name="upload" />
        <span class="multi-upload__copy">
            <span>{{ $triggerLabel }} หรือลากไฟล์มาวาง@if($required)<span class="required-indicator" aria-hidden="true">*</span>@endif</span>
            <small>{{ $hint ?? ('สูงสุด '.$maxFiles.' ไฟล์ ไฟล์ละไม่เกิน 10 MB') }}</small>
        </span>
    </label>
    <ul class="multi-upload__list" data-multi-upload-list aria-live="polite">@foreach($files as $index => $file)
            @php($isSpreadsheet = in_array(Illuminate\Support\Str::lower(pathinfo((string) ($file['additional_name'] ?? ''), PATHINFO_EXTENSION)), ['xls', 'xlsx', 'csv'], true))
            <li class="multi-upload__item" data-existing-file>
                <span class="multi-upload__filename">{{ $file['additional_name'] }} @if(!empty($file['additional_size']))({{ number_format($file['additional_size'] / 1024 / 1024, 2) }} MB)@endif</span>
                @if($studentRosterSelector && $isSpreadsheet)
                <label class="multi-upload__roster-choice" data-roster-choice @if(! $studentRosterEnabled) hidden @endif><input type="radio" name="{{ $rosterFieldName }}" value="existing:{{ $index }}" @if($form) form="{{ $form }}" @endif @checked(($file['additional_is_student_roster'] ?? false) || ($file['additional_is_network_list'] ?? false))>{{ $rosterLabel }}</label>
                @endif
                <button type="button" class="multi-upload__remove" aria-label="ลบไฟล์ {{ $file['additional_name'] }}" data-remove-existing="{{ $index }}">×</button>
            </li>
        @endforeach</ul>
    <p class="multi-upload__error" data-multi-upload-error data-roster-validation-error="{{ ! $errors->has($name) && $errors->has($rosterFieldName) ? 'true' : 'false' }}" aria-live="assertive">{{ $errors->first($name) ?: $errors->first($rosterFieldName) }}</p>
</div>
