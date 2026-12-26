<?php

namespace Tests\Feature\Spa;

use App\Model\StoredFile;
use App\Services\Files\FileStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

/**
 * The file store: one `files` table for every school, each file under tenants/{school}/ on the files
 * disk (this server or S3), a school only ever reaching its own files, and older photos still showing
 * until `files:import-legacy` moves them in.
 */
class FileStoreTest extends TenantTestCase
{
    private function uploadStudentPhoto(int $student = 3): StoredFile
    {
        $this->actingAs($this->developer())
            ->post($this->tenantUrl("spa-api/v1/students/{$student}/photo"), ['photo' => UploadedFile::fake()->image('me.jpg', 300, 300)], ['Accept' => 'application/json'])
            ->assertOk();

        return StoredFile::query()->findOrFail(substr((string) DB::table('students')->where('id', $student)->value('image_dir'), strlen(FileStore::REF)));
    }

    public function test_an_upload_is_listed_with_its_school_and_kept_under_that_school(): void
    {
        $file = $this->uploadStudentPhoto();

        $this->assertSame('demo', $file->tenant_id);
        $this->assertSame('files', $file->disk);
        $this->assertMatchesRegularExpression('#^tenants/demo/students/[0-9a-z]{26}\.jpg$#', $file->path);
        $this->assertSame(hash('sha256', Storage::disk('files')->get($file->path)), $file->checksum);
        $this->assertSame('me.jpg', $file->original_name);
        $this->assertSame($this->developer()->id, $file->uploaded_by);

        $this->get($this->tenantUrl('spa-api/v1/students/3/photo'))->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_a_school_never_reaches_another_schools_file(): void
    {
        $file = $this->uploadStudentPhoto();
        // Pretend the file belongs to another school.
        DB::connection('mysql_landlord')->statement('SET FOREIGN_KEY_CHECKS=0');
        $file->forceFill(['tenant_id' => 'other-school'])->save();
        DB::connection('mysql_landlord')->statement('SET FOREIGN_KEY_CHECKS=1');

        $this->assertNull(app(FileStore::class)->find(FileStore::ref($file)));
        $this->get($this->tenantUrl('spa-api/v1/students/3/photo'))->assertNotFound();
    }

    public function test_files_go_to_s3_when_it_is_set_up(): void
    {
        config(['files.disk' => 's3']);
        Storage::fake('s3');

        $file = $this->uploadStudentPhoto();

        $this->assertSame('s3', $file->disk);
        Storage::disk('s3')->assertExists($file->path);
        Storage::disk('files')->assertMissing($file->path);
        $this->get($this->tenantUrl('spa-api/v1/students/3/photo'))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_a_file_that_only_pretends_to_be_a_picture_is_refused(): void
    {
        $fake = UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo "hello"; ?>');
        $this->actingAs($this->developer())
            ->post($this->tenantUrl('spa-api/v1/students/3/photo'), ['photo' => $fake], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('photo');

        $tooBig = UploadedFile::fake()->image('big.jpg')->size(9000);
        $this->post($this->tenantUrl('spa-api/v1/students/3/photo'), ['photo' => $tooBig], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['photo' => 'The picture must be 8 MB or smaller.']);

        $this->assertSame(0, StoredFile::query()->count());
    }

    public function test_older_photos_still_show_and_the_import_moves_them_in(): void
    {
        Storage::fake('local');
        $jpeg = UploadedFile::fake()->image('old.jpg', 50, 50)->getContent();
        Storage::put('students/1.jpg', $jpeg);
        Storage::put('teacher/1.jpg', $jpeg);
        DB::table('students')->where('id', 1)->update(['image_dir' => 'students/1.jpg']);
        DB::table('teachers')->where('id', 1)->update(['image_dir' => 'teacher/1.jpg']);
        // A path that tries to climb out is never read.
        DB::table('students')->where('id', 2)->update(['image_dir' => '../../.env']);

        $this->actingAs($this->developer())->get($this->tenantUrl('spa-api/v1/students/1/photo'))->assertOk();
        $this->get($this->tenantUrl('spa-api/v1/students/2/photo'))->assertNotFound();

        $this->artisan('files:import-legacy', ['--tenants' => ['demo'], '--dry-run' => true])->assertSuccessful();
        $this->assertSame('students/1.jpg', DB::table('students')->where('id', 1)->value('image_dir'));

        $this->artisan('files:import-legacy', ['--tenants' => ['demo'], '--delete-old' => true])->assertSuccessful();
        tenancy()->initialize($this->tenant);

        $ref = (string) DB::table('students')->where('id', 1)->value('image_dir');
        $this->assertTrue(FileStore::isRef($ref));
        $file = StoredFile::query()->findOrFail(substr($ref, strlen(FileStore::REF)));
        $this->assertSame(['demo', 'students', $jpeg], [$file->tenant_id, $file->category, Storage::disk('files')->get($file->path)]);
        $this->assertTrue(FileStore::isRef((string) DB::table('teachers')->where('id', 1)->value('image_dir')));
        Storage::assertMissing('students/1.jpg');
        $this->assertSame('../../.env', DB::table('students')->where('id', 2)->value('image_dir'));
        $this->get($this->tenantUrl('spa-api/v1/students/1/photo'))->assertOk();

        // Running it again moves nothing twice.
        $count = StoredFile::query()->count();
        $this->artisan('files:import-legacy', ['--tenants' => ['demo']])->assertSuccessful();
        $this->assertSame($count, StoredFile::query()->count());
    }

    public function test_the_guardian_and_tms_apps_read_photos_from_the_store(): void
    {
        $file = $this->uploadStudentPhoto(1);
        $photo = app(\App\Services\Files\Photos::class);

        $this->assertStringStartsWith('data:image/jpeg;base64,', (string) $photo->dataUri(FileStore::ref($file)));
        $this->assertTrue($photo->exists(FileStore::ref($file)));
    }
}
