@php
    $step = $step ?? 1;
    $usesDeanReviewStep = in_array($formType, ['CC-CN-02', 'CC-CN-03', 'CC-CN-04', 'CC-CN-05', 'CC-CN-06'], true);
    $steps = $steps ?? [
        1 => 'ข้อมูลส่วนงานและรายละเอียดคำร้อง',
        2 => match ($formType) {
            'CC-CN-02' => 'ผู้ประสานงานและคำรับรอง',
            'CC-CN-03' => 'ข้อมูลผู้ประสานงานและผู้ดูแล (Admin) Group mail และคำรับรอง',
            'CC-CN-04' => 'ข้อมูลผู้ประสานงานและคำรับรอง',
            default => 'ข้อมูลผู้ประสานงาน',
        },
        ...($usesDeanReviewStep ? [3 => 'เลือกผู้รับรองและตรวจสอบเอกสาร'] : []),
    ];
    $data = $data ?? [];
    $value = fn ($key, $default = '') => old($key, $data[$key] ?? $default);
    $minimumServiceStart = now()->toDateString();
    $minimumServiceEnd = now()->addDay()->toDateString();
    $selectedServiceStart = $value('service_starts_on');
    $parsedServiceStart = is_string($selectedServiceStart)
        ? \DateTimeImmutable::createFromFormat('!Y-m-d', $selectedServiceStart)
        : false;
    if ($parsedServiceStart instanceof \DateTimeImmutable) {
        $minimumServiceEnd = $parsedServiceStart->modify('+1 day')->format('Y-m-d');
    }
    $subdepartments = $subdepartments ?? collect();
    $subdepartmentParents = $subdepartmentParents ?? [];
    $deanOptions = $deanOptions ?? [];
    $documentDownloadFilename = $documentDownloadFilename ?? $formType.'.pdf';
    $usesCombinedRequestStep = in_array($formType, ['CC-CN-05', 'CC-CN-06'], true);
    $isCombinedRequestStep = $usesCombinedRequestStep && $step === 1;
    $displayStep = $usesCombinedRequestStep && $step === 3 ? 2 : $step;
    $displaySteps = $usesCombinedRequestStep
        ? [1 => 'กรอกข้อมูลคำร้องและผู้ประสานงาน', 2 => $steps[3]]
        : $steps;
