<?php

namespace Tests\Feature\Smoke;

use App\Model\StoredFile;
use App\Model\Teacher;
use App\Services\Files\FileStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

/**
 * File storage as the classic screens use it: a photo saved with a record and served back.
 * Photos go to the file store (`files` table, files disk, under tenants/{school}/).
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
        $this->assertTrue(FileStore::isRef($teacher->image_dir));
        $file = StoredFile::query()->findOrFail(substr($teacher->image_dir, strlen(FileStore::REF)));
        $this->assertSame(['demo', 'teachers', 'image/jpeg'], [$file->tenant_id, $file->category, $file->mime_type]);
        $this->assertStringStartsWith('tenants/demo/teachers/', $file->path);
        Storage::disk('files')->assertExists($file->path);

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
                'img' => UploadedFile::fake()->image('photo.jpg')->size(9000),
            ])
            ->assertSessionHasErrors('img');

        $this->assertFalse(Teacher::where('name', 'Too Big')->exists());
    }
}
