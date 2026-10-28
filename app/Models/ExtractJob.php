<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExtractJob extends Model
{
    protected $fillable = ['source_text', 'schema_name', 'status'];

    /** @return HasOne<ExtractResult, $this> */
    public function result(): HasOne
    {
        return $this->hasOne(ExtractResult::class);
    }
}