@endphp
<x-portal-layout :title="$definition['name']" header-context="สร้างคำร้อง" :highlight-header-context="true" :tab-title="$formType">
    <main @class(['form-layout', 'network-form-layout', 'network-form-layout--combined-request' => $isCombinedRequestStep])>
        <form id="course-form" method="post" action="{{ route('network-requests.save-step', [$formType, $step]) }}" enctype="multipart/form-data" data-request-form
            @if(in_array($formType, ['CC-CN-05', 'CC-CN-06'], true))
                data-device-list-mode-message="หากต้องการใช้ไฟล์นี้เป็น{{ $formType === 'CC-CN-06' ? 'รายการเครื่องแม่ข่าย' : 'รายการอุปกรณ์' }} กรุณาเปลี่ยนรูปแบบคำร้องเป็น ‘มากกว่า 1 รายการ’"
                data-saved-item-mode="{{ $data['item_mode'] ?? '' }}"
            @endif
            @if($formType === 'CC-CN-06' && $step === 3) data-require-batch-list @endif>
            @csrf
            <section class="form-card">
                @if(!($usesDeanReviewStep && $step === 3))
                <div class="form-card__heading">
                    <h2>ส่วนที่ {{ $displayStep }}: {{ $isCombinedRequestStep ? 'กรอกข้อมูลคำร้อง' : $steps[$step] }}</h2>
                    <button class="icon-button" type="button" data-open-dialog="discard-dialog" aria-label="ล้างแบบฟอร์ม">
                        <x-portal-icon name="trash" />
                    </button>
                </div>
                @endif
                <div class="form-card__body">
                    @if($step === 1)
                    <section class="form-section" aria-label="ข้อมูลส่วนงาน">
                        <x-portal-searchable-select name="target_dept_id" label="ชื่อส่วนงาน/คณะ/สำนัก" :options="$departments" :value="$value('target_dept_id')" placeholder="พิมพ์ชื่อส่วนงาน/คณะ/สำนัก" :required="true" />
                        <x-portal-searchable-select name="target_subdept_id" label="หน่วยงานย่อย (ถ้ามี)" :options="$subdepartments" :option-parents="$subdepartmentParents" :value="$value('target_subdept_id')" depends-on="target_dept_id" :parent-value="$value('target_dept_id')" placeholder="พิมพ์ชื่อหน่วยงานย่อย" />
                    </section>

                    <section class="form-section" aria-labelledby="network-detail-heading">
                        <div class="form-section__header"><h2 id="network-detail-heading">รายละเอียดคำร้อง</h2></div>
                        <div class="form-grid">
                    @if($formType === 'CC-CN-02')
                        <label class="form-label form-label--wide col-span-full" for="purpose">วัตถุประสงค์ <span class="required-indicator" aria-hidden="true">*</span>
                            <textarea id="purpose" name="purpose" class="form-field form-field--textarea @error('purpose') form-field--error @enderror" rows="4" maxlength="5000" placeholder="ระบุวัตถุประสงค์การใช้งาน" required>{{ $value('purpose') }}</textarea>
                            @error('purpose')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                        <div class="col-span-full">
                            <x-portal-field name="account_count" label="จำนวนบัญชีผู้ใช้งาน" type="number" :value="$value('account_count')" :required="true" min="1" step="1" inputmode="numeric" />
                        </div>
                        <x-portal-field name="service_starts_on" label="วันที่เริ่มใช้งาน" type="date" :value="$value('service_starts_on')" :required="true" :min="$minimumServiceStart" data-network-start-date />
                        <x-portal-field name="service_ends_on" label="วันที่สิ้นสุด" type="date" :value="$value('service_ends_on')" :required="true" :min="$minimumServiceEnd" data-network-end-date />
                    @elseif($formType === 'CC-CN-03')
                        <label class="form-label form-label--wide col-span-full" for="purpose">วัตถุประสงค์ <span class="required-indicator" aria-hidden="true">*</span>
                            <textarea id="purpose" name="purpose" class="form-field form-field--textarea @error('purpose') form-field--error @enderror" rows="4" maxlength="5000" placeholder="ระบุวัตถุประสงค์การใช้งาน" required>{{ $value('purpose') }}</textarea>
                            @error('purpose')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                        <div class="col-span-full">
                            <x-portal-field name="group_mail_local_part" label="ชื่อ Group mail (ไม่ต้องใส่ @g.swu.ac.th)" :value="$value('group_mail_local_part')" :required="true" />
                        </div>
                        <x-portal-field name="service_starts_on" label="วันที่เริ่มใช้งาน" type="date" :value="$value('service_starts_on')" :required="true" :min="$minimumServiceStart" data-network-start-date />
                        <x-portal-field name="service_ends_on" label="วันที่สิ้นสุด (ถ้ามี)" type="date" :value="$value('service_ends_on')" :min="$minimumServiceEnd" data-network-end-date />
                    @elseif($formType === 'CC-CN-04')
                        @php
                            $rawChangeTypes = $value('change_types', $value('change_type', []));
                            $selectedChangeTypes = collect(is_array($rawChangeTypes) ? $rawChangeTypes : explode(',', (string) $rawChangeTypes))
                                ->filter(fn ($changeType) => in_array($changeType, ['RENAME', 'CHANGE_ADMIN', 'CANCEL'], true))
                                ->values()
                                ->all();
                        @endphp
                        <fieldset class="radio-fieldset website-three-column-options col-span-full" data-group-mail-change-type>
                            <legend>ประเภทการเปลี่ยนแปลง <span class="required-indicator" aria-hidden="true">*</span></legend>
                            <div class="radio-options">
                                @foreach(['RENAME' => 'เปลี่ยนชื่อ Group mail', 'CHANGE_ADMIN' => 'เปลี่ยนผู้ดูแล Group mail', 'CANCEL' => 'ยกเลิก Group mail'] as $changeType => $changeLabel)
                                <label><input type="checkbox" name="change_types[]" value="{{ $changeType }}" @checked(in_array($changeType, $selectedChangeTypes, true))>{{ $changeLabel }}</label>
                                @endforeach
                            </div>
                            @error('change_types')<span class="field-error">{{ $message }}</span>@enderror
                        </fieldset>
                        <div class="group-mail-change-sections col-span-full">
                            <section class="group-mail-change-section" data-group-mail-change-section="RENAME" @if(!in_array('RENAME', $selectedChangeTypes, true)) hidden @endif>
                                <h3>เปลี่ยนชื่อ Group mail</h3>
                                <div class="form-grid">
                                    <div>
                                        <x-portal-field name="current_group_mail" label="Group mail เดิม (ไม่ต้องใส่ @g.swu.ac.th)" :value="$value('current_group_mail')" :required="in_array('RENAME', $selectedChangeTypes, true)" />
                                    </div>
                                    <div>
                                        <x-portal-field name="new_group_mail" label="ชื่อ Group mail ใหม่ (ไม่ต้องใส่ @g.swu.ac.th)" :value="$value('new_group_mail')" :required="in_array('RENAME', $selectedChangeTypes, true)" />
                                    </div>
                                </div>
                            </section>
                            <section @class(['group-mail-change-section', 'group-mail-change-section--divided' => in_array('RENAME', $selectedChangeTypes, true)]) data-group-mail-change-section="CHANGE_ADMIN" @if(!in_array('CHANGE_ADMIN', $selectedChangeTypes, true)) hidden @endif>
                                <h3>เปลี่ยนผู้ดูแล Group mail</h3>
                                <div class="form-grid">
                                    <div>
                                        <x-admin-person-search
                                            name="new_admin_buasri_id"
                                            search-name="new_admin_first"
                                            id="field-new-admin-first"
                                            label="ชื่อ"
                                            placeholder="พิมพ์ค้นหาชื่อ"
                                            :search-url="route('requests.personnel.search')"
                                            :value="$value('new_admin_buasri_id')"
                                            :search-value="$value('new_admin_first')"
                                            selection-field="first_name"
                                            search-field="first_name"
                                            sync-group="new-admin"
                                            fill-prefix="new_admin"
                                            :required="in_array('CHANGE_ADMIN', $selectedChangeTypes, true)"
                                        />
                                    </div>
                                    <div>
                                        <x-admin-person-search
                                            name="new_admin_buasri_id"
                                            search-name="new_admin_last"
                                            id="field-new-admin-last"
                                            label="นามสกุล"
                                            placeholder="พิมพ์ค้นหานามสกุล"
                                            :search-url="route('requests.personnel.search')"
                                            :search-value="$value('new_admin_last')"
                                            selection-field="last_name"
                                            search-field="last_name"
                                            sync-group="new-admin"
                                            fill-prefix="new_admin"
                                            :stores-value="false"
                                            :required="in_array('CHANGE_ADMIN', $selectedChangeTypes, true)"
                                        />
                                    </div>
                                    <div>
                                        <x-portal-field name="new_admin_position" label="ตำแหน่ง" :value="$value('new_admin_position')" :required="in_array('CHANGE_ADMIN', $selectedChangeTypes, true)" readonly />
                                    </div>
                                    <div>
                                        <x-portal-field name="new_admin_email" label="E-mail" type="email" :value="$value('new_admin_email')" :required="in_array('CHANGE_ADMIN', $selectedChangeTypes, true)" readonly />
                                    </div>
                                    <div class="col-span-full">
                                        <x-portal-field name="new_admin_phone" label="โทรศัพท์" type="tel" :value="$value('new_admin_phone')" placeholder="เช่น 02-649-5000 ต่อ 15044" :required="in_array('CHANGE_ADMIN', $selectedChangeTypes, true)" />
                                    </div>
                                </div>
                            </section>
                            <section @class(['group-mail-change-section', 'group-mail-change-section--divided' => in_array('RENAME', $selectedChangeTypes, true) || in_array('CHANGE_ADMIN', $selectedChangeTypes, true)]) data-group-mail-change-section="CANCEL" @if(!in_array('CANCEL', $selectedChangeTypes, true)) hidden @endif>
                                <h3>ยกเลิก Group mail</h3>
                                <x-portal-field name="cancel_group_mail" label="Group mail ที่ต้องการยกเลิก (ไม่ต้องใส่ @g.swu.ac.th)" :value="$value('cancel_group_mail', in_array('CANCEL', $selectedChangeTypes, true) && !in_array('RENAME', $selectedChangeTypes, true) ? $value('current_group_mail') : '')" :required="in_array('CANCEL', $selectedChangeTypes, true)" />
                            </section>
                        </div>
                        <label class="form-label form-label--wide col-span-full group-mail-change-section--divided" for="reason">วัตถุประสงค์การเปลี่ยนแปลง/ยกเลิก <span class="required-indicator" aria-hidden="true">*</span>
                            <textarea id="reason" name="reason" class="form-field form-field--textarea @error('reason') form-field--error @enderror" rows="4" maxlength="5000" placeholder="ระบุวัตถุประสงค์หรือเหตุผล" required>{{ $value('reason') }}</textarea>
                            @error('reason')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                    @elseif($formType === 'CC-CN-05')
                        @php($selectedPurposeCode = $value('purpose_code'))
                        @include('portal.partials.network-item-mode', ['showItemCount' => false, 'fullWidth' => true, 'useRadio' => true])
                        @php($isSingleItemMode = $value('item_mode') === 'SINGLE')
                        <fieldset class="radio-fieldset website-three-column-options col-span-full" data-network-single-item-field>
                            <legend>ประเภทอุปกรณ์ <span class="required-indicator" data-required-indicator aria-hidden="true" @if(! $isSingleItemMode) hidden @endif>*</span></legend>
                            <div class="radio-options">
                                @foreach(['SWITCH' => 'Switch', 'PRINTER' => 'Printer', 'CCTV' => 'CCTV', 'FINGER_SCANNER' => 'เครื่องสแกนนิ้ว', 'PROJECTOR' => 'Projector', 'UPS' => 'UPS', 'OTHER' => 'อื่น ๆ'] as $purposeValue => $label)
                                <label><input type="radio" name="purpose_code" value="{{ $purposeValue }}" @checked($selectedPurposeCode === $purposeValue) @required($isSingleItemMode) @disabled(! $isSingleItemMode)>{{ $label }}</label>
                                @endforeach
                            </div>
                            @error('purpose_code')<span class="field-error">{{ $message }}</span>@enderror
                            <label class="form-label form-label--conditional" data-conditional="purpose_code" data-when="OTHER" @if(! $isSingleItemMode || $selectedPurposeCode !== 'OTHER') hidden @endif>ระบุประเภทอุปกรณ์อื่น ๆ <span class="required-indicator" aria-hidden="true">*</span>
                                <input name="purpose_other" value="{{ $value('purpose_other') }}" class="form-field conditional-input @error('purpose_other') form-field--error @enderror" placeholder="ระบุประเภทอุปกรณ์อื่น ๆ" @required($isSingleItemMode && $selectedPurposeCode === 'OTHER') @disabled(! $isSingleItemMode || $selectedPurposeCode !== 'OTHER')>
                                @error('purpose_other')<span class="field-error">{{ $message }}</span>@enderror
                            </label>
                        </fieldset>
                        <div data-network-single-item-field>
                            <x-portal-field name="device_brand" label="ยี่ห้ออุปกรณ์" :value="$value('device_brand')" :required="$isSingleItemMode" :disabled="!$isSingleItemMode" />
                        </div>
                        <div data-network-single-item-field>
                            <x-portal-field name="mac_address" label="MAC Address" :value="$value('mac_address')" placeholder="00:11:22:33:44:55" :required="$isSingleItemMode" :disabled="!$isSingleItemMode" />
                        </div>
                        <div class="col-span-full" data-network-single-item-field>
                            <x-portal-field name="location" label="สถานที่ตั้ง อาคาร/ชั้น/ห้อง" :value="$value('location')" :required="$isSingleItemMode" :disabled="!$isSingleItemMode" />
                        </div>
                    @else
                        <label class="form-label form-label--wide col-span-full" for="purpose">วัตถุประสงค์ <span class="required-indicator" aria-hidden="true">*</span>
                            <textarea id="purpose" name="purpose" class="form-field form-field--textarea @error('purpose') form-field--error @enderror" rows="4" maxlength="5000" placeholder="ระบุวัตถุประสงค์การใช้งาน" required>{{ $value('purpose') }}</textarea>
                            @error('purpose')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                        @include('portal.partials.network-item-mode', ['showItemCount' => false, 'fullWidth' => true, 'useRadio' => true])
                        @php($isSingleItemMode = $value('item_mode') === 'SINGLE')
                        <div data-network-single-item-field>
                            <x-portal-field name="server_brand" label="ยี่ห้อเครื่องแม่ข่าย" :value="$value('server_brand')" :required="$isSingleItemMode" :disabled="!$isSingleItemMode" />
                        </div>
                        <div data-network-single-item-field>
                            <x-portal-field name="mac_address" label="MAC Address" :value="$value('mac_address')" placeholder="00:11:22:33:44:55" :required="$isSingleItemMode" :disabled="!$isSingleItemMode" />
                        </div>
                        <div class="col-span-full" data-network-single-item-field>
                            <x-portal-field name="location" label="สถานที่ตั้ง อาคาร/ชั้น/ห้อง" :value="$value('location')" :required="$isSingleItemMode" :disabled="!$isSingleItemMode" />
                        </div>
                        <div class="col-span-full" data-network-single-item-field data-network-single-item-optional>
                            <x-portal-field name="domain_url" label="ชื่อ Domain (URL) ถ้ามี" :value="$value('domain_url')" :disabled="!$isSingleItemMode" />
                        </div>
                        <fieldset class="radio-fieldset project-type-fieldset col-span-full" data-network-single-item-field>
                            <legend>ใช้งานอินเทอร์เน็ตโดยไม่ต้อง login I-Pass <span class="required-indicator" data-required-indicator aria-hidden="true" @if(! $isSingleItemMode) hidden @endif>*</span></legend>
                            <div class="radio-options">
                                <label><input type="radio" name="bypass_ipass_required" value="1" @checked((string) $value('bypass_ipass_required') === '1') @required($isSingleItemMode) @disabled(! $isSingleItemMode)>ต้องการ</label>
                                <label><input type="radio" name="bypass_ipass_required" value="0" @checked((string) $value('bypass_ipass_required') === '0') @required($isSingleItemMode) @disabled(! $isSingleItemMode)>ไม่ต้องการ</label>
                            </div>
                            @error('bypass_ipass_required')<span class="field-error">{{ $message }}</span>@enderror
                        </fieldset>
                        <div class="col-span-full" data-conditional-single-item data-conditional="bypass_ipass_required" data-when="1" @if(! $isSingleItemMode || (string) $value('bypass_ipass_required') !== '1') hidden @endif>
                            <x-portal-field name="bypass_ipass_reason" label="เหตุผล" :value="$value('bypass_ipass_reason')" :required="true" :disabled="!$isSingleItemMode || (string) $value('bypass_ipass_required') !== '1'" />
                        </div>
                        <fieldset class="radio-fieldset project-type-fieldset col-span-full" data-network-single-item-field>
                            <legend>Public IP เพื่อเข้าถึงจากภายนอก <span class="required-indicator" data-required-indicator aria-hidden="true" @if(! $isSingleItemMode) hidden @endif>*</span></legend>
                            <div class="radio-options">
                                <label><input type="radio" name="public_ip_required" value="1" @checked((string) $value('public_ip_required') === '1') @required($isSingleItemMode) @disabled(! $isSingleItemMode)>ต้องการ</label>
                                <label><input type="radio" name="public_ip_required" value="0" @checked((string) $value('public_ip_required') === '0') @required($isSingleItemMode) @disabled(! $isSingleItemMode)>ไม่ต้องการ</label>
                            </div>
                            @error('public_ip_required')<span class="field-error">{{ $message }}</span>@enderror
                        </fieldset>
                        @php($showPublicIpPorts = $isSingleItemMode && (string) $value('public_ip_required') === '1')
                        <div class="col-span-full" data-conditional-single-item data-conditional="public_ip_required" data-when="1" data-conditional-optional @if(! $showPublicIpPorts) hidden @endif>
                            <div class="form-grid">
                                <x-portal-field name="tcp_port" label="TCP Port" type="number" :value="$value('tcp_port')" placeholder="ระบุหมายเลข port" min="1" max="65535" :disabled="!$showPublicIpPorts" />
                                <x-portal-field name="udp_port" label="UDP Port" type="number" :value="$value('udp_port')" placeholder="ระบุหมายเลข port" min="1" max="65535" :disabled="!$showPublicIpPorts" />
                            </div>
                        </div>
                    @endif
                        </div>
                    </section>
                    @endif
                    @if($step === 2 || $isCombinedRequestStep)
                    <section class="form-section" aria-label="{{ $steps[2] }}">
                        @if($isCombinedRequestStep)
                        <div class="form-section__header"><h3>{{ $steps[2] }}</h3></div>
                        @endif
                        @if($usesDeanReviewStep)
                        @if($formType === 'CC-CN-03')
                        <div class="form-section__header col-span-full"><h3>ข้อมูลผู้ประสานงาน</h3></div>
                        @endif
                        <div class="form-grid">
                            <x-portal-field name="contact_first" label="ชื่อผู้ประสานงาน" :value="$value('contact_first')" placeholder="ระบุชื่อ" :required="true" />
                            <x-portal-field name="contact_last" label="นามสกุลผู้ประสานงาน" :value="$value('contact_last')" placeholder="ระบุนามสกุล" :required="true" />
                        </div>
                        <x-portal-field name="contact_position" label="ตำแหน่ง" :value="$value('contact_position')" placeholder="ระบุตำแหน่ง" :required="true" />
                        @else
                        <div class="form-grid">
                            <x-portal-field name="contact_name" label="ชื่อ-นามสกุลผู้ประสานงาน" :value="$value('contact_name')" placeholder="ระบุชื่อ-นามสกุล" :required="true" />
                            <x-portal-field name="contact_position" label="ตำแหน่ง" :value="$value('contact_position')" placeholder="ระบุตำแหน่ง" />
                        </div>
                        @endif
                        <div class="form-grid">
                            <x-portal-field name="contact_email" label="E-mail (มหาวิทยาลัย)" type="email" :value="$value('contact_email')" placeholder="เช่น example@g.swu.ac.th" :required="true" />
                            <x-portal-field name="contact_phone" label="โทรศัพท์ติดต่อ / ภายใน" type="tel" :value="$value('contact_phone')" placeholder="เช่น 02-649-5000 ต่อ 15044" :required="true" />
                        </div>
                        @if($formType === 'CC-CN-03')
                        <?php
                            $groupAdminMatchesCoordinator = true;
                            $groupAdminHasValue = false;
                            foreach ([
                                ['contact_first', 'group_admin_first'],
                                ['contact_last', 'group_admin_last'],
                                ['contact_position', 'group_admin_position'],
                                ['contact_email', 'group_admin_email'],
                                ['contact_phone', 'group_admin_phone'],
                            ] as $fields) {
                                if (trim((string) $value($fields[1])) !== '') {
                                    $groupAdminHasValue = true;
                                }
                                if ((string) $value($fields[0]) !== (string) $value($fields[1])) {
                                    $groupAdminMatchesCoordinator = false;
                                }
                            }
                            $groupAdminMatchesCoordinator = $groupAdminHasValue && $groupAdminMatchesCoordinator;
                        ?>
                        <div class="group-mail-contact-divider col-span-full" aria-hidden="true"></div>
                        <div class="form-section__header group-mail-contact-header col-span-full">
                            <h3>ข้อมูลผู้ดูแล (Admin) Group mail</h3>
                            <x-portal-button type="button" variant="secondary" class="group-mail-contact-copy" data-group-mail-admin-copy aria-pressed="{{ $groupAdminMatchesCoordinator ? 'true' : 'false' }}">
                                <span data-group-mail-admin-copy-label>{{ $groupAdminMatchesCoordinator ? 'ยกเลิกการใช้ข้อมูลเดียวกับผู้ประสานงาน' : 'ใช้ข้อมูลเดียวกับผู้ประสานงาน' }}</span>
                            </x-portal-button>
                        </div>
                        <div class="form-grid">
                            <x-admin-person-search
                                name="group_admin_buasri_id"
                                search-name="group_admin_first"
                                id="field-group-admin-first"
                                label="ชื่อผู้ดูแล (Admin) Group mail"
                                placeholder="พิมพ์ค้นหาชื่อ"
                                :search-url="route('requests.personnel.search')"
                                :value="$value('group_admin_buasri_id')"
                                :search-value="$value('group_admin_first')"
                                selection-field="first_name"
                                search-field="first_name"
                                sync-group="group-mail-admin"
                                fill-prefix="group_admin"
                                :required="true"
                            />
                            <x-admin-person-search
                                name="group_admin_buasri_id"
                                search-name="group_admin_last"
                                id="field-group-admin-last"
                                label="นามสกุลผู้ดูแล (Admin) Group mail"
                                placeholder="พิมพ์ค้นหานามสกุล"
                                :search-url="route('requests.personnel.search')"
                                :search-value="$value('group_admin_last')"
                                selection-field="last_name"
                                search-field="last_name"
                                sync-group="group-mail-admin"
                                fill-prefix="group_admin"
                                :stores-value="false"
                                :required="true"
                            />
                        </div>
                        <x-portal-field name="group_admin_position" label="ตำแหน่งผู้ดูแล (Admin) Group mail" :value="$value('group_admin_position')" :required="true" readonly />
                        <div class="form-grid">
                            <x-portal-field name="group_admin_email" label="E-mail ผู้ดูแล (Admin) Group mail" type="email" :value="$value('group_admin_email')" :required="true" readonly />
                            <x-portal-field name="group_admin_phone" label="โทรศัพท์ผู้ดูแล (Admin) Group mail" type="tel" :value="$value('group_admin_phone')" placeholder="เช่น 02-649-5000 ต่อ 15044" :required="true" />
                        </div>
                        @endif
                        @if($formType === 'CC-CN-02')
                            <section class="website-certification" aria-labelledby="network-account-certification-title">
                                <h3 id="network-account-certification-title">คำรับรอง</h3>
                                <p>ข้าพเจ้าขอรับรองว่าจะแจ้งให้ผู้รับบัญชีผู้ใช้งานอินเทอร์เน็ตปฏิบัติตามกฏระเบียบ คำแนะนำ และประกาศต่าง ๆ เกี่ยวกับการใช้บริการเครือข่ายบัวศรี ซึ่งสำนักคอมพิวเตอร์กำหนดไว้และที่จะประกาศเพิ่มเติมในอนาคต ดังนี้</p>
                                <ol>
                                    <li>ไม่ยอมให้ผู้อื่นมาร่วมใช้บัญชีผู้ใช้งานอินเทอร์เน็ตที่ได้รับจากสำนักคอมพิวเตอร์</li>
                                    <li>ไม่ใช้บริการนี้ไปในทางเสื่อมเสีย หรือทำให้ผู้อื่นถูกละเมิดหรือได้รับความเดือดร้อน</li>
                                    <li>ไม่ใช้บริการนี้เพื่อผลประโยชน์ทางการค้าทั้งเพื่อตนเอง หรือเพื่อบุคคลอื่นใดทั้งสิ้น</li>
                                    <li>รับผิดชอบในข้อความใดๆ ที่เขียนออกไปในที่ “สาธารณะ” เป็นการส่วนตัวโดยไม่เกี่ยวข้องกับสำนักคอมพิวเตอร์และมหาวิทยาลัย</li>
                                </ol>
                                <p>ผู้รับบัญชีผู้ใช้งานอินเทอร์เน็ตต้องรับผิดชอบในการใช้งานเครือข่ายบัวศรีของมหาวิทยาลัย เมื่อตรวจสอบพบความเสียหายมาจากบัญชีผู้ใช้งานอินเทอร์เน็ตที่ได้รับ</p>
                            </section>
                        @elseif(in_array($formType, ['CC-CN-03', 'CC-CN-04'], true))
                            <section class="website-certification" aria-labelledby="group-mail-certification-title">
                                <h3 id="group-mail-certification-title">คำรับรอง</h3>
                                <p>ข้าพเจ้าขอรับรองว่าจะปฏิบัติตามกฎระเบียบ คำแนะนำ และประกาศต่าง ๆ ซึ่งสำนักคอมพิวเตอร์กำหนดไว้ และที่จะประกาศเพิ่มเติมในอนาคต ดังนี้</p>
                                <ol>
                                    <li>ไม่ใช้บริการนี้ไปในทางเสื่อมเสีย หรือทำให้ผู้อื่นถูกละเมิดหรือได้รับความเดือดร้อน</li>
                                    <li>ไม่ใช้บริการนี้เพื่อผลประโยชน์ทางการค้าทั้งเพื่อตนเอง หรือเพื่อบุคคลอื่นใดทั้งสิ้น</li>
                                    <li>รับผิดชอบในข้อความใด ๆ ที่ส่งออกจาก Group mail ไปในที่ “สาธารณะ” เป็นการส่วนตัวโดยไม่เกี่ยวข้องกับสำนักคอมพิวเตอร์และมหาวิทยาลัย</li>
                                </ol>
                                <p>ข้าพเจ้าจะรับผิดชอบดูแล Group mail ตามที่ได้รับมอบหมาย</p>
                            </section>
                        @endif
                    </section>
                    @elseif($step === 3)
                    <section class="dean-selection">
                        <div class="form-section__header"><h2>เลือกผู้รับรองของส่วนงาน</h2></div>
                        <x-portal-searchable-select name="dean_pers_id" label="คณบดี / ผู้อำนวยการ" :options="$deanOptions" :value="$value('dean_pers_id')" placeholder="พิมพ์ชื่อผู้รับรองที่ต้องการส่งคำร้องให้" :required="!empty($deanOptions)" :show-all-on-focus="true" note="หาก คณบดี / ผู้อำนวยการ ไม่ถูกต้อง กรุณาติดต่อ ited@g.swu.ac.th" />
                        <x-acting-dean-selector :checked="$value('dean_is_acting')" :buasri-id="$value('acting_dean_buasri_id')" :person-name="$value('acting_dean_name')" />
                        @error('dean_pers_id')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                    </section>
                    <section class="document-download">
                        <div class="form-section__header"><h2>ตรวจสอบเอกสารคำร้อง</h2><span class="muted">ทั้งหมด 1 ไฟล์</span></div>
                        <div class="document-row"><x-portal-icon name="download" />
                            <div class="document-row__name">{{ $documentDownloadFilename }}</div>
                            <div class="document-row__actions">
                                <x-portal-button variant="secondary" class="document-row__icon-button" data-open-dialog="pdf-preview-dialog" aria-label="Preview เอกสาร" title="Preview เอกสาร"><x-portal-icon name="eye" /></x-portal-button>
                                <x-portal-button :href="route('network-requests.document.download', 'draft')" variant="secondary" class="document-row__icon-button" :download="$documentDownloadFilename" aria-label="ดาวน์โหลดเอกสาร" title="ดาวน์โหลดเอกสาร"><x-portal-icon name="download" /></x-portal-button>
                            </div>
                        </div>
                    </section>
                    <section class="document-attachments">
                        <h2>เอกสารเพิ่มเติมที่แนบมา</h2>
                        <div class="document-attachments__content" data-additional-documents-content>
                            <p class="muted document-attachments__empty" data-additional-document-empty>ไม่มีเอกสารเพิ่มเติมที่แนบมา</p>
                            <div data-additional-document-list></div>
                        </div>
                    </section>
                    @endif
                </div>
            </section>

            <div class="form-actions">
                @if($step === 1)
                    <x-portal-button :href="route('requests.index')" variant="secondary">ย้อนกลับ</x-portal-button>
                    <x-portal-button type="submit" name="navigation" value="next" variant="secondary">ถัดไป</x-portal-button>
                @else
                    <x-portal-button type="submit" name="navigation" value="back" variant="secondary" formnovalidate>ย้อนกลับ</x-portal-button>
                    @if($usesDeanReviewStep && $step < 3)
                        <x-portal-button type="submit" name="navigation" value="next" variant="secondary">ถัดไป</x-portal-button>
                    @else
                        <x-portal-button type="button" variant="secondary" data-open-dialog="finish-dialog">เสร็จสิ้น</x-portal-button>
                    @endif
                @endif
            </div>
        </form>
        @if(in_array($formType, ['CC-CN-02', 'CC-CN-05'], true))
            <x-portal-stepper
                :step="$displayStep"
                :steps="$displaySteps"
                :data="$data"
                :student-roster-selector="true"
                :student-roster-enabled="true"
                roster-field-name="network_list_file"
                :roster-label="$formType === 'CC-CN-05' ? 'ใช้เป็นไฟล์รายการอุปกรณ์' : 'ใช้เป็นไฟล์รายชื่อผู้ขอบัญชี'"
                :template-download-url="$formType === 'CC-CN-05' ? asset('templates/รายการอุปกรณ์ไอทีที่ขอ IP Address.xlsx') : asset('templates/Tamplate-CC-CN-02.xlsx')"
                :template-download-filename="$formType === 'CC-CN-05' ? 'รายการอุปกรณ์ไอทีที่ขอ IP Address.xlsx' : 'รายชื่อผู้ขอบัญชี Internet ID.xlsx'"
                :template-instruction="$formType === 'CC-CN-05' ? 'กรุณาดาวน์โหลด Template และกรอกข้อมูลรายการอุปกรณ์ให้ครบถ้วนก่อนแนบไฟล์' : 'กรุณาดาวน์โหลด Template และกรอกข้อมูลรายชื่อให้ครบถ้วนก่อนแนบไฟล์'"
                template-instruction-note="โดยห้ามแก้ไขหัวตารางหรือโครงสร้างของ Template"
                :template-aria-label="$formType === 'CC-CN-05' ? 'ดาวน์โหลด Template รายการอุปกรณ์' : 'ดาวน์โหลด Template รายชื่อ'"
                :template-download-label="$formType === 'CC-CN-05' ? 'ดาวน์โหลด Template รายการอุปกรณ์' : 'ดาวน์โหลด Template รายชื่อ'"
                :template-description="$formType === 'CC-CN-05' ? 'สำหรับกรอกข้อมูลอุปกรณ์เพื่อขอ IP Address' : 'สำหรับกรอกข้อมูลรายชื่อผู้ขอบัญชี Internet ID'"
            />
        @elseif(in_array($formType, ['CC-CN-03', 'CC-CN-04'], true))
            <x-portal-stepper :step="$step" :steps="$steps" :data="$data" />
        @elseif($formType === 'CC-CN-06')
            <x-portal-stepper
                :step="$displayStep"
                :steps="$displaySteps"
                :data="$data"
                :student-roster-selector="true"
                :student-roster-enabled="true"
                roster-field-name="network_list_file"
                roster-label="ใช้เป็นไฟล์รายการเครื่องแม่ข่าย"
                :template-download-url="asset('templates/รายการเครื่องคอมพิวเตอร์แม่ข่ายที่ขอ IP Address.xlsx')"
                template-download-filename="รายการเครื่องคอมพิวเตอร์แม่ข่ายที่ขอ IP Address.xlsx"
                template-instruction="กรุณาดาวน์โหลด Template และกรอกข้อมูลให้ครบถ้วนก่อนแนบไฟล์"
                template-instruction-note="โดยห้ามแก้ไขหัวตารางหรือโครงสร้างของ Template"
                template-aria-label="ดาวน์โหลด Template รายการเครื่องแม่ข่าย"
                template-download-label="ดาวน์โหลด Template"
                template-download-label-suffix="รายการเครื่องแม่ข่าย"
                template-description="สำหรับกรอกข้อมูลเครื่องแม่ข่ายเพื่อขอ IP Address"
            />
        @else
            <x-portal-stepper :step="$step" :steps="$steps" :show-upload="false" />
        @endif
    </main>
    <x-portal-modal id="discard-dialog" title="ล้างข้อมูลส่วนที่ {{ $displayStep }}">
        <p>ต้องการล้างข้อมูลที่กรอกไว้ในส่วนนี้ใช่หรือไม่?</p>
        <form method="post" action="{{ route('network-requests.clear-step', [$formType, $step]) }}">@csrf
            <div class="modal-actions">
                <x-portal-button type="button" variant="secondary" data-close-dialog>ยกเลิก</x-portal-button>
                <x-portal-button type="submit" variant="danger">ยืนยัน</x-portal-button>
            </div>
        </form>
    </x-portal-modal>
    @if($usesDeanReviewStep && $step === 3)
    <x-portal-modal id="pdf-preview-dialog" title="ตัวอย่างเอกสาร">
        <div class="pdf-preview-viewer" data-pdf-preview data-pdf-url="{{ route('network-requests.document', ['id' => 'draft', 'preview' => '1']) }}" role="region" aria-label="ตัวอย่างเอกสาร PDF" aria-live="polite"><p class="pdf-preview-status">กำลังโหลดตัวอย่างเอกสาร...</p></div>
    </x-portal-modal>
    @endif
    @if($step === ($usesDeanReviewStep ? 3 : 2))
    <x-portal-modal id="finish-dialog" title="ยืนยันการบันทึกคำร้อง">
        <p class="confirmation-message">คุณต้องการส่งคำร้องนี้ให้ผู้รับรองที่เลือกใช่หรือไม่?<br>หลังจากบันทึกแล้ว คำร้องจะอยู่ในสถานะรอการรับรอง</p>
        <div class="modal-actions">
            <x-portal-button type="button" variant="secondary" data-close-dialog>ยกเลิก</x-portal-button>
            <x-portal-button type="submit" form="course-form" name="navigation" value="next" variant="primary">ยืนยันการส่งคำร้อง</x-portal-button>
        </div>
    </x-portal-modal>
    @endif
</x-portal-layout>
