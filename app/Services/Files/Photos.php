<?php

namespace App\Services\Files;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Photos of students, teachers and employees. The model's photo column (image_dir, or img_dir for
 * employees) holds "file:{ulid}" for a photo in the file store. A plain path is a photo from before
 * the file store, still on the school's own local disk; it keeps working until
 * `php artisan files:import-legacy` moves it.
 */
class Photos
{
    public function __construct(private FileStore $files) {}

    /** Saves the cleaned picture and gives back the value for the photo column. */
    public function store(UploadedFile $upload, string $category, Model $owner, string $field = 'photo'): string
    {
        $file = $this->files->put(Images::photoJpeg($upload, $field), $category, 'jpg', 'image/jpeg', [
            'original_name' => $upload->getClientOriginalName(),
            'owner_type' => $owner->getMorphClass(),
            'owner_id' => $owner->getKey(),
        ]);

        return FileStore::ref($file);
    }

    /** Puts a new photo on a person, removing the old one. Saves the model. */
    public function replace(Model $person, string $column, string $urlColumn, string $url, UploadedFile $upload, string $category, string $field = 'photo'): void
    {
        $old = $person->getAttribute($column);
        $person->forceFill([$column => $this->store($upload, $category, $person, $field), $urlColumn => $url])->save();
        $this->delete($old);
    }

    /** @return array{contents: string, mime: string}|null */
    public function read(?string $value): ?array
    {
        if (FileStore::isRef($value)) {
            $file = $this->files->find($value);
            $contents = $file ? $this->files->contents($file) : null;

            return $contents === null ? null : ['contents' => $contents, 'mime' => $file->mime_type];
        }
        if (! $this->isSafeLegacyPath($value) || ! Storage::exists($value)) {
            return null;
        }
        $mime = Storage::mimeType($value) ?: 'image/jpeg';

        return ['contents' => (string) Storage::get($value), 'mime' => str_starts_with($mime, 'image/') ? $mime : 'application/octet-stream'];
    }

    public function exists(?string $value): bool
    {
        if (FileStore::isRef($value)) {
            return $this->files->find($value) !== null;
        }

        return $this->isSafeLegacyPath($value) && Storage::exists($value);
    }

    public function response(?string $value, int $maxAge = 300): Response
    {
        $photo = $this->read($value);
        abort_if($photo === null, 404, 'No photo.');

        return response($photo['contents'], 200, FileStore::headers($photo['mime'], $maxAge));
    }

    /** "data:image/jpeg;base64,..." for the mobile apps, which take the picture inline. */
    public function dataUri(?string $value): ?string
    {
        $photo = $this->read($value);

        return $photo ? 'data:' . $photo['mime'] . ';base64,' . base64_encode($photo['contents']) : null;
    }

    public function delete(?string $value): void
    {
        if (FileStore::isRef($value)) {
            $this->files->delete($this->files->find($value));
        } elseif ($this->isSafeLegacyPath($value) && Storage::exists($value)) {
            Storage::delete($value);
        }
    }

    /** Old values are paths like "students/12.jpg" on the school's own disk; never anything that climbs out. */
    private function isSafeLegacyPath(?string $value): bool
    {
        return is_string($value) && $value !== '' && ! str_contains($value, '..') && ! str_starts_with($value, '/') && ! str_contains($value, "\0");
    }
}
