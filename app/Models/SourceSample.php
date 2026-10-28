<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SourceSample extends Model
{
    protected $fillable = ['title', 'category', 'schema_name', 'source_text'];
}
