<?php

namespace App\Console\Commands;

use App\Model\Employee;
use App\Model\Landloard\Tenant;
use App\Model\Student;
use App\Model\Teacher;
use App\Services\Files\FileStore;
use App\Services\Files\SchoolLogo;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Moves photos and logos saved before the file store (paths on each school's own disk) into it:
 * a row in the `files` table and the file under tenants/{tenant}/ on the files disk (this server or S3).
 *
 * Safe to run more than once: anything already in the store is skipped. The old files are left where
 * they are unless --delete-old is given, so nothing is lost if the run stops half way.
 */
class ImportLegacyFiles extends Command
{
    protected $signature = 'files:import-legacy
        {--tenants=* : Only these school (tenant) ids; default is every school}
        {--delete-old : Remove each old file once its copy is safely in the store}
        {--dry-run : Only count what would move}';

    protected $description = 'Move photos and logos saved before the file store into it (files table, local disk or S3)';

    public function handle(FileStore $files, SchoolLogo $logos): int
    {
        $tenantIds = $this->option('tenants') ?: Tenant::query()->pluck('id')->all();
        $dry = (bool) $this->option('dry-run');
        $deleteOld = (bool) $this->option('delete-old') && ! $dry;
        $totals = ['moved' => 0, 'missing' => 0];

        tenancy()->runForMultiple($tenantIds, function ($tenant) use ($files, $logos, $dry, $deleteOld, &$totals) {
            $counts = ['moved' => 0, 'missing' => 0];
            foreach ([[Student::class, 'image_dir', 'students'], [Teacher::class, 'image_dir', 'teachers'], [Employee::class, 'img_dir', 'employees']] as [$class, $column, $category]) {
                $class::query()->whereNotNull($column)->where($column, '!=', '')->where($column, 'not like', FileStore::REF . '%')
                    ->orderBy('id')->each(function (Model $person) use ($files, $column, $category, $dry, $deleteOld, &$counts) {
                        $path = (string) $person->getAttribute($column);
                        if (str_contains($path, '..') || ! Storage::exists($path)) {
                            $counts['missing']++;

                            return;
                        }
                        $counts['moved']++;
                        if ($dry) {
                            return;
                        }
                        [$extension, $mime] = $this->type((string) Storage::mimeType($path));
                        $file = $files->put((string) Storage::get($path), $category, $extension, $mime, [
                            'original_name' => basename($path), 'owner_type' => $person->getMorphClass(), 'owner_id' => $person->getKey(),
                        ]);
                        $person->forceFill([$column => FileStore::ref($file)])->saveQuietly();
                        if ($deleteOld) {
                            Storage::delete($path);
                        }
                    });
            }

            $logo = $logos->value();
            if ($logo && ! FileStore::isRef($logo)) {
                $disk = $logos->legacyDisk($logo);
                if (! $disk) {
                    $counts['missing']++;
                } else {
                    $counts['moved']++;
                    if (! $dry) {
                        [$extension, $mime] = $this->type((string) Storage::disk($disk)->mimeType($logo));
                        $file = $files->put((string) Storage::disk($disk)->get($logo), 'logo', $extension, $mime, ['original_name' => $logo]);
                        $info = $tenant->system_info ?? [];
                        $info['general']['logo'] = FileStore::ref($file);
                        $tenant->fill(['system_info' => $info])->save();
                        if ($deleteOld) {
                            Storage::disk($disk)->delete($logo);
                        }
                    }
                }
            }

            $this->info("School {$tenant->id}: " . ($dry ? 'would move ' : 'moved ') . "{$counts['moved']} file(s); {$counts['missing']} listed but not found on disk.");
            $totals['moved'] += $counts['moved'];
            $totals['missing'] += $counts['missing'];
        });

        $this->line('');
        $this->info(($dry ? 'Would move ' : 'Moved ') . "{$totals['moved']} file(s) in all to the '{$files->diskName()}' disk.");
        if ($totals['missing']) {
            $this->warn("{$totals['missing']} photo or logo path(s) point to files that are not on disk; they were left as they are.");
        }

        return self::SUCCESS;
    }

    /** @return array{0: string, 1: string} extension and type to keep; anything not a known picture is kept as a download. */
    private function type(string $mime): array
    {
        return match ($mime) {
            'image/jpeg', 'image/jpg' => ['jpg', 'image/jpeg'],
            'image/png' => ['png', 'image/png'],
            'image/webp' => ['webp', 'image/webp'],
            'image/gif' => ['gif', 'image/gif'],
            default => ['bin', 'application/octet-stream'],
        };
    }
}
