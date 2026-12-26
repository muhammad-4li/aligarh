<?php

namespace App\Services\Files;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * The school's logo. system_info.general.logo holds "file:{ulid}" for a logo in the file store, or the
 * file name of an older one on the school's public (then local) disk.
 */
class SchoolLogo
{
    public function __construct(private FileStore $files) {}

    public function value(): ?string
    {
        $logo = tenancy()->tenant?->system_info['general']['logo'] ?? null;

        return is_string($logo) && $logo !== '' ? $logo : null;
    }

    /** Saves the cleaned logo (fits 600 x 600, PNG) and gives back the value for system_info.general.logo. */
    public function store(UploadedFile $upload, string $field = 'logo'): string
    {
        $file = $this->files->put(Images::logoPng($upload, $field), 'logo', 'png', 'image/png', ['original_name' => $upload->getClientOriginalName()]);

        return FileStore::ref($file);
    }

    /** Saves the cleaned logo, puts it in the school's settings and removes the old one. */
    public function replace(UploadedFile $upload, string $field = 'logo'): void
    {
        $tenant = tenancy()->tenant;
        $old = $this->value();
        $info = $tenant->system_info ?? [];
        $info['general']['logo'] = $this->store($upload, $field);
        $tenant->fill(['system_info' => $info])->save();
        $this->discard($old);
    }

    public function remove(): void
    {
        $tenant = tenancy()->tenant;
        $old = $this->value();
        $info = $tenant->system_info ?? [];
        if (isset($info['general'])) {
            $info['general']['logo'] = null;
        }
        $tenant->fill(['system_info' => $info])->save();
        $this->discard($old);
    }

    /** @return array{contents: string, mime: string}|null */
    public function read(): ?array
    {
        $value = $this->value();
        if (FileStore::isRef($value)) {
            $file = $this->files->find($value);
            $contents = $file ? $this->files->contents($file) : null;

            return $contents === null ? null : ['contents' => $contents, 'mime' => $file->mime_type];
        }
        $disk = $this->legacyDisk($value);
        if (! $disk) {
            return null;
        }
        $mime = Storage::disk($disk)->mimeType($value) ?: 'image/jpeg';

        return ['contents' => (string) Storage::disk($disk)->get($value), 'mime' => $mime];
    }

    public function response(): Response
    {
        $logo = $this->read();
        abort_if($logo === null, 404, 'Image not found.');

        return response($logo['contents'], 200, FileStore::headers($logo['mime'], 300));
    }

    /** Where an older logo is, if it is one: logos were saved on the public disk, very old ones on local (B45). */
    public function legacyDisk(?string $value): ?string
    {
        if (! is_string($value) || $value === '' || FileStore::isRef($value) || str_contains($value, '..') || str_starts_with($value, '/')) {
            return null;
        }

        return collect(['public', 'local'])->first(fn ($name) => Storage::disk($name)->exists($value));
    }

    /** Removes a logo file (in the store or an older one) that the settings no longer point to. */
    public function discard(?string $value): void
    {
        if (FileStore::isRef($value)) {
            $this->files->delete($this->files->find($value));
        } elseif ($disk = $this->legacyDisk($value)) {
            Storage::disk($disk)->delete($value);
        }
    }
}
