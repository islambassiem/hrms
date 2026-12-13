<?php

declare(strict_types=1);

use App\Enums\PermissionEnum;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

test('an authorized HR user can download a Short Leave attachment', function (): void {
    Storage::fake('public');
    $shortLeave = ShortLeaveRequest::factory()->create();
    $media = $shortLeave
        ->addMedia(UploadedFile::fake()->create('short-leave.pdf', 10, 'application/pdf'))
        ->toMediaCollection();

    $this->actingAs(hrShortLeaveAttachmentUser())
        ->get(route('hr.short-leaves.attachments.download', [
            'shortLeave' => $shortLeave,
            'media' => $media,
        ]))
        ->assertOk();
});

test('guests cannot download a Short Leave attachment', function (): void {
    Storage::fake('public');
    $shortLeave = ShortLeaveRequest::factory()->create();
    $media = $shortLeave
        ->addMedia(UploadedFile::fake()->create('short-leave.pdf', 10, 'application/pdf'))
        ->toMediaCollection();

    $this->get(route('hr.short-leaves.attachments.download', [
        'shortLeave' => $shortLeave,
        'media' => $media,
    ]))
        ->assertRedirect(route('login'));
});

test('users without HR permission cannot download a Short Leave attachment', function (): void {
    Storage::fake('public');
    $shortLeave = ShortLeaveRequest::factory()->create();
    $media = $shortLeave
        ->addMedia(UploadedFile::fake()->create('short-leave.pdf', 10, 'application/pdf'))
        ->toMediaCollection();

    $this->actingAs(User::factory()->create())
        ->get(route('hr.short-leaves.attachments.download', [
            'shortLeave' => $shortLeave,
            'media' => $media,
        ]))
        ->assertForbidden();
});

test('an HR user cannot download an attachment from another Short Leave through a mismatched nested route', function (): void {
    Storage::fake('public');
    $shortLeave = ShortLeaveRequest::factory()->create();
    $otherShortLeave = ShortLeaveRequest::factory()->create();
    $media = $otherShortLeave
        ->addMedia(UploadedFile::fake()->create('other-short-leave.pdf', 10, 'application/pdf'))
        ->toMediaCollection();

    $this->actingAs(hrShortLeaveAttachmentUser())
        ->get(route('hr.short-leaves.attachments.download', [
            'shortLeave' => $shortLeave,
            'media' => $media,
        ]))
        ->assertNotFound();
});

function hrShortLeaveAttachmentUser(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    return $user;
}
