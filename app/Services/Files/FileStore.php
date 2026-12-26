<?php

namespace App\Services\Files;

use App\Model\StoredFile;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The one way the app keeps uploaded files.
 *
 * Each file gets a row in the central `files` table (App\Model\StoredFile) with the school it belongs
 * to, and its contents go on the disk in config('files.disk'): this server or S3, nothing else changes.
 * Keys look like tenants/{tenant}/{category}/{ulid}.{ext}, so each school's files sit together and can
 * be listed, backed up or moved on their own.
 *
 * Where a model column used to hold a file path (a student's image_dir, the school logo), it now holds
 * a reference "file:{ulid}". Old paths still read through Photos/SchoolLogo until
 * `php artisan files:import-legacy` moves them in.
 */
class FileStore
{
    public const REF = 'file:';

    public function disk(?string $name = null): Filesystem
    {
        return Storage::disk($name ?? $this->diskName());
    }

    public function diskName(): string
    {
        return (string) config('files.disk', 'files');
    }

    /** "file:01J..." for a stored file, so a column can say which file it means. */
    public static function ref(StoredFile $file): string
    {
        return self::REF . $file->id;
    }

    public static function isRef(?string $value): bool
    {
        return is_string($value) && str_starts_with($value, self::REF);
    }

    /**
     * @param  array{original_name?: string|null, owner_type?: string|null, owner_id?: int|null}  $meta
     */
    public function put(string $contents, string $category, string $extension, string $mimeType, array $meta = []): StoredFile
    {
        $tenant = $this->tenantId();
        if (! preg_match('/^[a-z0-9-]+$/', $category) || ! preg_match('/^[a-z0-9]{1,8}$/', $extension)) {
            throw new RuntimeException('Bad file category or extension.');
        }

        $id = strtolower((string) Str::ulid());
        $path = "tenants/{$tenant}/{$category}/{$id}.{$extension}";
        $disk = $this->diskName();
        if (! $this->disk($disk)->put($path, $contents)) {
            throw new RuntimeException('The file could not be saved. Check the file storage settings.');
        }

        try {
            return StoredFile::query()->create([
                'id' => $id,
                'tenant_id' => $tenant,
                'category' => $category,
                'disk' => $disk,
                'path' => $path,
                'original_name' => isset($meta['original_name']) ? Str::limit(basename((string) $meta['original_name']), 250, '') : null,
                'mime_type' => $mimeType,
                'size' => strlen($contents),
                'checksum' => hash('sha256', $contents),
                'owner_type' => $meta['owner_type'] ?? null,
                'owner_id' => $meta['owner_id'] ?? null,
                'uploaded_by' => auth()->id(),
            ]);
        } catch (\Throwable $failure) {
            $this->disk($disk)->delete($path);
            throw $failure;
        }
    }

    /** The file a "file:..." reference points to, only if it belongs to the school now in use. */
    public function find(?string $ref): ?StoredFile
    {
        if (! self::isRef($ref)) {
            return null;
        }
        $id = substr((string) $ref, strlen(self::REF));
        if (! Str::isUlid($id)) {
            return null;
        }

        return StoredFile::query()->forTenant($this->tenantId())->find(strtolower($id));
    }

    public function contents(StoredFile $file): ?string
    {
        $contents = $this->disk($file->disk)->get($file->path);

        return is_string($contents) ? $contents : null;
    }

    public function delete(?StoredFile $file): void
    {
        if (! $file) {
            return;
        }
        $this->disk($file->disk)->delete($file->path);
        $file->delete();
    }

    /** Sends a file to the browser. Never as HTML or script: the type is fixed and sniffing is off. */
    public function response(StoredFile $file, int $maxAge = 300): Response
    {
        $contents = $this->contents($file);
        abort_if($contents === null, 404, 'The file is missing.');

        return response($contents, 200, self::headers($file->mime_type, $maxAge, $file->checksum));
    }

    /** @return array<string, string> */
    public static function headers(string $mimeType, int $maxAge, ?string $etag = null): array
    {
        $safe = in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true) ? $mimeType : 'application/octet-stream';

        return array_filter([
            'Content-Type' => $safe,
            'Cache-Control' => "private, max-age={$maxAge}",
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
            'Content-Disposition' => $safe === 'application/octet-stream' ? 'attachment' : 'inline',
            'ETag' => $etag ? '"' . substr($etag, 0, 32) . '"' : null,
        ]);
    }

    /** @return \Illuminate\Support\Collection<int, StoredFile> every file of the school in use */
    public function forTenant(?string $category = null)
    {
        return StoredFile::query()->forTenant($this->tenantId())
            ->when($category, fn ($query) => $query->where('category', $category))
            ->orderBy('created_at')->get();
    }

    private function tenantId(): string
    {
        $tenant = tenancy()->tenant?->getTenantKey();
        if (! is_string($tenant) || $tenant === '' || ! preg_match('/^[A-Za-z0-9_-]+$/', $tenant)) {
            throw new RuntimeException('Files are kept per school; no school is in use.');
        }

        return $tenant;
    }
}
