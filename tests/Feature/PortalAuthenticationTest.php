<?php

namespace Tests\Feature;

use App\Services\PortalIdentityService;
use Illuminate\Http\Request;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalAuthenticationTest extends TestCase
{
    public function test_unscoped_detail_links_select_an_assigned_role_without_changing_the_session(): void
    {
        Route::middleware('portal.role:user')->get('/_test/request-detail', function (Request $request) {
            return response()->json(['role' => $request->attributes->get('portal.actor')['role']]);
        })->name('requests.show');
        Route::middleware('portal.role:officer')->get('/_test/officer-detail', function (Request $request) {
            return response()->json(['role' => $request->attributes->get('portal.actor')['role']]);
        })->name('officer.show');

        foreach (['user', 'officer', 'admin'] as $sessionRole) {
            $session = [
                'portal.actor' => ['pers_id' => 100, 'role' => $sessionRole],
                'portal.available_roles' => ['user', 'officer', 'admin'],
            ];
            $this->withSession($session)->get('/_test/request-detail')
                ->assertOk()->assertJson(['role' => 'user'])
                ->assertSessionHas('portal.actor.role', $sessionRole);
            $this->withSession($session)->get('/_test/officer-detail')
                ->assertOk()->assertJson(['role' => 'officer'])
                ->assertSessionHas('portal.actor.role', $sessionRole);
        }

        $this->withSession([
            'portal.actor' => ['pers_id' => 100, 'role' => 'user'],
            'portal.available_roles' => ['user'],
        ])->get('/_test/officer-detail')->assertForbidden();

        $this->withSession([
            'portal.actor' => ['pers_id' => 100, 'role' => 'officer'],
            'portal.available_roles' => ['user', 'officer'],
        ])->get('/_test/request-detail?_portal_role=officer')->assertForbidden();
    }

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('google|127.0.0.1');
        RateLimiter::clear('google|192.0.2.10');
    }

    public function test_expired_web_session_redirects_to_login_instead_of_showing_page_expired(): void
    {
        Route::middleware('web')->get('/_test/session-expired', function () {
            throw new TokenMismatchException;
        });

        $this->withSession(['portal.actor' => ['pers_id' => 100, 'role' => 'user']])
            ->get('/_test/session-expired')
            ->assertRedirect('/login')
            ->assertSessionMissing('portal.actor');
    }

    public function test_protected_pages_require_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/officer/reviews')->assertRedirect('/login');
        $this->get('/officer/reports')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_officer_email_link_is_remembered_when_login_is_required(): void
    {
        $this->get('/officer/reviews/321')
            ->assertRedirect('/login')
            ->assertSessionHas('url.intended', 'http://localhost/officer/reviews/321');
    }

    public function test_officer_returns_to_the_email_request_after_login(): void
    {
        $actor = [
            'pers_id' => 100,
            'dept_id' => 200,
            'buasri_id' => 'officer',
            'name' => 'เจ้าหน้าที่ทดสอบ',
            'email' => 'officer@g.swu.ac.th',
            'label' => 'เจ้าหน้าที่',
            'role' => 'officer',
        ];
        $identity = Mockery::mock(PortalIdentityService::class);
        $identity->shouldReceive('authenticateGoogle')->once()->with('officer@g.swu.ac.th')->andReturn($actor);
        $this->app->instance(PortalIdentityService::class, $identity);
        $this->fakeGoogleUser('officer@g.swu.ac.th');

        $this->withSession(['url.intended' => 'http://localhost/officer/reviews/321'])
            ->get('/auth/google/callback')
            ->assertRedirect('http://localhost/officer/reviews/321');

        $this->assertSame('officer', session('portal.actor.role'));
        $this->assertNull(session('url.intended'));
    }

    public function test_removed_approver_page_is_not_available(): void
    {
        $this->get('/approver/reviews')->assertNotFound();
    }

    public function test_admin_permissions_login_to_officer_when_a_requester_url_was_remembered(): void
    {
        $identity = Mockery::mock(PortalIdentityService::class);
        $identity->shouldReceive('authenticateGoogle')->once()->with('admin@g.swu.ac.th')->andReturn([
            'pers_id' => 100,
            'role' => 'officer',
            'available_roles' => ['user', 'officer', 'admin'],
        ]);
        $this->app->instance(PortalIdentityService::class, $identity);
        $this->fakeGoogleUser('admin@g.swu.ac.th');

        $formUrl = route('network-requests.form', ['CC-CN-06']);
        $this->get($formUrl)->assertRedirect('/login')->assertSessionHas('url.intended', $formUrl);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('officer.reviews'))
            ->assertSessionMissing('url.intended');

        $this->assertSame('officer', session('portal.actor.role'));
        $this->assertSame(['user', 'officer', 'admin'], session('portal.available_roles'));
    }

    #[DataProvider('staffHomeRoutes')]
    public function test_root_redirects_staff_to_their_home_page(string $role, string $destination): void
    {
        $this->withSession(['portal.actor' => [
            'pers_id' => 100,
            'dept_id' => 200,
            'buasri_id' => 'someone',
            'name' => 'ผู้ใช้งานทดสอบ',
            'email' => 'someone@g.swu.ac.th',
            'label' => $role === 'officer' ? 'เจ้าหน้าที่' : 'ผู้อนุมัติ',
            'role' => $role,
        ]])->get('/')->assertRedirect($destination);
    }

    public static function staffHomeRoutes(): array
    {
        return [
            'officer' => ['officer', '/officer/reviews'],
            'admin' => ['admin', '/officer/reviews'],
        ];
    }

    #[DataProvider('directoryRoles')]
    public function test_each_directory_role_can_log_in(string $directoryRole, array $availableRoles, string $expectedRole, string $destination): void
    {
        $actor = [
            'pers_id' => 100,
            'dept_id' => 200,
            'buasri_id' => 'someone',
            'name' => 'ผู้ใช้งานทดสอบ',
            'email' => 'someone@g.swu.ac.th',
            'label' => 'บุคลากร',
            'role' => $directoryRole,
            'available_roles' => $availableRoles,
        ];
        $identity = Mockery::mock(PortalIdentityService::class);
        $identity->shouldReceive('authenticateGoogle')->once()->with('someone@g.swu.ac.th')->andReturn($actor);
        $this->app->instance(PortalIdentityService::class, $identity);
        $this->fakeGoogleUser('someone@g.swu.ac.th');

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect($destination);
        $this->assertSame($expectedRole, session('portal.actor.role'));
        $this->assertSame($availableRoles, session('portal.available_roles'));
    }

    public static function directoryRoles(): array
    {
        return [
            'requester' => ['user', ['user'], 'user', '/'],
            'officer' => ['officer', ['user', 'officer'], 'officer', '/officer/reviews'],
            'admin' => ['officer', ['user', 'officer', 'admin'], 'officer', '/officer/reviews'],
        ];
    }

    public function test_non_workspace_google_account_is_rejected(): void
    {
        $identity = Mockery::mock(PortalIdentityService::class);
        $identity->shouldNotReceive('authenticateGoogle');
        $this->app->instance(PortalIdentityService::class, $identity);
        $this->fakeGoogleUser('someone@gmail.com', 'gmail.com');

        $this->get('/auth/google/callback')->assertSessionHasErrors('auth');

        $this->assertNull(session('portal.actor'));
    }

    public function test_google_login_is_rate_limited_by_ip(): void
    {
        $ip = '192.0.2.'.random_int(1, 254);

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->get('/auth/google')
                ->assertRedirect();
        }

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->get('/auth/google')
            ->assertTooManyRequests();
    }

    public function test_admin_permissions_are_preserved_for_switching_after_login(): void
    {
        $actor = [
            'pers_id' => 100,
            'dept_id' => 200,
            'buasri_id' => 'someone',
            'name' => 'ผู้ใช้งานทดสอบ',
            'email' => 'someone@g.swu.ac.th',
            'label' => 'บุคลากร',
            'role' => 'officer',
            'available_roles' => ['user', 'officer', 'admin'],
        ];
        $identity = Mockery::mock(PortalIdentityService::class);
        $identity->shouldReceive('authenticateGoogle')->once()->with('someone@g.swu.ac.th')->andReturn($actor);
        $this->app->instance(PortalIdentityService::class, $identity);
        $this->fakeGoogleUser('someone@g.swu.ac.th');

        $this->get('/auth/google/callback')->assertRedirect('/officer/reviews');

        $this->assertSame('officer', session('portal.actor.role'));
        $this->assertSame(['user', 'officer', 'admin'], session('portal.available_roles'));
        $this->assertArrayNotHasKey('available_roles', session('portal.actor'));
    }

    public function test_officer_permissions_login_to_officer_and_are_preserved(): void
    {
        $actor = [
            'pers_id' => 100,
            'dept_id' => 200,
            'buasri_id' => 'someone',
            'name' => 'ผู้ใช้งานทดสอบ',
            'email' => 'someone@g.swu.ac.th',
            'label' => 'เจ้าหน้าที่',
            'role' => 'officer',
            'available_roles' => ['user', 'officer'],
        ];
        $identity = Mockery::mock(PortalIdentityService::class);
        $identity->shouldReceive('authenticateGoogle')->once()->with('someone@g.swu.ac.th')->andReturn($actor);
        $this->app->instance(PortalIdentityService::class, $identity);
        $this->fakeGoogleUser('someone@g.swu.ac.th');

        $this->get('/auth/google/callback')->assertRedirect('/officer/reviews');

        $this->assertSame('officer', session('portal.actor.role'));
        $this->assertSame('เจ้าหน้าที่', session('portal.actor.label'));
        $this->assertSame(['user', 'officer'], session('portal.available_roles'));
        $this->assertArrayNotHasKey('available_roles', session('portal.actor'));
    }

    public function test_assigned_roles_keep_each_tabs_role_separate(): void
    {
        Route::middleware('portal.role:user')->get('/_test/user-tab', function (Request $request) {
            return response()->json(['role' => $request->attributes->get('portal.actor')['role']]);
        });
        Route::middleware('portal.role:user')->get('/_test/user-tab-redirect', function () {
            return redirect('/_test/destination');
        });

        $session = [
            'portal.actor' => [
                'pers_id' => 100,
                'buasri_id' => 'someone',
                'name' => 'ผู้ใช้งานทดสอบ',
                'label' => 'เจ้าหน้าที่',
                'role' => 'officer',
            ],
            'portal.available_roles' => ['user', 'officer'],
        ];

        $this->withSession($session)
            ->get('/_test/user-tab?_portal_role=user')
            ->assertOk()
            ->assertJson(['role' => 'user']);

        $this->withSession($session)
            ->get('/_test/user-tab-redirect?_portal_role=user')
            ->assertRedirect('/_test/destination?_portal_role=user');
    }

    public function test_admin_permission_can_switch_from_officer_to_admin(): void
    {
        Route::middleware('portal.role:admin')->get('/_test/assigned-admin-tab', function (Request $request) {
            return response()->json(['role' => $request->attributes->get('portal.actor')['role']]);
        });

        $this->withSession([
            'portal.actor' => [
                'pers_id' => 100,
                'buasri_id' => 'someone',
                'name' => 'ผู้ใช้งานทดสอบ',
                'label' => 'เจ้าหน้าที่',
                'role' => 'officer',
            ],
            'portal.available_roles' => ['user', 'officer', 'admin'],
        ])->get('/_test/assigned-admin-tab?_portal_role=admin')
            ->assertOk()
            ->assertJson(['role' => 'admin']);
    }

    public function test_logged_in_account_is_redirected_from_login_to_its_home_page(): void
    {
        $this->withSession(['portal.actor' => [
            'pers_id' => 100,
            'buasri_id' => 'someone',
            'name' => 'ผู้ใช้งานทดสอบ',
            'label' => 'เจ้าหน้าที่',
            'role' => 'officer',
        ]])->get('/login')
            ->assertRedirect('/officer/reviews');
    }

    public function test_login_does_not_show_role_switcher(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('แบบฟอร์มขอรับบริการด้านไอทีออนไลน์ (สำนักคอมพิวเตอร์)')
            ->assertSee('ดำเนินการและแจ้งผล')
            ->assertSee('เข้าสู่ระบบด้วย Google')
            ->assertDontSee('เข้าสู่ระบบด้วยบัญชี Google Workspace ของมหาวิทยาลัย')
            ->assertDontSee('อนุญาตเฉพาะบัญชี @g.swu.ac.th')
            ->assertSee('name="buasri_id"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('บทบาทสำหรับทดสอบ')
            ->assertDontSee('name="login_role"', false);
    }

    public function test_role_switching_rejects_unassigned_role(): void
    {
        Route::middleware('portal.role:admin')->get('/_test/admin-tab', fn() => response('ok'));

        $this->withSession([
            'portal.actor' => ['pers_id' => 100, 'role' => 'user'],
            'portal.available_roles' => ['user'],
        ])->get('/_test/admin-tab?_portal_role=admin')->assertForbidden();
    }

    public function test_buasri_password_login_remains_available(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $actor = [
            'pers_id' => 100,
            'dept_id' => 200,
            'buasri_id' => 'officer',
            'name' => 'เจ้าหน้าที่ทดสอบ',
            'email' => 'officer@g.swu.ac.th',
            'label' => 'เจ้าหน้าที่',
            'role' => 'officer',
            'available_roles' => ['user', 'officer'],
        ];
        $identity = Mockery::mock(PortalIdentityService::class);
        $identity->shouldReceive('authenticate')->once()->with('officer', 'officer-secret')->andReturn($actor);
        $this->app->instance(PortalIdentityService::class, $identity);

        $this->post('/login', [
            'buasri_id' => 'officer',
            'password' => 'officer-secret',
        ])->assertSessionHasNoErrors()->assertRedirect('/officer/reviews');

        $this->assertSame('officer', session('portal.actor.role'));
        $this->assertSame(['user', 'officer'], session('portal.available_roles'));
    }

    private function fakeGoogleUser(string $email, string $hostedDomain = 'g.swu.ac.th', bool $verified = true): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        Socialite::fake('google', User::fake([
            'id' => 'google-user-123',
            'name' => 'ผู้ใช้งานทดสอบ',
            'email' => $email,
            'email_verified' => $verified,
            'hd' => $hostedDomain,
        ]));
    }

    public function test_role_cannot_open_another_roles_pages(): void
    {
        $this->withSession(['portal.actor' => [
            'pers_id' => 100,
            'dept_id' => 200,
            'buasri_id' => 'someone',
            'name' => 'ผู้ใช้งานทดสอบ',
            'email' => 'someone@g.swu.ac.th',
            'label' => 'บุคลากร',
            'role' => 'user',
        ]])->get('/officer/reviews')->assertForbidden();

        $this->withSession(['portal.actor' => [
            'pers_id' => 100,
            'dept_id' => 200,
            'buasri_id' => 'someone',
            'name' => 'ผู้ใช้งานทดสอบ',
            'email' => 'someone@g.swu.ac.th',
            'label' => 'บุคลากร',
            'role' => 'user',
        ]])->get('/officer/reports')->assertForbidden();

        $this->withSession(['portal.actor' => [
            'pers_id' => 100,
            'dept_id' => 200,
            'buasri_id' => 'someone',
            'name' => 'ผู้ใช้งานทดสอบ',
            'email' => 'someone@g.swu.ac.th',
            'label' => 'บุคลากร',
            'role' => 'user',
        ]])->get('/admin')->assertForbidden();
    }

    public function test_officer_header_shows_admin_button_only_when_admin_role_is_available(): void
    {
        session()->put('portal.actor', [
            'pers_id' => 100,
            'buasri_id' => 'someone',
            'name' => 'ผู้ใช้งานทดสอบ',
            'label' => 'เจ้าหน้าที่',
            'role' => 'officer',
        ]);
        session()->put('portal.available_roles', ['user', 'officer', 'admin']);

        $adminHtml = view('components.requester-page-header', [
            'title' => 'คำร้องแบบฟอร์มขอรับบริการ',
            'role' => 'officer',
            'showMenu' => false,
            'showAccount' => true,
        ])->render();

        $this->assertStringContainsString('data-admin-dashboard-link', $adminHtml);
        $this->assertStringContainsString('data-requester-dashboard-link', $adminHtml);
        $this->assertStringContainsString('file-plus-corner.svg', $adminHtml);
        $this->assertStringContainsString(route('requests.index', ['_portal_role' => 'user']), $adminHtml);
        $this->assertStringContainsString('shield-user.svg', $adminHtml);
        $this->assertStringContainsString(route('admin.dashboard', ['_portal_role' => 'admin']), $adminHtml);

        session()->put('portal.available_roles', ['user', 'officer']);
        $officerHtml = view('components.requester-page-header', [
            'title' => 'คำร้องแบบฟอร์มขอรับบริการ',
            'role' => 'officer',
            'showMenu' => false,
            'showAccount' => true,
        ])->render();

        $this->assertStringNotContainsString('data-admin-dashboard-link', $officerHtml);
    }

    public function test_admin_header_home_links_return_to_officer_when_officer_role_is_available(): void
    {
        session()->put('portal.actor', [
            'pers_id' => 100,
            'buasri_id' => 'someone',
            'name' => 'ผู้ใช้งานทดสอบ',
            'label' => 'ผู้ดูแลระบบ',
            'role' => 'admin',
        ]);
        session()->put('portal.available_roles', ['user', 'officer', 'admin']);

        $html = view('components.requester-page-header', [
            'title' => 'คำร้องแบบฟอร์มขอรับบริการ',
            'contextTitle' => 'จัดการผู้รับผิดชอบระบบ',
            'role' => 'admin',
            'showMenu' => false,
            'showAccount' => true,
            'showLogo' => true,
        ])->render();

        $officerUrl = route('officer.reviews', ['_portal_role' => 'officer']);
        $this->assertStringContainsString('href="'.$officerUrl.'" class="requester-page-header__home-logo"', $html);
        $this->assertStringContainsString('href="'.$officerUrl.'" class="requester-page-header__home-title"', $html);
        $this->assertStringContainsString('aria-label="กลับหน้า Officer"', $html);
    }

    public function test_requester_sidebar_shows_officer_return_link_only_for_officer_and_admin_permissions(): void
    {
        session()->put('portal.actor', [
            'pers_id' => 100,
            'buasri_id' => 'someone',
            'name' => 'ผู้ใช้งานทดสอบ',
            'label' => 'ผู้ใช้งาน',
            'role' => 'user',
        ]);

        foreach ([['officer'], ['admin'], ['user', 'officer'], ['user', 'officer', 'admin']] as $availableRoles) {
            session()->put('portal.available_roles', $availableRoles);
            $html = view('components.requester-sidebar')->render();

            $this->assertStringContainsString('data-officer-request-list-link', $html);
            $this->assertStringContainsString(
                route('officer.reviews', ['_portal_role' => 'officer']),
                $html,
            );
            $this->assertStringContainsString('กลับหน้าตรวจสอบคำร้อง', $html);
            $this->assertStringContainsString('file-search-corner.svg', $html);
        }

        session()->put('portal.available_roles', ['user']);
        $userHtml = view('components.requester-sidebar')->render();

        $this->assertStringNotContainsString('data-officer-request-list-link', $userHtml);
        $this->assertStringNotContainsString('กลับหน้าตรวจสอบคำร้อง', $userHtml);
        $this->assertStringNotContainsString('file-search-corner.svg', $userHtml);
    }

    public function test_unknown_login_role_is_not_found(): void
    {
        $this->get('/login/invalid')->assertNotFound();
    }
}
