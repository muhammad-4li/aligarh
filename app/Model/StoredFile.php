<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * One uploaded file of one school, in the central `files` table. Its contents are on the disk named
 * in `disk` (the server's "files" disk or S3) at `path`, always under tenants/{tenant_id}/.
 * Read and write files through App\Services\Files\FileStore, which keeps each school to its own files.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $category
 * @property string $disk
 * @property string $path
 * @property string|null $original_name
 * @property string $mime_type
 * @property int $size
 * @property string $checksum
 */
class StoredFile extends Model
{
    use CentralConnection, HasUlids;

    protected $table = 'files';

    protected $guarded = [];

    protected $casts = ['size' => 'integer', 'owner_id' => 'integer', 'uploaded_by' => 'integer'];

    public function scopeForTenant(Builder $query, string $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }
}
