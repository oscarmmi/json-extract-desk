<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtractResult extends Model
{
    protected $fillable = ['extract_job_id', 'payload', 'valid', 'errors'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'valid' => 'boolean',
            'errors' => 'array',
        ];
    }

    /** @return BelongsTo<ExtractJob, $this> */
    public function job(): BelongsTo
    {
        return $this->belongsTo(ExtractJob::class, 'extract_job_id');
    }
}
