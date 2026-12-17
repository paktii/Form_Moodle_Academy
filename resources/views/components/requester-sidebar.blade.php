@php
$actor = request()->attributes->get('portal.actor', session('portal.actor', config('course-workflow.actors.user')));
$name = $actor['name'] ?? 'ผู้ใช้งาน';
$roleLabel = $actor['label'] ?? 'บุคลากร';
$buasriId = $actor['buasri_id'] ?? '';
$availableRoles = session('portal.available_roles', []);
$canAccessOfficer = is_array($availableRoles)
    && (in_array('admin', $availableRoles, true) || in_array('officer', $availableRoles, true));
$formTypes = [
    ['code' => 'CC-ITED-01', 'name' => 'แบบฟอร์มขอใช้พื้นที่สำหรับจัดทำเว็บไซต์', 'enabled' => true, 'route' => 'website-requests.create'],
    ['code' => 'CC-ITED-02', 'name' => 'แบบฟอร์มขอเปลี่ยนแปลงผู้ดูแลเว็บไซต์', 'enabled' => true, 'route' => 'website-contact-change-requests.create'],
    ['code' => 'CC-ITED-04', 'name' => 'แบบฟอร์มขอเพิ่มพื้นที่บนเว็บไซต์', 'enabled' => true, 'route' => 'website-storage-requests.create'],
    ['code' => 'CC-ITED-05', 'name' => 'แบบฟอร์มขอสิทธิ์ผู้ดูแลกรอบการประชุมของส่วนงานบนระบบ e-Meeting', 'enabled' => true, 'route' => 'emeeting-requests.create'],
    ['code' => 'CC-ITED-06', 'name' => 'แบบฟอร์มขอสร้างรายวิชาในระบบ', 'name_suffix' => 'SWU Moodle Academy', 'enabled' => true, 'route' => 'requests.create'],
    ['code' => 'CC-CN-02', 'name' => 'แบบฟอร์มขอบัญชีผู้ใช้งานอินเทอร์เน็ต', 'enabled' => true, 'route' => 'network-requests.form'],
    ['code' => 'CC-CN-03', 'name' => 'แบบฟอร์มขอใช้งาน Group mail', 'enabled' => true, 'route' => 'network-requests.form'],
    ['code' => 'CC-CN-04', 'name' => 'แบบฟอร์มขอเปลี่ยนแปลง Group mail', 'enabled' => true, 'route' => 'network-requests.form'],
    ['code' => 'CC-CN-05', 'name' => 'แบบฟอร์มขอ IP Address', 'responsive_name_suffix' => 'สำหรับอุปกรณ์ไอที', 'enabled' => true, 'route' => 'network-requests.form'],
    ['code' => 'CC-CN-06', 'name' => 'แบบฟอร์มขอ IP Address', 'responsive_name_suffix' => 'สำหรับเครื่องแม่ข่าย', 'enabled' => true, 'route' => 'network-requests.form'],
];
$courseFormActive = request()->routeIs('requests.create', 'requests.form', 'requests.document');
$websiteFormActive = request()->routeIs('website-requests.create', 'website-requests.form', 'website-requests.document');
$websiteContactChangeFormActive = request()->routeIs('website-contact-change-requests.create', 'website-contact-change-requests.form', 'website-contact-change-requests.document');
$emeetingFormActive = request()->routeIs('emeeting-requests.create', 'emeeting-requests.form', 'emeeting-requests.document');
$websiteStorageFormActive = request()->routeIs('website-storage-requests.create', 'website-storage-requests.form', 'website-storage-requests.document');
$networkFormActive = request()->routeIs('network-requests.form');
$formGroups = [
    'CC-ITED' => [
        'label' => 'บริการเทคโนโลยีสารสนเทศ',
        'forms' => array_values(array_filter($formTypes, fn ($formType) => str_starts_with($formType['code'], 'CC-ITED-'))),
    ],
    'CC-CN' => [
        'label' => 'บริการเครือข่าย',
        'forms' => array_values(array_filter($formTypes, fn ($formType) => str_starts_with($formType['code'], 'CC-CN-'))),
    ],
];
@endphp
<aside id="requester-sidebar" class="requester-sidebar" aria-label="เมนูแบบฟอร์มขอรับบริการ">
    <div class="requester-sidebar__brand">
        <a href="{{ route('requests.index') }}" aria-label="ไปหน้าติดตามสถานะคำร้อง">
            <img src="{{ asset('img/logo.png') }}" alt="มหาวิทยาลัยศรีนครินทรวิโรฒ" class="requester-sidebar__logo">
            <span>แบบฟอร์มขอรับบริการ</span>
        </a>
        <button type="button" class="requester-sidebar__close" data-requester-sidebar-close aria-label="ปิดเมนู">×</button>
    </div>

    <nav class="requester-sidebar__nav">
        <div class="requester-sidebar__forms" aria-label="ประเภทแบบฟอร์ม">
            @foreach($formGroups as $groupCode => $group)
                @php($groupId = 'requester-sidebar-group-'.strtolower(str_replace('-', '', $groupCode)))
                <section class="requester-sidebar__group is-expanded" data-requester-sidebar-group>
                    <h2 class="requester-sidebar__group-title">
                        <button type="button" class="requester-sidebar__group-toggle" aria-expanded="true" aria-controls="{{ $groupId }}" data-requester-sidebar-group-toggle>
                            <span class="requester-sidebar__group-title-copy"><strong>{{ $groupCode }}</strong><span> · {{ $group['label'] }}</span></span>
                            <span class="requester-sidebar__group-chevron" aria-hidden="true"></span>
                        </button>
                    </h2>
                    <div id="{{ $groupId }}" class="requester-sidebar__group-panel" aria-hidden="false" data-requester-sidebar-group-panel>
                        <div class="requester-sidebar__group-items">
                            @foreach($group['forms'] as $formType)
                                @if($formType['enabled'])
                                    @php($isNetworkForm = str_starts_with($formType['code'], 'CC-CN-'))
                                    @php($isFormActive = $isNetworkForm ? ($networkFormActive && request()->route('formType') === $formType['code']) : match ($formType['code']) { 'CC-ITED-01' => $websiteFormActive, 'CC-ITED-02' => $websiteContactChangeFormActive, 'CC-ITED-04' => $websiteStorageFormActive, 'CC-ITED-05' => $emeetingFormActive, default => $courseFormActive })
                                    <a href="{{ $isNetworkForm ? route($formType['route'], $formType['code']) : route($formType['route']) }}" @class(['requester-sidebar__item', 'requester-sidebar__item--form', 'is-active' => $isFormActive]) @if($isFormActive) aria-current="page" @endif>
                                        <x-portal-icon name="file-text" />
                                        <span class="requester-sidebar__item-copy">
                                            <small>{{ $formType['code'] }}</small>
                                            <strong>
                                                {{ $formType['name'] }}@if(isset($formType['name_suffix']))<span class="requester-sidebar__name-suffix">{{ $formType['name_suffix'] }}</span>@endif
                                                @if(isset($formType['responsive_name_suffix']))
                                                    <span class="requester-sidebar__responsive-name-suffix">{{ $formType['responsive_name_suffix'] }}</span>
                                                @endif
                                            </strong>
                                        </span>
                                    </a>
                                @else
                                    <span class="requester-sidebar__item requester-sidebar__item--form is-disabled" aria-disabled="true" title="แบบฟอร์มนี้ยังไม่เปิดใช้งาน">
                                        <x-portal-icon name="file-text" />
                                        <span class="requester-sidebar__item-copy">
                                            <small>{{ $formType['code'] }}</small>
                                            <strong>
                                                {{ $formType['name'] }}@if(isset($formType['name_suffix']))<span class="requester-sidebar__name-suffix">{{ $formType['name_suffix'] }}</span>@endif
                                                @if(isset($formType['responsive_name_suffix']))
                                                    <span class="requester-sidebar__responsive-name-suffix">{{ $formType['responsive_name_suffix'] }}</span>
                                                @endif
                                            </strong>
                                        </span>
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </section>
            @endforeach
        </div>

        <a href="{{ route('requests.index') }}" @class(['requester-sidebar__item', 'is-active' => request()->routeIs('requests.index', 'requests.show')]) @if(request()->routeIs('requests.index', 'requests.show')) aria-current="page" @endif>
            <x-portal-icon name="clipboard-clock" />
            <span class="requester-sidebar__item-copy"><strong>ติดตามสถานะคำร้อง</strong></span>
        </a>
    </nav>

    <div class="requester-sidebar__account">
        <div class="requester-sidebar__identity">
            <span class="portal-avatar"><x-portal-icon name="user" /></span>
            <span class="requester-sidebar__identity-copy">
                <strong>{{ $name }} ({{ $roleLabel }})</strong>
                <small>{{ $buasriId }}</small>
            </span>
        </div>
        <div class="requester-sidebar__account-actions">
            @if($canAccessOfficer)
            <a href="{{ route('officer.reviews', ['_portal_role' => 'officer']) }}" class="requester-sidebar__officer-link" data-officer-request-list-link aria-label="กลับหน้าตรวจสอบคำร้อง" title="กลับหน้าตรวจสอบคำร้อง">
                <x-portal-icon name="file-search-corner" />
            </a>
            @endif
            <button type="button" class="requester-sidebar__logout" data-open-dialog="logout-dialog" aria-label="ออกจากระบบ" title="ออกจากระบบ">
                <x-portal-icon name="log-out" />
            </button>
        </div>
    </div>
</aside>
