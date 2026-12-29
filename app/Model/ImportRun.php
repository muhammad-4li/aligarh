<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

/** One Excel file imported: `created` lists the ids it added, by table. */
class ImportRun extends Model
{
    protected $fillable = ['type', 'file_name', 'rows', 'created', 'created_by', 'undone_at', 'undone_by'];

    protected function casts(): array
    {
        return ['created' => 'array', 'rows' => 'integer', 'undone_at' => 'datetime'];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
