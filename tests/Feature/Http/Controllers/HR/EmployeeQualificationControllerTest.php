<?php

declare(strict_types=1);

use App\Enums\PermissionEnum;
use App\Models\Employee\Employee;
use App\Models\Qualifications\Qualification;
use App\Models\User;
use App\Notifications\Employee\EmployeeRecordUpdatedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('local');
});

test('guests are redirected from the HR employee qualifications index', function (): void {
    $employee = Employee::factory()->create();

    $this->get(route('hr.employees.qualifications.index', $employee))
        ->assertRedirect(route('login'));
});

test('users without HR permission cannot access employee qualifications', function (): void {
    $employee = Employee::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('hr.employees.qualifications.index', $employee))
        ->assertForbidden();
});

test('authorized HR users receive only the selected employee qualifications', function (): void {
    $employee = Employee::factory()->create();
    $qualification = Qualification::factory()->create([
        'employee_id' => $employee->id,
    ]);
    Qualification::factory()->create();
    $hrUser = qualificationHrUser();

    $this->actingAs($hrUser)
        ->get(route('hr.employees.qualifications.index', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/employees/qualifications/index', false)
            ->where('employee.id', $employee->id)
            ->count('qualifications.data', 1)
            ->where('qualifications.data.0.id', $qualification->id),
        );
});

test('authorized HR users receive database-backed qualification form options', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs(qualificationHrUser())
        ->get(route('hr.employees.qualifications.create', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/employees/qualifications/create', false)
            ->where('employee.id', $employee->id)
            ->has('props.countries')
            ->has('props.educational_sublevels')
            ->has('props.gpa_types')
            ->has('props.included_specializations')
            ->has('props.ratings')
            ->has('props.scientific_degrees')
            ->has('props.specialities')
            ->has('props.study_types'),
        );
});

test('HR can create a qualification for the selected employee with attachments', function (): void {
    $employee = Employee::factory()->create();
    $otherEmployee = Employee::factory()->create();
    $qualification = Qualification::factory()->make([
        'employee_id' => $otherEmployee->id,
        'is_authenticated' => true,
    ]);

    Notification::fake();

    $this->actingAs(qualificationHrUser())
        ->post(route('hr.employees.qualifications.store', $employee), [
            ...$qualification->toArray(),
            'attachments' => [
                UploadedFile::fake()->create(
                    'qualification-certificate.pdf',
                    128,
                    'application/pdf',
                ),
            ],
        ])
        ->assertRedirect(route('hr.employees.qualifications.index', $employee))
        ->assertInertiaFlash('toast.type', 'success');

    $createdQualification = Qualification::query()
        ->where('employee_id', $employee->id)
        ->sole();

    expect($createdQualification->is_authenticated)->toBeFalse()
        ->and($createdQualification->getMedia())->toHaveCount(1);

    Notification::assertSentTo(
        $employee->user()->firstOrFail(),
        EmployeeRecordUpdatedNotification::class,
    );
});

test('HR cannot view or update a qualification outside the selected employee route', function (): void {
    $employee = Employee::factory()->create();
    $otherQualification = Qualification::factory()->create();
    $hrUser = qualificationHrUser();

    $this->actingAs($hrUser)
        ->get(route('hr.employees.qualifications.show', [
            'employee' => $employee,
            'qualification' => $otherQualification,
        ]))
        ->assertNotFound();

    $this->actingAs($hrUser)
        ->put(route('hr.employees.qualifications.update', [
            'employee' => $employee,
            'qualification' => $otherQualification,
        ]), Qualification::factory()->make()->toArray())
        ->assertNotFound();
});

test('HR can update a selected employee qualification without changing ownership or authentication state', function (): void {
    $employee = Employee::factory()->create();
    $qualification = Qualification::factory()->create([
        'employee_id' => $employee->id,
        'is_authenticated' => true,
    ]);
    $newData = Qualification::factory()->make([
        'employee_id' => Employee::factory(),
        'institution_name' => 'Updated Employee Qualification University',
        'is_authenticated' => false,
    ]);

    Notification::fake();

    $this->actingAs(qualificationHrUser())
        ->put(route('hr.employees.qualifications.update', [
            'employee' => $employee,
            'qualification' => $qualification,
        ]), $newData->toArray())
        ->assertRedirectBack()
        ->assertInertiaFlash('toast.message', __('Qualification updated successfully'));

    expect($qualification->refresh()->employee_id)->toBe($employee->id)
        ->and($qualification->is_authenticated)->toBeTrue()
        ->and($qualification->institution_name)
        ->toBe('Updated Employee Qualification University');

    Notification::assertSentTo(
        $employee->user()->firstOrFail(),
        EmployeeRecordUpdatedNotification::class,
    );
});

test('HR can append and remove attachments only within the selected employee qualification', function (): void {
    $employee = Employee::factory()->create();
    $qualification = Qualification::factory()->create([
        'employee_id' => $employee->id,
    ]);
    $hrUser = qualificationHrUser();
    Notification::fake();

    $this->actingAs($hrUser)
        ->post(route('hr.employees.qualifications.attachments.store', [
            'employee' => $employee,
            'qualification' => $qualification,
        ]), [
            'attachments' => [
                UploadedFile::fake()->create(
                    'qualification-transcript.png',
                    128,
                    'image/png',
                ),
            ],
        ])
        ->assertRedirectBack()
        ->assertInertiaFlash('toast.message', __('Attachment uploaded successfully'));

    $media = $qualification->fresh()->getMedia()->sole();

    $this->actingAs($hrUser)
        ->delete(route('hr.employees.qualifications.attachments.destroy', [
            'employee' => $employee,
            'qualification' => $qualification,
            'media' => $media,
        ]))
        ->assertRedirectBack()
        ->assertInertiaFlash('toast.message', __('Attachment deleted successfully'));

    expect($qualification->fresh()->getMedia())->toHaveCount(0);

    Notification::assertSentTo(
        $employee->user()->firstOrFail(),
        EmployeeRecordUpdatedNotification::class,
    );
});

test('HR can stream only attachment media nested beneath the selected qualification', function (): void {
    $employee = Employee::factory()->create();
    $qualification = Qualification::factory()->create([
        'employee_id' => $employee->id,
    ]);
    $otherQualification = Qualification::factory()->create([
        'employee_id' => $employee->id,
    ]);
    $hrUser = qualificationHrUser();

    $this->actingAs($hrUser)
        ->post(route('hr.employees.qualifications.attachments.store', [
            'employee' => $employee,
            'qualification' => $qualification,
        ]), [
            'attachments' => [
                UploadedFile::fake()->create(
                    'qualification-certificate.pdf',
                    128,
                    'application/pdf',
                ),
            ],
        ])
        ->assertRedirectBack();

    $media = $qualification->fresh()->getMedia()->sole();

    $response = $this->actingAs($hrUser)
        ->get(route('hr.employees.qualifications.attachments.show', [
            'employee' => $employee,
            'qualification' => $qualification,
            'media' => $media,
        ]))
        ->assertOk();

    expect($response->headers->get('content-disposition'))->toStartWith('inline');

    $this->actingAs($hrUser)
        ->get(route('hr.employees.qualifications.attachments.show', [
            'employee' => $employee,
            'qualification' => $otherQualification,
            'media' => $media,
        ]))
        ->assertNotFound();
});

function qualificationHrUser(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    return $user;
}
