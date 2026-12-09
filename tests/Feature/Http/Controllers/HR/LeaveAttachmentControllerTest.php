<?php

declare(strict_types=1);

use App\Enums\PermissionEnum;
use App\Models\Leave\LeaveRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

test('an authorized HR user can download a Leave attachment', function (): void {
    Storage::fake('public');
    $leave = LeaveRequest::factory()->create();
    $media = $leave
        ->addMedia(UploadedFile::fake()->create('leave-document.pdf', 10, 'application/pdf'))
        ->toMediaCollection();

    $this->actingAs(hrLeaveAttachmentUser())
        ->get(route('hr.leaves.attachments.download', [
            'leave' => $leave,
            'media' => $media,
        ]))
        ->assertOk();
});

test('guests cannot download a Leave attachment', function (): void {
    Storage::fake('public');
    $leave = LeaveRequest::factory()->create();
    $media = $leave
        ->addMedia(UploadedFile::fake()->create('leave-document.pdf', 10, 'application/pdf'))
        ->toMediaCollection();

    $this->get(route('hr.leaves.attachments.download', [
        'leave' => $leave,
        'media' => $media,
    ]))
        ->assertRedirect(route('login'));
});

test('users without HR permission cannot download a Leave attachment', function (): void {
    Storage::fake('public');
    $leave = LeaveRequest::factory()->create();
    $media = $leave
        ->addMedia(UploadedFile::fake()->create('leave-document.pdf', 10, 'application/pdf'))
        ->toMediaCollection();

    $this->actingAs(User::factory()->create())
        ->get(route('hr.leaves.attachments.download', [
            'leave' => $leave,
            'media' => $media,
        ]))
        ->assertForbidden();
});

test('an HR user cannot download an attachment from another Leave request through a mismatched nested route', function (): void {
    Storage::fake('public');
    $leave = LeaveRequest::factory()->create();
    $otherLeave = LeaveRequest::factory()->create();
    $media = $otherLeave
        ->addMedia(UploadedFile::fake()->create('other-leave.pdf', 10, 'application/pdf'))
        ->toMediaCollection();

    $this->actingAs(hrLeaveAttachmentUser())
        ->get(route('hr.leaves.attachments.download', [
            'leave' => $leave,
            'media' => $media,
        ]))
        ->assertNotFound();
});

function hrLeaveAttachmentUser(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    return $user;
}
