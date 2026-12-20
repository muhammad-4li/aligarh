<?php

namespace Tests\Feature\Smoke;

use App\Model\Teacher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

/**
 * File storage (Flysystem) as the screens use it: a photo saved with a record and
 * served back. Each school's files live on its own (tenant-suffixed) disk.
 */
class UploadsTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_teacher_photo_is_saved_and_served(): void
    {
        $this->actingAs($this->developer())
            ->post($this->tenantUrl('teacher/add'), [
                'name' => 'Bilal Ahmed',
                'gender' => 'Male',
                'qualification' => 'B.Ed',
                'salary' => 35000,
                'img' => UploadedFile::fake()->image('photo.jpg', 120, 120)->size(40),
            ])
            ->assertRedirect($this->tenantUrl('teacher'));

        $teacher = Teacher::where('name', 'Bilal Ahmed')->firstOrFail();
        $this->assertSame("teacher/{$teacher->id}.jpg", $teacher->image_dir);
        Storage::disk('local')->assertExists($teacher->image_dir);

        $this->get($this->tenantUrl("teacher/image/{$teacher->id}"))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_photo_that_is_too_large_is_rejected(): void
    {
        $this->actingAs($this->developer())
            ->from($this->tenantUrl('teacher'))
            ->post($this->tenantUrl('teacher/add'), [
                'name' => 'Too Big', 'gender' => 'Male', 'qualification' => 'B.Ed', 'salary' => 1,
                'img' => UploadedFile::fake()->image('photo.jpg')->size(500),
            ])
            ->assertSessionHasErrors('img');

        $this->assertFalse(Teacher::where('name', 'Too Big')->exists());
    }
}
