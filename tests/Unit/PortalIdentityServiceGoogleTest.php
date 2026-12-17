<?php

namespace Tests\Unit;

use App\Services\LdapAuthenticator;
use App\Services\PersonnelDirectory;
use App\Services\PortalIdentityService;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class PortalIdentityServiceGoogleTest extends TestCase
{
    public function test_google_workspace_email_is_matched_to_the_active_personnel_record(): void
    {
        $database = Mockery::mock();
        $database->shouldReceive('table')
            ->once()
            ->with('service_portal.user_role_assignment as assignments')
            ->andReturnSelf();
        $database->shouldReceive('join')->once()->andReturnSelf();
        $database->shouldReceive('where')->once()->with('assignments.pers_id', 202)->andReturnSelf();
        $database->shouldReceive('where')->once()->with('assignments.is_active', 'Y')->andReturnSelf();
        $database->shouldReceive('pluck')->once()->with('roles.role_code')->andReturn(collect());
        $database->shouldReceive('table')
            ->once()
            ->with('service_portal.form_officer_assignment')
            ->andReturnSelf();
        $database->shouldReceive('where')->once()->with('officer_pers_id', 202)->andReturnSelf();
        $database->shouldReceive('where')->once()->with('is_active', 'Y')->andReturnSelf();
        $database->shouldReceive('exists')->once()->andReturnFalse();
        DB::shouldReceive('connection')->once()->with('course133')->andReturn($database);

        $person = (object) [
            'person_id' => 202,
            'dept_cd' => 6800,
            'in_dept_cd' => null,
            'buasri_id' => 'someone',
        ];
        $directory = Mockery::mock(PersonnelDirectory::class);
        $directory->shouldReceive('findActiveByBuasriId')->once()->with('someone')->andReturn($person);
        $directory->shouldReceive('email')->once()->with($person)->andReturn('someone@g.swu.ac.th');
        $directory->shouldReceive('name')->once()->with($person)->andReturn('ผู้ใช้งานทดสอบ');

        $service = new PortalIdentityService(Mockery::mock(LdapAuthenticator::class), $directory);
        $actor = $service->authenticateGoogle('SOMEONE@g.swu.ac.th');

        $this->assertSame('someone', $actor['buasri_id']);
        $this->assertSame('someone@g.swu.ac.th', $actor['email']);
        $this->assertSame(['user'], $actor['available_roles']);
    }

    public function test_google_email_must_exactly_match_the_personnel_directory_email(): void
    {
        $person = (object) ['person_id' => 202, 'buasri_id' => 'someone'];
        $directory = Mockery::mock(PersonnelDirectory::class);
        $directory->shouldReceive('findActiveByBuasriId')->once()->with('someone')->andReturn($person);
        $directory->shouldReceive('email')->once()->with($person)->andReturn('different@g.swu.ac.th');

        $service = new PortalIdentityService(Mockery::mock(LdapAuthenticator::class), $directory);

        $this->assertNull($service->authenticateGoogle('someone@g.swu.ac.th'));
    }
}
