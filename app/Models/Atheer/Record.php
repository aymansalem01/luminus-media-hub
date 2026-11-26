<?php

namespace App\Models\Atheer;

use Illuminate\Database\Eloquent\Model;

/** One row of an ATHEER project's data (a screenplay, a note, a crew member …). */
class Record extends Model
{
    protected $table = 'atheer_records';

    protected $fillable = ['project_id', 'table_name', 'record_id', 'data', 'bytes', 'updated_by'];

    protected function casts(): array
    {
        return ['data' => 'array', 'bytes' => 'integer'];
    }
}
