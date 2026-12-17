<?php

namespace Tests\Feature;

use App\Services\DepartmentDirectory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class OfficerReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        View::share('errors', new ViewErrorBag());
    }

    public function test_officer_list_has_report_button(): void
    {
        $records = collect();
        $role = 'officer';
        $statuses = [];

        $html = view('portal.requests', compact('records', 'role', 'statuses'))->render();

        $this->assertStringContainsString('href="'.route('officer.reports').'"', $html);
        $this->assertStringContainsString('chart-pie.svg', $html);
        $this->assertStringContainsString('ดูรายงาน', $html);
        $this->assertStringNotContainsString('data-value="NOT_ENDORSED"', $html);
        $this->assertStringNotContainsString('>ไม่รับรอง<', $html);
    }

    public function test_not_endorsed_status_has_its_own_label(): void
    {
        $html = Blade::render('<x-status-badge status="NOT_ENDORSED" />');

        $this->assertStringContainsString('ไม่รับรอง', $html);
        $this->assertStringNotContainsString('>ไม่อนุมัติ<', $html);
    }

    public function test_report_counts_requests_by_year_month_and_form(): void
    {
        config()->set('database.connections.course133', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);
        DB::purge('course133');

        try {
            $database = DB::connection('course133');
            $database->statement("ATTACH DATABASE ':memory:' AS service_portal");
            $database->unprepared(<<<'SQL'
CREATE TABLE service_portal.form_type (
    form_type_code TEXT PRIMARY KEY,
    short_name_th TEXT NOT NULL,
    sort_order INTEGER NOT NULL
);
CREATE TABLE service_portal.form_officer_assignment (
    form_type_code TEXT NOT NULL,
    officer_pers_id INTEGER NOT NULL,
    is_active TEXT NOT NULL
);
CREATE TABLE service_portal.service_request (
    request_id INTEGER PRIMARY KEY,
    form_type_code TEXT NOT NULL,
    status_code TEXT NOT NULL,
    target_dept_id INTEGER NULL,
    submitted_at TEXT NULL,
    created_at TEXT NULL,
    updated_at TEXT NULL
);
CREATE TABLE service_portal.officer_review (
    officer_review_id INTEGER PRIMARY KEY,
    request_id INTEGER NOT NULL,
    decision TEXT NOT NULL
);
CREATE TABLE service_portal.dean_review (
    dean_review_id INTEGER PRIMARY KEY,
    request_id INTEGER NOT NULL,
    decision TEXT NOT NULL
);
SQL);
            $database->table('service_portal.form_type')->insert([
                ['form_type_code' => 'CC-ITED-01', 'short_name_th' => 'ขอใช้พื้นที่จัดทำเว็บไซต์', 'sort_order' => 10],
                ['form_type_code' => 'CC-ITED-04', 'short_name_th' => 'ขอเพิ่มพื้นที่เว็บไซต์', 'sort_order' => 20],
            ]);
            $database->table('service_portal.form_officer_assignment')->insert([
                ['form_type_code' => 'CC-ITED-01', 'officer_pers_id' => 100, 'is_active' => 'Y'],
                ['form_type_code' => 'CC-ITED-04', 'officer_pers_id' => 100, 'is_active' => 'Y'],
                ['form_type_code' => 'CC-ITED-01', 'officer_pers_id' => 101, 'is_active' => 'Y'],
                ['form_type_code' => 'CC-ITED-04', 'officer_pers_id' => 101, 'is_active' => 'N'],
            ]);
            $database->table('service_portal.service_request')->insert([
                ['request_id' => 1, 'form_type_code' => 'CC-ITED-01', 'status_code' => 'COMPLETED', 'submitted_at' => '2026-11-05 09:00:00'],
                ['request_id' => 2, 'form_type_code' => 'CC-ITED-01', 'status_code' => 'COMPLETED', 'submitted_at' => '2026-11-10 10:00:00'],
                ['request_id' => 3, 'form_type_code' => 'CC-ITED-04', 'status_code' => 'COMPLETED', 'submitted_at' => '2026-10-01 11:00:00'],
                ['request_id' => 4, 'form_type_code' => 'CC-ITED-04', 'status_code' => 'COMPLETED', 'submitted_at' => '2025-11-02 12:00:00'],
                ['request_id' => 5, 'form_type_code' => 'CC-ITED-01', 'status_code' => 'UNDER_OFFICER_REVIEW', 'submitted_at' => '2026-11-12 13:00:00'],
                ['request_id' => 6, 'form_type_code' => 'CC-ITED-04', 'status_code' => 'REJECTED', 'submitted_at' => '2026-11-15 14:00:00'],
                ['request_id' => 7, 'form_type_code' => 'CC-ITED-01', 'status_code' => 'NOT_ENDORSED', 'submitted_at' => '2026-11-18 15:00:00'],
            ]);
            $database->table('service_portal.service_request')->where('request_id', '<', 7)->update(['target_dept_id' => 10]);
            $database->table('service_portal.service_request')->whereIn('request_id', [2, 6])->update(['target_dept_id' => 20]);
            $this->mock(DepartmentDirectory::class, function ($mock): void {
                $mock->shouldReceive('name')->with(10)->andReturn('คณะวิทยาศาสตร์');
                $mock->shouldReceive('name')->with(20)->andReturn('คณะวิศวกรรมศาสตร์');
                foreach (range(1, 10) as $department) {
                    $mock->shouldReceive('name')->with(1000 + $department)->andReturn('คณะทดสอบ '.$department);
                }
            });
            $database->table('service_portal.officer_review')->insert([
                'officer_review_id' => 1,
                'request_id' => 6,
                'decision' => 'REJECTED',
            ]);
            $database->table('service_portal.dean_review')->insert([
                'dean_review_id' => 1,
                'request_id' => 7,
                'decision' => 'NOT_ENDORSED',
            ]);

            $response = $this->withSession(['portal.actor' => [
                'pers_id' => 100,
                'dept_id' => 200,
                'buasri_id' => 'officer',
                'name' => 'เจ้าหน้าที่ทดสอบ',
                'email' => 'officer@g.swu.ac.th',
                'label' => 'เจ้าหน้าที่',
                'role' => 'officer',
            ]])->get('/officer/reports?year=2026&month=11');

            $response->assertOk()
                ->assertViewHas('yearTotal', 3)
                ->assertViewHas('monthTotal', 2)
                ->assertViewHas('monthShare', 66.7)
                ->assertViewHas('selectedYearDisplay', 2569)
                ->assertSee('คำร้องแบบฟอร์มขอรับบริการ')
                ->assertSee('รายงานสถิติคำร้อง')
                ->assertSee('requester-page-header__home-logo', false)
                ->assertSee('requester-page-header__home-title', false)
                ->assertSee('href="'.route('officer.reviews').'"', false)
                ->assertSee('แสดงคำร้องที่อนุมัติแล้ว')
                ->assertSee('data-report-filter', false)
                ->assertDontSee('แสดงรายงาน')
                ->assertSee('href="'.route('officer.reports').'"', false)
                ->assertSee('ล้างตัวกรอง')
                ->assertSee('filter-x.svg')
                ->assertSee('สัดส่วนคำร้องที่อนุมัติแล้วแยกตามแบบฟอร์ม')
                ->assertSee('สัดส่วนเดือนพฤศจิกายนเทียบกับทั้งปี')
                ->assertSee('66.7%')
                ->assertSee('report-donut', false)
                ->assertSee('pathLength="100"', false)
                ->assertSee('stroke-linecap="butt"', false)
                ->assertSee('พฤศจิกายน 2569');
            $response->assertSee('data-report-departments', false)
                ->assertSee('popover="manual"', false)
                ->assertSee('จำนวนคำร้องแยกตามคณะ/หน่วยงาน')
                ->assertSee('คณะวิทยาศาสตร์')
                ->assertSee('คณะวิศวกรรมศาสตร์')
                ->assertViewHas('reportRows', function ($rows): bool {
                    $website = $rows->firstWhere('code', 'CC-ITED-01');
                    $storage = $rows->firstWhere('code', 'CC-ITED-04');

                    return array_sum(array_column($website['year_departments'], 'count')) === 2
                        && count($website['year_departments']) === 2
                        && $website['month_departments'] === $website['year_departments']
                        && $storage['year_departments'] === [['name' => 'คณะวิทยาศาสตร์', 'count' => 1]]
                        && $storage['month_departments'] === [];
                });
            $response->assertViewHas('reportRows', function ($rows): bool {
                $website = $rows->firstWhere('code', 'CC-ITED-01');
                $storage = $rows->firstWhere('code', 'CC-ITED-04');

                return $website['year_count'] === 2
                    && $website['month_count'] === 2
                    && $storage['year_count'] === 1
                    && $storage['month_count'] === 0;
            });

            $filteredResponse = $this->withSession(['portal.actor' => [
                'pers_id' => 100,
                'dept_id' => 200,
                'buasri_id' => 'officer',
                'name' => 'เจ้าหน้าที่ทดสอบ',
                'email' => 'officer@g.swu.ac.th',
                'label' => 'เจ้าหน้าที่',
                'role' => 'officer',
            ]])->get('/officer/reports?year=2026&month=11&form_type=CC-ITED-04');

            $filteredResponse->assertOk()
                ->assertViewHas('selectedFormType', 'CC-ITED-04')
                ->assertViewHas('yearTotal', 1)
                ->assertViewHas('monthTotal', 0)
                ->assertViewHas('reportRows', fn ($rows): bool => $rows->count() === 1
                    && $rows->first()['code'] === 'CC-ITED-04');

            $inProgressResponse = $this->withSession(['portal.actor' => [
                'pers_id' => 100,
                'role' => 'officer',
            ]])->get('/officer/reports?year=2026&month=11&decision=in_progress');
            $inProgressResponse->assertOk()
                ->assertViewHas('selectedDecision', 'in_progress')
                ->assertViewHas('yearTotal', 1)
                ->assertViewHas('monthTotal', 1)
                ->assertSee('คำร้องที่กำลังดำเนินการโดยเจ้าหน้าที่');

            $officerRejectedResponse = $this->withSession(['portal.actor' => [
                'pers_id' => 100,
                'role' => 'officer',
            ]])->get('/officer/reports?year=2026&month=11&decision=officer_rejected');
            $officerRejectedResponse->assertOk()
                ->assertViewHas('reportRows', fn ($rows): bool => $rows->firstWhere('code', 'CC-ITED-04')['month_departments'] === [['name' => 'คณะวิศวกรรมศาสตร์', 'count' => 1]])
                ->assertViewHas('selectedDecision', 'officer_rejected')
                ->assertViewHas('yearTotal', 1)
                ->assertViewHas('monthTotal', 1)
                ->assertSee('คำร้องที่เจ้าหน้าที่ไม่อนุมัติ');

            $deanRejectedResponse = $this->withSession(['portal.actor' => [
                'pers_id' => 100,
                'role' => 'officer',
            ]])->get('/officer/reports?year=2026&month=11&decision=dean_rejected');
            $deanRejectedResponse->assertOk()
                ->assertViewHas('reportRows', fn ($rows): bool => $rows->firstWhere('code', 'CC-ITED-01')['year_departments'] === [['name' => 'ไม่ระบุคณะ/หน่วยงาน', 'count' => 1]])
                ->assertViewHas('selectedDecision', 'dean_rejected')
                ->assertViewHas('yearTotal', 1)
                ->assertViewHas('monthTotal', 1)
                ->assertSee('คำร้องที่ผู้รับรองของส่วนงานไม่รับรอง');

            $allDecisionsResponse = $this->withSession(['portal.actor' => [
                'pers_id' => 100,
                'role' => 'officer',
            ]])->get('/officer/reports?year=2026&month=11&decision=all');
            $allDecisionsResponse->assertOk()
                ->assertViewHas('selectedDecision', 'all')
                ->assertViewHas('yearTotal', 5)
                ->assertViewHas('monthTotal', 4)
                ->assertSee('ผลการพิจารณาที่สิ้นสุดแล้วทั้งหมด')
                ->assertSee('สัดส่วนผลการพิจารณาที่สิ้นสุดแล้ว')
                ->assertSee('ไม่อนุมัติโดยเจ้าหน้าที่')
                ->assertSee('ไม่รับรองโดยผู้รับรองของส่วนงาน')
                ->assertViewHas('decisionBreakdownRows', function ($rows): bool {
                    $approved = $rows->firstWhere('key', 'approved');
                    $officerRejected = $rows->firstWhere('key', 'officer_rejected');
                    $deanRejected = $rows->firstWhere('key', 'dean_rejected');

                    return $approved['year_count'] === 3
                        && $approved['month_count'] === 2
                        && $officerRejected['year_count'] === 1
                        && $officerRejected['month_count'] === 1
                        && $deanRejected['year_count'] === 1
                        && $deanRejected['month_count'] === 1;
                });
            // Admins need no officer assignments to see every form.
            $this->withSession(['portal.actor' => ['pers_id' => 102, 'role' => 'admin']])
                ->get('/officer/reports?year=2026&month=11&decision=all')
                ->assertOk()
                ->assertViewHas('yearTotal', 5)
                ->assertViewHas('monthTotal', 4)
                ->assertViewHas('formTypes', fn ($forms): bool => $forms->count() === 2)
                ->assertViewHas('reportRows', fn ($rows): bool => $rows->count() === 2)
                ->assertSee('href="'.route('admin.dashboard').'"', false);

            // Only active assignments for the current officer may contribute data.
            $this->withSession(['portal.actor' => ['pers_id' => 101, 'role' => 'officer']])
                ->get('/officer/reports?year=2026&month=11&decision=all')
                ->assertOk()
                ->assertViewHas('yearTotal', 3)
                ->assertViewHas('monthTotal', 3)
                ->assertViewHas('formTypes', fn ($forms): bool => $forms->pluck('form_type_code')->all() === ['CC-ITED-01'])
                ->assertViewHas('reportRows', fn ($rows): bool => $rows->pluck('code')->all() === ['CC-ITED-01'])
                ->assertViewHas('availableYears', fn ($years): bool => ! $years->contains(2025))
                ->assertViewHas('decisionBreakdownRows', fn ($rows): bool => $rows->firstWhere('key', 'officer_rejected')['year_count'] === 0)
                ->assertDontSee('CC-ITED-04');

            $this->withSession(['portal.actor' => ['pers_id' => 101, 'role' => 'officer']])
                ->getJson('/officer/reports?year=2026&month=11&form_type=CC-ITED-04')
                ->assertUnprocessable()
                ->assertJsonValidationErrors('form_type');

            $this->withSession(['portal.actor' => ['pers_id' => 102, 'role' => 'officer']])
                ->get('/officer/reports?year=2026&month=11&decision=all')
                ->assertOk()
                ->assertViewHas('yearTotal', 0)
                ->assertViewHas('monthTotal', 0)
                ->assertViewHas('formTypes', fn ($forms): bool => $forms->isEmpty())
                ->assertViewHas('reportRows', fn ($rows): bool => $rows->isEmpty())
                ->assertViewHas('decisionBreakdownRows', fn ($rows): bool => $rows->sum('year_count') === 0);

            // Keep all ten departments and sort both periods by count, highest first.
            $requests = [];
            $requestId = 1000;
            foreach (range(1, 10) as $department) {
                foreach (range(1, $department) as $index) {
                    $requests[] = [
                        'request_id' => $requestId++,
                        'form_type_code' => 'CC-ITED-04',
                        'status_code' => 'COMPLETED',
                        'target_dept_id' => 1000 + $department,
                        'submitted_at' => '2027-11-05 09:00:00',
                    ];
                }
            }
            $database->table('service_portal.service_request')->insert($requests);
            $this->withSession(['portal.actor' => ['pers_id' => 100, 'role' => 'officer']])
                ->get('/officer/reports?year=2027&month=11&form_type=CC-ITED-04')
                ->assertOk()
                ->assertViewHas('yearTotal', 55)
                ->assertViewHas('monthTotal', 55)
                ->assertViewHas('reportRows', function ($rows): bool {
                    $row = $rows->sole();
                    $expected = array_map(fn (int $count): array => [
                        'name' => 'คณะทดสอบ '.$count,
                        'count' => $count,
                    ], range(10, 1));

                    return $row['year_departments'] === $expected
                        && $row['month_departments'] === $expected;
                })
                ->assertSeeInOrder(array_map(fn (int $number): string => 'คณะทดสอบ '.$number, range(10, 1)));

            // The login flow opens admins in officer mode, but report access must still include every form.
            $this->withSession([
                'portal.actor' => ['pers_id' => 102, 'role' => 'officer'],
                'portal.available_roles' => ['user', 'officer', 'admin'],
            ])->get('/officer/reports?year=2026&month=11&decision=all')
                ->assertOk()
                ->assertViewHas('yearTotal', 5)
                ->assertViewHas('monthTotal', 4)
                ->assertViewHas('formTypes', fn ($forms): bool => $forms->pluck('form_type_code')->all() === ['CC-ITED-01', 'CC-ITED-04'])
                ->assertViewHas('reportRows', fn ($rows): bool => $rows->pluck('code')->all() === ['CC-ITED-01', 'CC-ITED-04']);
        } finally {
            DB::purge('course133');
        }
    }
}
