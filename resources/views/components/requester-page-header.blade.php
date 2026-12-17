@props(['title', 'contextTitle' => null, 'highlightContext' => false, 'description' => null, 'role' => 'user', 'showMenu' => true, 'showAccount' => false, 'showLogo' => false])
@php
$actor = request()->attributes->get('portal.actor', session('portal.actor', config("course-workflow.actors.$role")));
$name = $actor['name'] ?? 'ผู้ใช้งาน';
$roleLabel = $actor['label'] ?? '';
$buasriId = $actor['buasri_id'] ?? '';
$availableRoles = session('portal.available_roles', []);
$availableRoles = is_array($availableRoles) ? $availableRoles : [];
$canAccessUser = in_array('user', $availableRoles, true);
$canAccessOfficer = in_array('officer', $availableRoles, true);
$canAccessAdmin = ($actor['role'] ?? null) === 'admin' || in_array('admin', $availableRoles, true);
$adminUrl = route('admin.dashboard',
    ($actor['role'] ?? null) !== 'admin' && in_array('admin', $availableRoles, true)
        ? ['_portal_role' => 'admin']
        : []
);
$requesterUrl = route('requests.index', ['_portal_role' => 'user']);
$homeUrl = match ($role) {
    'admin' => $canAccessOfficer
        ? route('officer.reviews', ['_portal_role' => 'officer'])
        : route('admin.dashboard'),
    'officer' => route('officer.reviews'),
    default => null,
};
$homeLabel = $role === 'admin' && $canAccessOfficer ? 'กลับหน้า Officer' : 'กลับหน้าหลัก';
@endphp
<header @class([
    'requester-page-header',
    'requester-page-header--with-logo' => $showLogo,
    'requester-page-header--with-context' => filled($contextTitle),
    'requester-page-header--active-context' => $highlightContext,
])>
    @if($showMenu)
    <button type="button" class="requester-page-header__menu" data-requester-sidebar-toggle aria-controls="requester-sidebar" aria-expanded="false" aria-label="เปิดเมนูแบบฟอร์ม">
        <span></span><span></span><span></span>
    </button>
    @endif
    @if($showLogo)
    @if($homeUrl)
    <a href="{{ $homeUrl }}" class="requester-page-header__home-logo" aria-label="{{ $homeLabel }}">
        <img src="{{ asset('img/logo.png') }}" alt="มหาวิทยาลัยศรีนครินทรวิโรฒ" class="requester-page-header__logo">
    </a>
    @else
    <img src="{{ asset('img/logo.png') }}" alt="มหาวิทยาลัยศรีนครินทรวิโรฒ" class="requester-page-header__logo">
    @endif
    @endif
    <div class="requester-page-header__copy">
        <h1>
            @if($homeUrl)
            <a href="{{ $homeUrl }}" class="requester-page-header__home-title">{{ $title }}</a>
            @else
            <span>{{ $title }}</span>
            @endif
            @if($contextTitle)
            <span class="requester-page-header__separator" aria-hidden="true">/</span>
            <span class="requester-page-header__context">{{ $contextTitle }}</span>
            @endif
        </h1>
        @if($description)<p>{{ $description }}</p>@endif
    </div>
    @if($showAccount)
        @if(in_array($role, ['officer', 'admin'], true))
        <div class="portal-header__officer-account">
            <div class="portal-user portal-user--static" title="{{ $name }} ({{ $roleLabel }})">
                <span><span class="portal-user__name">{{ $name }} ({{ $roleLabel }})</span><span class="portal-user__id">{{ $buasriId }}</span></span>
                <span class="portal-avatar"><x-portal-icon name="user" /></span>
            </div>
            @if($canAccessUser)
            <a href="{{ $requesterUrl }}" class="portal-header__requester-btn" data-requester-dashboard-link aria-label="ไปหน้าคำร้องของฉัน" title="ไปหน้าคำร้องของฉัน">
                <x-portal-icon name="file-plus-corner" />
            </a>
            @endif
            @if($canAccessAdmin)
            <a href="{{ $adminUrl }}" class="portal-header__admin-btn" data-admin-dashboard-link aria-label="ไปหน้า Admin" title="ไปหน้า Admin">
                <x-portal-icon name="shield-user" />
            </a>
            @endif
            <button type="button" class="portal-header__logout-btn" data-open-dialog="logout-dialog" aria-label="ออกจากระบบ" title="ออกจากระบบ">
                <x-portal-icon name="log-out" />
            </button>
        </div>
        @else
        <details class="portal-account">
            <summary class="portal-user">
                <span><span class="portal-user__name">{{ $name }} ({{ $roleLabel }})</span><span class="portal-user__id">{{ $buasriId }}</span></span>
                <span class="portal-avatar"><x-portal-icon name="user" /></span>
            </summary>
            <div class="account-menu"><button type="button" data-open-dialog="logout-dialog">ออกจากระบบ</button></div>
        </details>
        @endif
    @endif
</header>
